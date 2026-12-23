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

.page-heading {
    display: flex;
    align-items: center;
    gap: 9px;
}

.page-heading h1 {
    margin: 0;
}



.muted {
    color: #687386;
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
.mobile-section-heading { display: none; }

@media(max-width: 600px) {
    body {
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
        padding: 12px;
    }

    .container {
        width: 100%;
        max-width: 100%;
    }

    .header {
        align-items: flex-start;
        margin-bottom: 16px;
    }

    .header h1 {
        margin: 0;
        color: #1d2b3c;
        font-size: 22px;
        line-height: 1.2;
        letter-spacing: -.3px;
    }
    .header .muted { margin-top: 6px; font-size: 12px; line-height: 1.45; }

    .header-actions {
        display: flex;
        width: 100%;
        gap: 8px;
    }

    .add-button {
        display: flex;
        min-height: 42px;
        align-items: center;
        justify-content: center;
        padding: 8px 10px;
        text-align: center;
    }

    .panel {
        overflow: visible;
        padding: 16px;
        width: 100%;
        border: 1px solid #e7ebf0;
        border-radius: 14px;
        box-shadow: 0 3px 12px #2034480d;
    }

    .count {
        margin: 2px 2px 12px;
        font-size: 13px;
    }
    .mobile-section-heading {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 13px;
        color: #253047;
        font-size: 16px;
    }
    .mobile-section-heading::before {
        content: "▦";
        display: grid;
        width: 25px;
        height: 25px;
        place-items: center;
        border-radius: 7px;
        background: #eaf7f5;
        color: #087b65;
    }

    table,
    tbody,
    tr,
    td {
        width: 100%;
        min-width: 0;
    }

    table {
        display: block;
        border-collapse: separate;
    }

    thead {
        display: none;
    }

    tbody {
        display: grid;
        gap: 10px;
    }

    tbody tr {
        position: relative;
        display: grid;
        grid-template-columns: 72px minmax(0, 1fr) auto 18px;
        align-items: center;
        column-gap: 9px;
        min-height: 72px;
        padding: 8px 8px 8px 10px;
        border: 1px solid #edf0f4;
        border-radius: 11px;
        background: #fff;
        box-shadow: 0 2px 8px #2530470a;
    }

    tbody td {
        display: block;
        min-width: 0;
        padding: 0;
        border: 0;
        overflow-wrap: anywhere;
    }

    tbody td:nth-child(1) {
        grid-column: 1;
        grid-row: 1;
        padding: 0;
    }

    tbody td:nth-child(2) {
        grid-column: 2;
        grid-row: 1;
        align-self: center;
        padding: 0;
    }

    tbody td:nth-child(3) {
        grid-column: 3;
        grid-row: 1;
        max-width: 82px;
        padding: 5px 7px;
        border-radius: 999px;
        background: #eaf3ff;
        color: #355f91;
        font-size: 10px;
        font-weight: 700;
        line-height: 1.15;
        text-align: center;
        white-space: normal;
    }

    tbody td:nth-child(n + 4) {
        display: none;
    }

    tbody tr::after {
        content: "›";
        grid-column: 4;
        grid-row: 1;
        color: #96a0ae;
        font-size: 24px;
        line-height: 1;
        text-align: right;
    }

    tbody td:nth-child(2) strong {
        display: block;
        font-size: 13px;
        line-height: 1.3;
    }

    tbody td:nth-child(2) small {
        display: block;
        margin-top: 4px;
        color: #687386;
        font-size: 11px;
        overflow-wrap: anywhere;
    }

    .product-image {
        width: 58px;
        height: 58px;
    }

    tbody tr td[colspan] {
        grid-column: 1 / -1;
        display: block;
    }

    tbody tr td[colspan]::before {
        content: none;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">

        <div>
            <div class="page-heading">
                <h1>Products Management</h1>
            </div>
            <div class="muted">Manage AquaSoft products</div>
        </div>

        <div class="header-actions">

            <a class="add-button" href="product-form.php">
                + Add New Product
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
            <h2 class="mobile-section-heading">Products</h2>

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

                        <tr
                            class="mobile-product-row"
                            data-edit-url="edit.php?id=<?= (int)$product["id"] ?>"
                        >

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

<script>
(function () {
    if (!window.matchMedia || !window.matchMedia("(max-width: 600px)").matches) {
        return;
    }

    document.querySelectorAll(".mobile-product-row").forEach(function (row) {
        row.setAttribute("role", "link");
        row.setAttribute("tabindex", "0");

        function openProduct() {
            window.location.href = row.dataset.editUrl;
        }

        row.addEventListener("click", openProduct);
        row.addEventListener("keydown", function (event) {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                openProduct();
            }
        });
    });
}());
</script>
</body>
</html>
