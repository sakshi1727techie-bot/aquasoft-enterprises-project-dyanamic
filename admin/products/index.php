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
    $sql = "
        SELECT
            p.id,
            p.product_code,
            p.name,
            p.price,
            p.mrp,
            p.status,
            c.name AS category,
            COALESCE(i.stock_quantity, 0) AS stock,
            (
                SELECT pi.image_path
                FROM product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.is_primary DESC, pi.sort_order ASC
                LIMIT 1
            ) AS image
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN inventory i ON i.product_id = p.id
        ORDER BY p.id ASC
    ";

    $products = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $products = [];
    $error = "Unable to load products. Please try again.";
}

$added = isset($_GET["added"]) && $_GET["added"] === "1";
$updated = isset($_GET["updated"]) && $_GET["updated"] === "1";
$statusChanged = isset($_GET["status_changed"]) && $_GET["status_changed"] === "1";

$csrfToken = staff_auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Products Management | AquaSoft Admin</title>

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
    max-width: 1250px;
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

.header-actions {
    display: flex;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
}

h1 {
    margin: 0 0 8px;
}

.muted {
    color: #687386;
}

.top-link {
    text-decoration: none;
    color: #087b55;
    font-weight: bold;
}

.add-button {
    display: inline-block;
    padding: 12px 18px;
    background: #087b65;
    color: white;
    text-decoration: none;
    font-weight: bold;
    border-radius: 7px;
}

.add-button:hover {
    background: #06634f;
}

.panel {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px #0000000b;
    overflow-x: auto;
}

.success-message {
    background: #dcfce7;
    color: #166534;
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th,
td {
    padding: 13px 10px;
    text-align: left;
    border-bottom: 1px solid #e9edf2;
}

th {
    background: #f8fafc;
}

.product-image {
    width: 58px;
    height: 58px;
    object-fit: contain;
    border: 1px solid #eee;
    border-radius: 7px;
    background: white;
}

.status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.active {
    background: #dcfce7;
    color: #166534;
}

.inactive {
    background: #fee2e2;
    color: #991b1b;
}

.edit-button {
    display: inline-block;
    padding: 8px 14px;
    background: #e0f2fe;
    color: #075985;
    text-decoration: none;
    font-weight: bold;
    border-radius: 6px;
}

.edit-button:hover {
    background: #bae6fd;
}

.action-buttons {
    display: flex;
    align-items: center;
    gap: 8px;
}

.status-button {
    display: inline-block;
    padding: 8px 12px;
    border: none;
    border-radius: 6px;
    font-weight: bold;
    cursor: pointer;
}

.deactivate-button {
    background: #fee2e2;
    color: #991b1b;
}

.activate-button {
    background: #dcfce7;
    color: #166534;
}

.count {
    margin-bottom: 15px;
}

@media(max-width: 600px) {
    body {
        padding: 14px;
    }

    .panel {
        padding: 12px;
    }

    .header-actions {
        width: 100%;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">

        <div>
            <h1>Products Management</h1>
            <div class="muted">Manage AquaSoft products</div>
        </div>

        <div class="header-actions">

            <a class="add-button" href="product-form.php">
                + Add New Product
            </a>

            <a class="top-link" href="../dashboard/admin.php">
                ← Back to Dashboard
            </a>

        </div>

    </div>

    <?php if ($added): ?>
        <div class="success-message">
            Product added successfully!
        </div>
    <?php endif; ?>

    <?php if ($updated): ?>
        <div class="success-message">
            Product updated successfully!
        </div>
    <?php endif; ?>

    <?php if ($statusChanged): ?>
        <div class="success-message">
            Product status updated successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>

        <div class="panel">
            <?= e($error) ?>
        </div>

    <?php else: ?>

        <div class="panel">

            <div class="count">
                <strong>Total Products: <?= count($products) ?></strong>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>MRP</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($products)): ?>

                    <tr>
                        <td colspan="8">No products found.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($products as $product): ?>

                        <?php
                        $isActive = $product["status"] === "active";
                        ?>

                        <tr>

                            <td>
                                <?php if (!empty($product["image"])): ?>

                                    <img
                                        class="product-image"
                                        src="../../<?= e($product["image"]) ?>"
                                        alt="<?= e($product["name"]) ?>"
                                    >

                                <?php else: ?>

                                    No Image

                                <?php endif; ?>
                            </td>

                            <td>
                                <strong><?= e($product["name"]) ?></strong>
                                <br>
                                <small><?= e($product["product_code"]) ?></small>
                            </td>

                            <td><?= e($product["category"]) ?></td>

                            <td>
                                ₹<?= number_format((float)$product["price"], 2) ?>
                            </td>

                            <td>
                                ₹<?= number_format((float)$product["mrp"], 2) ?>
                            </td>

                            <td><?= (int)$product["stock"] ?></td>

                            <td>
                                <span class="status <?= $isActive ? "active" : "inactive" ?>">
                                    <?= e(ucfirst($product["status"])) ?>
                                </span>
                            </td>

                            <td>
                                <div class="action-buttons">

                                    <a
                                        href="edit.php?id=<?= (int)$product["id"] ?>"
                                        class="edit-button"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="toggle-status.php"
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to <?= $isActive ? 'deactivate' : 'activate' ?> this product?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int)$product["id"] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="new_status"
                                            value="<?= $isActive ? 'inactive' : 'active' ?>"
                                        >

                                        <?php if ($isActive): ?>

                                            <button
                                                type="submit"
                                                class="status-button deactivate-button"
                                            >
                                                Deactivate
                                            </button>

                                        <?php else: ?>

                                            <button
                                                type="submit"
                                                class="status-button activate-button"
                                            >
                                                Activate
                                            </button>

                                        <?php endif; ?>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
