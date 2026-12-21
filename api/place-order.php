<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/customer-auth.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, private");
header("X-Content-Type-Options: nosniff");

function place_order_fail(int $status, string $message): void
{
    customer_auth_json_response($status, [
        "success" => false,
        "message" => $message
    ]);
}

function place_order_money_to_cents(string $amount): int
{
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount)) {
        throw new RuntimeException("Invalid product price.");
    }

    $parts = explode(".", $amount, 2);
    $rupees = (int) $parts[0];
    $paise = isset($parts[1])
        ? (int) str_pad($parts[1], 2, "0")
        : 0;

    return ($rupees * 100) + $paise;
}

function place_order_cents_to_money(int $cents): string
{
    return intdiv($cents, 100) . "." . str_pad(
        (string) ($cents % 100),
        2,
        "0",
        STR_PAD_LEFT
    );
}

function place_order_existing(PDO $pdo, int $customerId, string $key): ?array
{
    $statement = $pdo->prepare(
        "SELECT order_number, total_amount, order_status
         FROM orders
         WHERE customer_id = :customer_id
           AND idempotency_key = :idempotency_key
         LIMIT 1"
    );

    $statement->execute([
        ":customer_id" => $customerId,
        ":idempotency_key" => $key
    ]);

    $order = $statement->fetch();

    return is_array($order) ? $order : null;
}

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Allow: POST");
        place_order_fail(405, "Only POST requests are allowed.");
    }

    customer_auth_start_session();

    require_once __DIR__ . "/../config/db.php";

    $customer = customer_auth_current_customer($pdo);

    if ($customer === null) {
        place_order_fail(401, "Please log in before placing your order.");
    }

    customer_auth_require_csrf();

    $data = customer_auth_request_data();

    if (($data["payment_method"] ?? null) !== "cod") {
        place_order_fail(422, "Only Cash on Delivery is currently available.");
    }

    $key = $data["idempotency_key"] ?? "";

    if (
        !is_string($key)
        || !preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD',
            $key
        )
    ) {
        place_order_fail(422, "Invalid order request identifier. Refresh checkout and try again.");
    }

    $items = $data["items"] ?? null;

    if (!is_array($items) || count($items) < 1 || count($items) > 50) {
        place_order_fail(422, "Your cart must contain between 1 and 50 products.");
    }

    $validatedItems = [];
    $seenCodes = [];

    foreach ($items as $item) {
        if (!$item instanceof stdClass) {
            place_order_fail(422, "Invalid cart item.");
        }

        $productCode = $item->product_code ?? null;
        $quantity = $item->quantity ?? null;

        if (
            !is_string($productCode)
            || !preg_match('/^[a-z0-9][a-z0-9-]{0,99}$/iD', $productCode)
        ) {
            place_order_fail(422, "Invalid product code in your cart.");
        }

        if (!is_int($quantity) || $quantity < 1 || $quantity > 99) {
            place_order_fail(422, "Product quantity must be between 1 and 99.");
        }

        $normalizedCode = strtolower($productCode);

        if (isset($seenCodes[$normalizedCode])) {
            place_order_fail(422, "Duplicate products were found in your cart. Please review your cart.");
        }

        $seenCodes[$normalizedCode] = true;

        $validatedItems[] = [
            "product_code" => $productCode,
            "quantity" => $quantity
        ];
    }

    $customerId = (int) $_SESSION["customer_id"];

    $pdo->beginTransaction();

    /*
     * Lock the customer row first.
     * This serializes simultaneous order requests for this customer.
     */
    $customerLock = $pdo->prepare(
        "SELECT id
         FROM customers
         WHERE id = :id AND status = 'active'
         FOR UPDATE"
    );

    $customerLock->execute([":id" => $customerId]);

    if (!$customerLock->fetch()) {
        $pdo->rollBack();
        place_order_fail(401, "Your customer account is unavailable.");
    }

    /*
     * Return the original order if this request was already processed.
     */
    $existingOrder = place_order_existing($pdo, $customerId, $key);

    if ($existingOrder !== null) {
        $pdo->commit();

        customer_auth_json_response(200, [
            "success" => true,
            "message" => "This order request has already been processed.",
            "order" => [
                "order_number" => $existingOrder["order_number"],
                "total_amount" => (string) $existingOrder["total_amount"],
                "order_status" => $existingOrder["order_status"]
            ]
        ]);
    }

    /*
     * Lock the customer's saved delivery address.
     */
    $addressQuery = $pdo->prepare(
        "SELECT id, address_line, city, state, pincode
         FROM customer_addresses
         WHERE customer_id = :customer_id
         LIMIT 1
         FOR UPDATE"
    );

    $addressQuery->execute([":customer_id" => $customerId]);
    $address = $addressQuery->fetch();

    if (!is_array($address)) {
        $pdo->rollBack();
        place_order_fail(422, "Please add a delivery address before placing your order.");
    }

    $orderProducts = [];
    $subtotalCents = 0;

    /*
     * Verify and lock every product and inventory row.
     */
    $productQuery = $pdo->prepare(
        "SELECT
            p.id,
            p.product_code,
            p.name,
            p.price,
            i.stock_quantity,
            (
                SELECT pi.image_path
                FROM product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                LIMIT 1
            ) AS image_path
         FROM products p
         LEFT JOIN inventory i ON i.product_id = p.id
         WHERE p.product_code = :product_code
           AND p.status = 'active'
         LIMIT 1
         FOR UPDATE"
    );

    foreach ($validatedItems as $item) {
        $productQuery->execute([
            ":product_code" => $item["product_code"]
        ]);

        $product = $productQuery->fetch();

        if (!is_array($product)) {
            $pdo->rollBack();
            place_order_fail(422, "A product in your cart is no longer available.");
        }

        if ($product["stock_quantity"] === null) {
            $pdo->rollBack();
            place_order_fail(409, "Stock is not configured for " . $product["name"] . ".");
        }

        $availableStock = (int) $product["stock_quantity"];
        $quantity = $item["quantity"];

        if ($availableStock < $quantity) {
            $pdo->rollBack();
            place_order_fail(
                409,
                "Insufficient stock for " . $product["name"]
                . ". Available quantity: " . $availableStock . "."
            );
        }

        $unitPriceCents = place_order_money_to_cents((string) $product["price"]);

        $lineTotalCents = $unitPriceCents * $quantity;

        if (
            $lineTotalCents > 999999999999
            || $subtotalCents > 999999999999 - $lineTotalCents
        ) {
            $pdo->rollBack();
            place_order_fail(422, "Order total exceeds the allowed limit.");
        }

        $subtotalCents += $lineTotalCents;

        $orderProducts[] = [
            "product_id" => (int) $product["id"],
            "product_code" => (string) $product["product_code"],
            "product_name" => (string) $product["name"],
            "product_image" => $product["image_path"] !== null
                ? (string) $product["image_path"]
                : null,
            "unit_price" => place_order_cents_to_money($unitPriceCents),
            "quantity" => $quantity,
            "line_total" => place_order_cents_to_money($lineTotalCents)
        ];
    }

    $subtotal = place_order_cents_to_money($subtotalCents);

    /*
     * Generate a unique order number.
     */
    $orderNumber = "AS" . date("YmdHis") . strtoupper(bin2hex(random_bytes(5)));

    /*
     * Save the order and delivery address snapshot.
     */
    $insertOrder = $pdo->prepare(
        "INSERT INTO orders (
            order_number,
            idempotency_key,
            customer_id,
            address_id,
            delivery_address_line,
            delivery_city,
            delivery_state,
            delivery_pincode,
            subtotal,
            shipping_charge,
            total_amount,
            payment_method,
            payment_status,
            order_status
        ) VALUES (
            :order_number,
            :idempotency_key,
            :customer_id,
            :address_id,
            :address_line,
            :city,
            :state,
            :pincode,
            :subtotal,
            0.00,
            :total_amount,
            'cod',
            'pending',
            'pending'
        )"
    );

    $insertOrder->execute([
        ":order_number" => $orderNumber,
        ":idempotency_key" => $key,
        ":customer_id" => $customerId,
        ":address_id" => (int) $address["id"],
        ":address_line" => $address["address_line"],
        ":city" => $address["city"],
        ":state" => $address["state"],
        ":pincode" => $address["pincode"],
        ":subtotal" => $subtotal,
        ":total_amount" => $subtotal
    ]);

    $orderId = (int) $pdo->lastInsertId();

    $insertItem = $pdo->prepare(
        "INSERT INTO order_items (
            order_id,
            product_id,
            product_code,
            product_name,
            product_image,
            unit_price,
            quantity,
            line_total
        ) VALUES (
            :order_id,
            :product_id,
            :product_code,
            :product_name,
            :product_image,
            :unit_price,
            :quantity,
            :line_total
        )"
    );

    $deductStock = $pdo->prepare(
        "UPDATE inventory
         SET stock_quantity = stock_quantity - :quantity
         WHERE product_id = :product_id
           AND stock_quantity >= :quantity"
    );

    foreach ($orderProducts as $product) {
        $insertItem->execute([
            ":order_id" => $orderId,
            ":product_id" => $product["product_id"],
            ":product_code" => $product["product_code"],
            ":product_name" => $product["product_name"],
            ":product_image" => $product["product_image"],
            ":unit_price" => $product["unit_price"],
            ":quantity" => $product["quantity"],
            ":line_total" => $product["line_total"]
        ]);

        $deductStock->execute([
            ":quantity" => $product["quantity"],
            ":product_id" => $product["product_id"]
        ]);

        if ($deductStock->rowCount() !== 1) {
            throw new RuntimeException("Inventory update failed.");
        }
    }

    $pdo->commit();

    customer_auth_json_response(201, [
        "success" => true,
        "message" => "Your order has been placed successfully.",
        "order" => [
            "order_number" => $orderNumber,
            "subtotal" => $subtotal,
            "shipping_charge" => "0.00",
            "total_amount" => $subtotal,
            "payment_method" => "cod",
            "payment_status" => "pending",
            "order_status" => "pending"
        ]
    ]);

} catch (InvalidArgumentException $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    place_order_fail(422, $error->getMessage());

} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("AquaSoft order processing error: " . $error->getMessage());

    place_order_fail(500, "We could not process your order. Please try again.");
}



