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

$productId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    exit("Invalid product ID.");
}

try {
    $stmt = $pdo->prepare("
        SELECT
            p.*,
            COALESCE(i.stock_quantity, 0) AS stock_quantity,
            COALESCE(i.low_stock_limit, 5) AS low_stock_limit,
            (
                SELECT pi.image_path
                FROM product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.is_primary DESC, pi.sort_order ASC
                LIMIT 1
            ) AS image
        FROM products p
        LEFT JOIN inventory i ON i.product_id = p.id
        WHERE p.id = :id
        LIMIT 1
    ");

    $stmt->execute(["id" => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        exit("Product not found.");
    }

    $categories = $pdo->query("
        SELECT id, name, parent_id
        FROM categories
        WHERE status = 'active'
        ORDER BY parent_id IS NOT NULL, parent_id, name
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    exit("Unable to load product details.");
}

$csrfToken = staff_auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Product | AquaSoft Admin</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    color: #253047;
}

.container {
    max-width: 950px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

h1 {
    margin: 0 0 7px;
}

.edit-heading {
    display: flex;
    align-items: center;
    gap: 9px;
}

.edit-heading h1 {
    margin: 0;
}

.products-icon-button {
    display: inline-grid;
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    place-items: center;
    border: 1px solid #d7dee8;
    border-radius: 8px;
    background: #fff;
    color: #087b65;
    text-decoration: none;
    transition: background-color .18s ease, border-color .18s ease, color .18s ease;
}

.products-icon-button:hover {
    border-color: #087b65;
    background: #edf8f5;
}

.products-icon-button svg {
    width: 18px;
    height: 18px;
}

.muted {
    color: #687386;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px #0000000b;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.full {
    grid-column: 1 / -1;
}

label {
    font-size: 14px;
    font-weight: bold;
}

input,
select,
textarea {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #d7dee8;
    border-radius: 7px;
    font: inherit;
    background: white;
}

textarea {
    min-height: 110px;
    resize: vertical;
}

.current-image {
    width: 120px;
    height: 120px;
    object-fit: contain;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 5px;
}

.note {
    font-size: 12px;
    color: #687386;
}

.submit-button {
    margin-top: 22px;
    padding: 13px 22px;
    border: 0;
    border-radius: 7px;
    background: #087b65;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.submit-button:hover {
    background: #06634f;
}

@media(max-width: 650px) {
    body {
        padding: 14px;
    }

    .panel {
        padding: 17px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <div class="edit-heading">
                <a class="products-icon-button" href="index.php" aria-label="Products Management" title="Products Management">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </a>
                <h1>Edit Product</h1>
            </div>
            <div class="muted">
                Update existing AquaSoft product details
            </div>
        </div>

    </div>

    <div class="panel">

        <form
            action="update-product.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <input type="hidden" name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <input type="hidden" name="id"
                   value="<?= (int)$product["id"] ?>">

            <div class="form-grid">

                <div class="field">
                    <label>Product Name *</label>
                    <input type="text" name="name"
                           maxlength="200" required
                           value="<?= e($product["name"]) ?>">
                </div>

                <div class="field">
                    <label>Product Code *</label>
                    <input type="text" name="product_code"
                           maxlength="100" required
                           value="<?= e($product["product_code"]) ?>">
                </div>

                <div class="field">
                    <label>Slug *</label>
                    <input type="text" name="slug"
                           maxlength="220" required
                           value="<?= e($product["slug"]) ?>">
                </div>

                <div class="field">
                    <label>Category *</label>
                    <select name="category_id" required>
                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int)$category["id"] ?>"
                                <?= (int)$product["category_id"] === (int)$category["id"] ? "selected" : "" ?>
                            >
                                <?= $category["parent_id"] !== null ? "— " : "" ?><?= e($category["name"]) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label>Subcategory</label>
                    <input type="text" name="subcategory"
                           maxlength="120"
                           value="<?= e($product["subcategory"]) ?>">
                </div>

                <div class="field">
                    <label>Badge</label>
                    <input type="text" name="badge"
                           maxlength="50"
                           value="<?= e($product["badge"]) ?>">
                </div>

                <div class="field">
                    <label>Selling Price (₹) *</label>
                    <input type="number" name="price"
                           min="0" step="0.01" required
                           value="<?= e($product["price"]) ?>">
                </div>

                <div class="field">
                    <label>MRP (₹) *</label>
                    <input type="number" name="mrp"
                           min="0" step="0.01" required
                           value="<?= e($product["mrp"]) ?>">
                </div>

                <div class="field">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock_quantity"
                           min="0" step="1" required
                           value="<?= (int)$product["stock_quantity"] ?>">
                </div>

                <div class="field">
                    <label>Low Stock Limit</label>
                    <input type="number" name="low_stock_limit"
                           min="0" step="1" required
                           value="<?= (int)$product["low_stock_limit"] ?>">
                </div>

                <div class="field full">
                    <label>Current Product Image</label>

                    <?php if (!empty($product["image"])): ?>
                        <img
                            class="current-image"
                            src="../../<?= e($product["image"]) ?>"
                            alt="<?= e($product["name"]) ?>"
                        >
                    <?php else: ?>
                        <span class="note">No image available.</span>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label>Replace Product Image (Optional)</label>
                    <input type="file" name="image"
                           accept=".jpg,.jpeg,.png,.webp">
                    <span class="note">
                        Leave empty to keep the current image. Maximum size: 5 MB.
                    </span>
                </div>

                <div class="field full">
                    <label>Description</label>
                    <textarea name="description"><?= e($product["description"]) ?></textarea>
                </div>

                <div class="field">
                    <label>Capacity</label>
                    <input type="text" name="cap"
                           value="<?= e($product["cap"]) ?>">
                </div>

                <div class="field">
                    <label>TDS</label>
                    <input type="text" name="tds"
                           value="<?= e($product["tds"]) ?>">
                </div>

                <div class="field">
                    <label>Mount Type</label>
                    <input type="text" name="mount_type"
                           value="<?= e($product["mount_type"]) ?>">
                </div>

                <div class="field">
                    <label>Stages</label>
                    <input type="text" name="stages"
                           value="<?= e($product["stages"]) ?>">
                </div>

                <div class="field">
                    <label>Power</label>
                    <input type="text" name="power"
                           value="<?= e($product["power"]) ?>">
                </div>

                <div class="field">
                    <label>Material</label>
                    <input type="text" name="material"
                           value="<?= e($product["material"]) ?>">
                </div>

                <div class="field">
                    <label>Product Status *</label>
                    <select name="status" required>
                        <option value="active"
                            <?= $product["status"] === "active" ? "selected" : "" ?>>
                            Active
                        </option>
                        <option value="inactive"
                            <?= $product["status"] === "inactive" ? "selected" : "" ?>>
                            Inactive
                        </option>
                    </select>
                </div>

            </div>

            <button type="submit" class="submit-button">
                Update Product
            </button>

        </form>

    </div>

</div>

</body>
</html>
