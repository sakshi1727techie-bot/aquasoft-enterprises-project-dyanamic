<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

require_once __DIR__ . "/../../config/db.php";

function fail(string $message): void
{
    http_response_code(400);
    exit(
        '<p>' . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . '</p>
        <p><a href="javascript:history.back()">Go Back</a></p>'
    );
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

if (!staff_auth_verify_csrf($_POST["csrf_token"] ?? "")) {
    fail("Security verification failed. Please go back and try again.");
}

$id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    fail("Invalid product ID.");
}

$name = trim($_POST["name"] ?? "");
$productCode = trim($_POST["product_code"] ?? "");
$slug = trim($_POST["slug"] ?? "");
$categoryId = filter_var($_POST["category_id"] ?? null, FILTER_VALIDATE_INT);
$subcategory = trim($_POST["subcategory"] ?? "");
$badge = trim($_POST["badge"] ?? "");
$priceInput = trim($_POST["price"] ?? "");
$mrpInput = trim($_POST["mrp"] ?? "");
$description = trim($_POST["description"] ?? "");
$status = $_POST["status"] ?? "";

$cap = trim($_POST["cap"] ?? "");
$tds = trim($_POST["tds"] ?? "");
$mountType = trim($_POST["mount_type"] ?? "");
$stages = trim($_POST["stages"] ?? "");
$power = trim($_POST["power"] ?? "");
$material = trim($_POST["material"] ?? "");

$stockInput = $_POST["stock_quantity"] ?? "";
$lowStockInput = $_POST["low_stock_limit"] ?? "";

if (
    $name === "" ||
    strlen($name) > 200 ||
    $productCode === "" ||
    strlen($productCode) > 100 ||
    !preg_match('/^[a-zA-Z0-9_-]+$/', $productCode) ||
    $slug === "" ||
    strlen($slug) > 220 ||
    !preg_match('/^[a-z0-9-]+$/', $slug) ||
    !$categoryId ||
    !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $priceInput) ||
    !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $mrpInput)
) {
    fail("Please enter valid product details.");
}

$price = (float)$priceInput;
$mrp = (float)$mrpInput;

if ($price < 0 || $mrp < $price) {
    fail("MRP must be greater than or equal to the selling price.");
}

if (!in_array($status, ["active", "inactive"], true)) {
    fail("Invalid product status.");
}

$optionalFields = [
    "subcategory" => [$subcategory, 120],
    "badge" => [$badge, 50],
    "cap" => [$cap, 255],
    "tds" => [$tds, 255],
    "mount_type" => [$mountType, 255],
    "stages" => [$stages, 255],
    "power" => [$power, 255],
    "material" => [$material, 255],
];

foreach ($optionalFields as $field => [$value, $maxLength]) {
    if (strlen($value) > $maxLength) {
        fail("The " . $field . " field is too long.");
    }
}

$stock = filter_var($stockInput, FILTER_VALIDATE_INT);
$lowStock = filter_var($lowStockInput, FILTER_VALIDATE_INT);

if (
    $stock === false || $stock < 0 ||
    $lowStock === false || $lowStock < 0
) {
    fail("Please enter valid stock quantities.");
}

if (
    $stock > 4294967295 ||
    $lowStock > 4294967295
) {
    fail("Stock quantity is too large.");
}

$newImagePath = null;
$uploadedImageFullPath = null;

try {
    // Check whether the product exists.
    $check = $pdo->prepare("
        SELECT id
        FROM products
        WHERE id = :id
        LIMIT 1
    ");
    $check->execute(["id" => $id]);

    if (!$check->fetchColumn()) {
        fail("Product not found.");
    }

    // Check that the selected category is active.
    $categoryCheck = $pdo->prepare("
        SELECT id
        FROM categories
        WHERE id = :id AND status = 'active'
        LIMIT 1
    ");
    $categoryCheck->execute(["id" => $categoryId]);

    if (!$categoryCheck->fetchColumn()) {
        fail("Please select a valid active category.");
    }

    // Handle optional image upload.
    if (
        isset($_FILES["image"]) &&
        $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES["image"];

        if ($file["error"] !== UPLOAD_ERR_OK) {
            fail("Image upload failed.");
        }

        if (
            !is_uploaded_file($file["tmp_name"]) ||
            $file["size"] > 5 * 1024 * 1024
        ) {
            fail("Invalid image or image size exceeds 5 MB.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp",
        ];

        if (!isset($allowedTypes[$mime])) {
            fail("Only JPG, PNG and WEBP images are allowed.");
        }

        $uploadDirectory = __DIR__ . "/../../uploads/products";

        if (!is_dir($uploadDirectory)) {
            fail("Product image upload directory is missing.");
        }

        $filename = bin2hex(random_bytes(16))
            . "." . $allowedTypes[$mime];

        $uploadedImageFullPath = $uploadDirectory . "/" . $filename;

        if (!move_uploaded_file(
            $file["tmp_name"],
            $uploadedImageFullPath
        )) {
            fail("Unable to save the uploaded image.");
        }

        $newImagePath = "uploads/products/" . $filename;
    }

    $pdo->beginTransaction();

    // Update product details.
    $update = $pdo->prepare("
        UPDATE products
        SET
            product_code = :product_code,
            name = :name,
            slug = :slug,
            category_id = :category_id,
            subcategory = :subcategory,
            description = :description,
            badge = :badge,
            price = :price,
            mrp = :mrp,
            cap = :cap,
            tds = :tds,
            mount_type = :mount_type,
            stages = :stages,
            power = :power,
            material = :material,
            status = :status
        WHERE id = :id
    ");

    $update->execute([
        "product_code" => $productCode,
        "name" => $name,
        "slug" => $slug,
        "category_id" => $categoryId,
        "subcategory" => $subcategory !== "" ? $subcategory : null,
        "description" => $description !== "" ? $description : null,
        "badge" => $badge !== "" ? $badge : null,
        "price" => $price,
        "mrp" => $mrp,
        "cap" => $cap !== "" ? $cap : null,
        "tds" => $tds !== "" ? $tds : null,
        "mount_type" => $mountType !== "" ? $mountType : null,
        "stages" => $stages !== "" ? $stages : null,
        "power" => $power !== "" ? $power : null,
        "material" => $material !== "" ? $material : null,
        "status" => $status,
        "id" => $id,
    ]);

    // Update or create inventory record.
    $inventory = $pdo->prepare("
        INSERT INTO inventory (
            product_id,
            stock_quantity,
            low_stock_limit
        )
        VALUES (:product_id, :stock, :low_stock)
        ON DUPLICATE KEY UPDATE
            stock_quantity = VALUES(stock_quantity),
            low_stock_limit = VALUES(low_stock_limit)
    ");

    $inventory->execute([
        "product_id" => $id,
        "stock" => $stock,
        "low_stock" => $lowStock,
    ]);

    // Replace primary image only if a new image was uploaded.
    if ($newImagePath !== null) {

        $resetImages = $pdo->prepare("
            UPDATE product_images
            SET is_primary = 0
            WHERE product_id = :product_id
        ");
        $resetImages->execute(["product_id" => $id]);

        $imageCheck = $pdo->prepare("
            SELECT id
            FROM product_images
            WHERE product_id = :product_id
            ORDER BY id ASC
            LIMIT 1
        ");
        $imageCheck->execute(["product_id" => $id]);

        $existingImageId = $imageCheck->fetchColumn();

        if ($existingImageId) {
            $imageUpdate = $pdo->prepare("
                UPDATE product_images
                SET image_path = :image_path,
                    is_primary = 1,
                    sort_order = 0
                WHERE id = :id
            ");

            $imageUpdate->execute([
                "image_path" => $newImagePath,
                "id" => $existingImageId,
            ]);
        } else {
            $imageInsert = $pdo->prepare("
                INSERT INTO product_images (
                    product_id,
                    image_path,
                    is_primary,
                    sort_order
                )
                VALUES (:product_id, :image_path, 1, 0)
            ");

            $imageInsert->execute([
                "product_id" => $id,
                "image_path" => $newImagePath,
            ]);
        }
    }

    $pdo->commit();

    header("Location: index.php?updated=1");
    exit;

} catch (Throwable $exception) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (
        $uploadedImageFullPath !== null &&
        is_file($uploadedImageFullPath)
    ) {
        unlink($uploadedImageFullPath);
    }

    error_log($exception->getMessage());

    fail(
        "Unable to update product. Please check the product code and slug are not already in use."
    );
}
