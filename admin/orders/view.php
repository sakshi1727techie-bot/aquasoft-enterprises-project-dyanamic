<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

require_once __DIR__ . "/../../config/db.php";

function e($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function statusClass(string $status): string
{
    $status = strtolower($status);

    if (in_array($status, ["delivered", "confirmed"], true)) {
        return "success";
    }

    if ($status === "cancelled") {
        return "danger";
    }

    if ($status === "pending") {
        return "warning";
    }

    return "info";
}

$orderId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$orderId || $orderId < 1) {
    http_response_code(400);
    exit("Invalid order ID.");
}

try {
    $stmt = $pdo->prepare("
        SELECT
            o.*,
            c.name AS customer_name,
            c.email AS customer_email,
            c.phone AS customer_phone,
            COALESCE(NULLIF(o.delivery_address_line, ''), ca.address_line) AS address_line,
            COALESCE(NULLIF(o.delivery_city, ''), ca.city) AS city,
            COALESCE(NULLIF(o.delivery_state, ''), ca.state) AS state,
            COALESCE(NULLIF(o.delivery_pincode, ''), ca.pincode) AS pincode
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        LEFT JOIN customer_addresses ca
            ON ca.id = o.address_id
            AND ca.customer_id = o.customer_id
        WHERE o.id = :order_id
        LIMIT 1
    ");

    $stmt->execute([":order_id" => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        http_response_code(404);
        exit("Order not found.");
    }

    $itemStmt = $pdo->prepare("
        SELECT
            product_code,
            product_name,
            product_image,
            unit_price,
            quantity,
            line_total
        FROM order_items
        WHERE order_id = :order_id
        ORDER BY id ASC
    ");

    $itemStmt->execute([":order_id" => $orderId]);
    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit("Unable to load order details.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Details | AquaSoft Admin</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #253047;
}

.container {
    max-width: 1150px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 22px;
}

h1 {
    margin: 0 0 8px;
}

.muted {
    color: #687386;
    font-size: 14px;
}

.top-link {
    color: #087b55;
    text-decoration: none;
    font-weight: bold;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px #0000000b;
}

.panel h2 {
    font-size: 18px;
    margin: 0 0 20px;
}

.order-header {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    align-items: center;
}

.order-number {
    font-size: 20px;
    font-weight: bold;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: capitalize;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.danger {
    background: #fee2e2;
    color: #991b1b;
}

.warning {
    background: #fef3c7;
    color: #92400e;
}

.info {
    background: #dbeafe;
    color: #1e40af;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 30px;
}

.detail-label {
    color: #687386;
    font-size: 13px;
    margin-bottom: 6px;
}

.detail-value {
    font-weight: 600;
    overflow-wrap: anywhere;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 14px 10px;
    border-bottom: 1px solid #e9edf2;
    text-align: left;
}

th {
    background: #f8fafc;
    font-size: 13px;
    white-space: nowrap;
}

td {
    font-size: 14px;
}

.number {
    text-align: right;
    white-space: nowrap;
}

.totals {
    max-width: 380px;
    margin: 20px 0 0 auto;
}

.total-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    gap: 15px;
}

.grand-total {
    border-top: 2px solid #e9edf2;
    margin-top: 8px;
    padding-top: 16px;
    font-size: 19px;
    font-weight: bold;
    color: #087b65;
}

.note {
    background: #f8fafc;
    padding: 15px;
    border-radius: 8px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

@media(max-width: 650px) {
    body {
        padding: 14px;
    }

    .panel {
        padding: 16px;
    }

    .details-grid {
        grid-template-columns: 1fr;
    }

    .table-wrap {
        overflow-x: auto;
    }

    table {
        min-width: 650px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Order Details</h1>
            <div class="muted">Complete customer order information</div>
        </div>

        <a class="top-link" href="index.php">
            &larr; Back to Orders
        </a>
    </div>

    <div class="panel">
        <div class="order-header">
            <div>
                <div class="muted">Order Number</div>
                <div class="order-number"><?= e($order["order_number"]) ?></div>
            </div>

            <span class="status <?= statusClass((string)$order["order_status"]) ?>">
                <?= e($order["order_status"]) ?>
            </span>
        </div>

        <div class="muted" style="margin-top:12px;">
            Placed on:
            <?= $order["created_at"]
                ? e(date("d M Y, h:i A", strtotime($order["created_at"])))
                : "-" ?>
        </div>
    </div>

    <div class="panel">
        <h2>Customer Information</h2>

        <div class="details-grid">
            <div>
                <div class="detail-label">Customer Name</div>
                <div class="detail-value"><?= e($order["customer_name"]) ?></div>
            </div>

            <div>
                <div class="detail-label">Mobile Number</div>
                <div class="detail-value"><?= e($order["customer_phone"]) ?></div>
            </div>

            <div>
                <div class="detail-label">Email Address</div>
                <div class="detail-value"><?= e($order["customer_email"] ?: "-") ?></div>
            </div>

            <div>
                <div class="detail-label">Customer ID</div>
                <div class="detail-value"><?= (int)$order["customer_id"] ?></div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Delivery Address</h2>

        <?php if ($order["address_line"] || $order["city"] || $order["pincode"]): ?>
            <div class="detail-value"><?= e($order["address_line"]) ?></div>
            <div class="muted" style="margin-top:7px;">
                <?= e($order["city"]) ?>,
                <?= e($order["state"]) ?> -
                <?= e($order["pincode"]) ?>
            </div>
        <?php else: ?>
            <div class="muted">Delivery address is not available.</div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Ordered Products</h2>

        <?php if (empty($items)): ?>

            <p class="muted">No product items found for this order.</p>

        <?php else: ?>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Product Code</th>
                            <th class="number">Unit Price</th>
                            <th class="number">Quantity</th>
                            <th class="number">Total</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><strong><?= e($item["product_name"]) ?></strong></td>
                            <td><?= e($item["product_code"]) ?></td>
                            <td class="number">
                                &#8377;<?= number_format((float)$item["unit_price"], 2) ?>
                            </td>
                            <td class="number"><?= (int)$item["quantity"] ?></td>
                            <td class="number">
                                &#8377;<?= number_format((float)$item["line_total"], 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

        <div class="totals">
            <div class="total-row">
                <span>Subtotal</span>
                <strong>&#8377;<?= number_format((float)$order["subtotal"], 2) ?></strong>
            </div>

            <div class="total-row">
                <span>Delivery Charges</span>
                <strong>&#8377;<?= number_format((float)$order["shipping_charge"], 2) ?></strong>
            </div>

            <div class="total-row grand-total">
                <span>Grand Total</span>
                <span>&#8377;<?= number_format((float)$order["total_amount"], 2) ?></span>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Payment Information</h2>

        <div class="details-grid">
            <div>
                <div class="detail-label">Payment Method</div>
                <div class="detail-value"><?= e(strtoupper($order["payment_method"])) ?></div>
            </div>

            <div>
                <div class="detail-label">Payment Status</div>
                <span class="status <?= statusClass((string)$order["payment_status"]) ?>">
                    <?= e($order["payment_status"]) ?>
                </span>
            </div>
        </div>
    </div>

    <?php if (!empty($order["customer_note"])): ?>
        <div class="panel">
            <h2>Customer Note</h2>
            <div class="note"><?= nl2br(e($order["customer_note"])) ?></div>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
