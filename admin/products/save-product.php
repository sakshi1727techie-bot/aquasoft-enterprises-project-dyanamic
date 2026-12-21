<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

require_once __DIR__ . "/../../config/db.php";

function fail(string $message): never
{
    http_response_code(400);
    exit($message . ' <a href="product-form.php">Go Back</a>');
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// CSRF verification
$csrfToken = $_POST["csrf_token"] ?? "";

if (!is_string($csrfToken) || !staff_auth_verify_csrf($csrfToken)) {
    fail("Invalid or expired form session. Please try again.");
}

// Required fields
$name = trim((string)($_POST["name"] ?? ""));
$productCode = trim((string)($_POST["product_code"] ?? ""));
$slug = strtolower(trim((string)($_POST["slug"] ?? "")));
$categoryId = filter_var(
    $_POST["category_id"] ?? null,
    FILTER_VALIDATE_INT
);

$priceInput = $_POST["price"] ?? "";
$mrpInput = $_POST["mrp"] ?? "";

if (
    $name === "" ||
    $productCode === "" ||
    $slug === "" ||
    $categoryId === false ||
    $categoryId === null ||
    !is_numeric($priceInput) ||
    !is_numeric($mrpInput)
) {
    fail("Please enter all required product details correctly.");
}

if (mb_strlen($name) > 200 || mb_strlen($productCode) > 100 || mb_strlen($slug) > 220) {
    fail("One or more fields exceed the allowed length.");
}

if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    fail("Slug must contain lowercase letters, numbers and hyphens only.");
}

if (!preg_match('/^[a-zA-Z0-9_-]+$/', $productCode)) {
    fail("Product Code can contain letters, numbers, hyphens and underscores only.");
}

$price = (float)$priceInput;
$mrp = (float)$mrpInput;

if (
    !is_finite($price) ||
    !is_finite($mrp) ||
    $price < 0 ||
    $mrp < $price ||
    $mrp > 9999999999.99
) {
    fail("Please enter valid prices. MRP must be equal to or greater than Selling Price.");
}

// Optional fields
$subcategory = trim((string)($_POST["subcategory"] ?? ""));
$description = trim((string)($_POST["description"] ?? ""));
$badge = trim((string)($_POST["badge"] ?? ""));

$cap = trim((string)($_POST["cap"] ?? ""));
$tds = trim((string)($_POST["tds"] ?? ""));
$mountType = trim((string)($_POST["mount_type"] ?? ""));
$stages = trim((string)($_POST["stages"] ?? ""));
$power = trim((string)($_POST["power"] ?? ""));
$material = trim((string)($_POST["material"] ?? ""));

$optionalLengths = [
    "subcategory" => [$subcategory, 120],
    "badge" => [$badge, 50],
    "cap" => [$cap, 255],
    "tds" => [$tds, 255],
    "mount_type" => [$mountType, 255],
    "stages" => [$stages, 255],
    "power" => [$power, 255],
    "material" => [$material, 255],
];

foreach ($optionalLengths as $field => [$value, $limit]) {
    if (mb_strlen($value) > $limit) {
        fail("The " . $field . " field is too long.");
    }
}

$status = $_POST["status"] ?? "active";

if (!in_array($status, ["active", "inactive"], true)) {
    fail("Invalid product status.");
}

// Stock validation
$stock = filter_var(
    $_POST["stock_quantity"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 0, "max_range" => 4294967295]]
);

$lowStockLimit = filter_var(
    $_POST["low_stock_limit"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 0, "max_range" => 4294967295]]
);

if ($stock === false || $lowStockLimit === false) {
    fail("Please enter valid stock values.");
}

// Verify active category
try {
    $categoryStmt = $pdo->prepare("
        SELECT id
        FROM categories
        WHERE id = ? AND status = 'active'
        LIMIT 1
    ");

    $categoryStmt->execute([$categoryId]);

    if (!$categoryStmt->fetchColumn()) {
        fail("Please select a valid active category.");
    }

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    fail("Unable to verify category.");
}

// Image validation
if (!isset($_FILES["image"]) || !is_array($_FILES["image"])) {
    fail("Please select a product image.");
}

$image = $_FILES["image"];

if ($image["error"] !== UPLOAD_ERR_OK) {
    fail("Image upload failed. Please select another image.");
}

if ($image["size"] <= 0 || $image["size"] > 5 * 1024 * 1024) {
    fail("Image size must be between 1 byte and 5 MB.");
}

if (!is_uploaded_file($image["tmp_name"])) {
    fail("Invalid image upload.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($image["tmp_name"]);

$allowedTypes = [
    "image/jpeg" => "jpg",
    "image/png" => "png",
    "image/webp" => "webp",
];

if (!isset($allowedTypes[$mimeType])) {
    fail("Only JPG, PNG and WEBP images are allowed.");
}

$uploadDirectory = __DIR__ . "/../../uploads/products/";

if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
    fail("Product image upload folder is not available.");
}

$filename = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mimeType];

$absoluteImagePath = $uploadDirectory . $filename;
$relativeImagePath = "uploads/products/" . $filename;

if (!move_uploaded_file($image["tmp_name"], $absoluteImagePath)) {
    fail("Unable to save product image.");
}

try {
    $pdo->beginTransaction();

    // Insert product
    $insertProduct = $pdo->prepare("
        INSERT INTO products (
            product_code,
            name,
            slug,
            category_id,
            subcategory,
            description,
            badge,
            price,
            mrp,
            status,
            cap,
            tds,
            mount_type,
            stages,
            power,
            material
        ) VALUES (
            :product_code,
            :name,
            :slug,
            :category_id,
            :subcategory,
            :description,
            :badge,
            :price,
            :mrp,
            :status,
            :cap,
            :tds,
            :mount_type,
            :stages,
            :power,
            :material
        )
    ");

    $insertProduct->execute([
        ":product_code" => $productCode,
        ":name" => $name,
        ":slug" => $slug,
        ":category_id" => $categoryId,
        ":subcategory" => $subcategory !== "" ? $subcategory : null,
        ":description" => $description !== "" ? $description : null,
        ":badge" => $badge !== "" ? $badge : null,
        ":price" => number_format($price, 2, ".", ""),
        ":mrp" => number_format($mrp, 2, ".", ""),
        ":status" => $status,
        ":cap" => $cap !== "" ? $cap : null,
        ":tds" => $tds !== "" ? $tds : null,
        ":mount_type" => $mountType !== "" ? $mountType : null,
        ":stages" => $stages !== "" ? $stages : null,
        ":power" => $power !== "" ? $power : null,
        ":material" => $material !== "" ? $material : null,
    ]);

    $productId = (int)$pdo->lastInsertId();

    // Insert inventory
    $insertInventory = $pdo->prepare("
        INSERT INTO inventory (
            product_id,
            stock_quantity,
            low_stock_limit
        ) VALUES (?, ?, ?)
    ");

    $insertInventory->execute([
        $productId,
        $stock,
        $lowStockLimit
    ]);

    // Insert product image
    $insertImage = $pdo->prepare("
        INSERT INTO product_images (
            product_id,
            image_path,
            is_primary,
            sort_order
        ) VALUES (?, ?, 1, 0)
    ");

    $insertImage->execute([
        $productId,
        $relativeImagePath
    ]);

    $pdo->commit();

    header("Location: index.php?added=1");
    exit;

} catch (Throwable $exception) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (is_file($absoluteImagePath)) {
        unlink($absoluteImagePath);
    }

    error_log($exception->getMessage());

    fail("Unable to save product. Product Code or Slug may already exist.");
}