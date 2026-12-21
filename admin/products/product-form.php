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

try {
    $stmt = $pdo->query("
        SELECT id, name, parent_id
        FROM categories
        WHERE status = 'active'
        ORDER BY
            CASE WHEN parent_id IS NULL THEN id ELSE parent_id END,
            parent_id IS NOT NULL,
            name
    ");

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $categories = [];
    $error = "Unable to load categories.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Product | AquaSoft Admin</title>
<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #253047;
}

.container {
    max-width: 850px;
    margin: auto;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px #0000000b;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

a {
    color: #087b55;
    text-decoration: none;
    font-weight: bold;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.full {
    grid-column: 1 / -1;
}

input, select, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font: inherit;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

button {
    margin-top: 20px;
    padding: 12px 22px;
    border: 0;
    border-radius: 7px;
    background: #087b65;
    color: white;
    font-size: 15px;
    cursor: pointer;
}

@media(max-width:600px) {
    body { padding: 12px; }
    .panel { padding: 16px; }
    .form-grid { grid-template-columns: 1fr; }
    .full { grid-column: auto; }
}
</style>
</head>
<body>

<div class="container">

    <div class="header">
        <h1>Add New Product</h1>
        <a href="index.php">← Back to Products</a>
    </div>

    <div class="panel">

        <?php if (isset($error)): ?>
            <p><?= e($error) ?></p>
        <?php elseif (empty($categories)): ?>
            <p>No active categories found.</p>
        <?php else: ?>

            <form action="save-product.php" method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(staff_auth_csrf_token()) ?>"
                >

                <div class="form-grid">

                    <div class="field">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" maxlength="200" required>
                    </div>

                    <div class="field">
                        <label for="product_code">Product Code *</label>
                        <input type="text" id="product_code" name="product_code" maxlength="100" required>
                    </div>

                    <div class="field">
                        <label for="slug">Product Slug *</label>
                        <input type="text" id="slug" name="slug" maxlength="220" required>
                    </div>

                    <div class="field">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Category</option>

                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int)$category["id"] ?>">
                                    <?= e($category["parent_id"] === null
                                        ? $category["name"]
                                        : "— " . $category["name"]) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="field">
                        <label for="subcategory">Subcategory (optional)</label>
                        <input type="text" id="subcategory" name="subcategory" maxlength="120">
                    </div>

                    <div class="field">
                        <label for="badge">Badge (optional)</label>
                        <input type="text" id="badge" name="badge" maxlength="50">
                    </div>

                    <div class="field">
                        <label for="price">Selling Price (₹) *</label>
                        <input type="number" id="price" name="price" min="0" max="9999999999.99" step="0.01" required>
                    </div>

                    <div class="field">
                        <label for="mrp">MRP (₹) *</label>
                        <input type="number" id="mrp" name="mrp" min="0" max="9999999999.99" step="0.01" required>
                    </div>

                    <div class="field">
                        <label for="stock_quantity">Stock Quantity *</label>
                        <input type="number" id="stock_quantity" name="stock_quantity" min="0" max="4294967295" value="0" required>
                    </div>

                    <div class="field">
                        <label for="low_stock_limit">Low Stock Limit</label>
                        <input type="number" id="low_stock_limit" name="low_stock_limit" min="0" max="4294967295" value="5">
                    </div>

                    <div class="field full">
                        <label for="image">Product Image *</label>
                        <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" required>
                    </div>

                    <div class="field full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"></textarea>
                    </div>

                    <div class="field">
                        <label for="cap">Capacity</label>
                        <input type="text" id="cap" name="cap" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="tds">TDS</label>
                        <input type="text" id="tds" name="tds" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="mount_type">Mount Type</label>
                        <input type="text" id="mount_type" name="mount_type" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="stages">Stages</label>
                        <input type="text" id="stages" name="stages" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="power">Power</label>
                        <input type="text" id="power" name="power" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="material">Material</label>
                        <input type="text" id="material" name="material" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                </div>

                <button type="submit">Save Product</button>

            </form>

        <?php endif; ?>

    </div>
</div>

</body>
</html>
