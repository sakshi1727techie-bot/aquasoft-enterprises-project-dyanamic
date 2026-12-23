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

$search = trim((string)($_GET["search"] ?? ""));
$status = trim((string)($_GET["status"] ?? ""));

$allowedStatuses = [
    "pending",
    "confirmed",
    "processing",
    "shipped",
    "delivered",
    "cancelled"
];

$orders = [];
$error = null;

try {
    $sql = "
        SELECT
            o.id,
            o.order_number,
            o.total_amount,
            o.payment_method,
            o.payment_status,
            o.order_status,
            o.created_at,
            c.name AS customer_name,
            c.phone AS customer_phone,
            COUNT(oi.id) AS total_items
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE 1=1
    ";

    $params = [];

    if ($search !== "") {
        $sql .= "
            AND (
                o.order_number LIKE :search_order
                OR c.name LIKE :search_name
                OR c.phone LIKE :search_phone
            )
        ";

        $searchTerm = "%" . $search . "%";

        $params[":search_order"] = $searchTerm;
        $params[":search_name"] = $searchTerm;
        $params[":search_phone"] = $searchTerm;
    }

    if (in_array($status, $allowedStatuses, true)) {
        $sql .= " AND o.order_status = :status";
        $params[":status"] = $status;
    }

    $sql .= "
        GROUP BY
            o.id,
            o.order_number,
            o.total_amount,
            o.payment_method,
            o.payment_status,
            o.order_status,
            o.created_at,
            c.name,
            c.phone
        ORDER BY o.created_at DESC, o.id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $error = "Unable to load orders. Please try again.";
}

$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

function statusClass(string $status): string
{
    $status = strtolower($status);

    if ($status === "delivered" || $status === "confirmed") {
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Orders Management | AquaSoft Admin</title>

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
    max-width: 1300px;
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

.summary {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px #0000000b;
}

.summary strong {
    font-size: 25px;
    color: #087b65;
}

.panel {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px #0000000b;
    overflow-x: auto;
}

.filters {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

input,
select {
    padding: 11px 13px;
    border: 1px solid #d5dce5;
    border-radius: 7px;
    font-size: 14px;
}

input {
    min-width: 240px;
}

button {
    padding: 11px 18px;
    border: none;
    border-radius: 7px;
    background: #087b65;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.reset-link {
    padding: 11px 15px;
    color: #475569;
    text-decoration: none;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th,
td {
    padding: 14px 11px;
    text-align: left;
    border-bottom: 1px solid #e9edf2;
}

th {
    background: #f8fafc;
    white-space: nowrap;
}

.status {
    display: inline-block;
    padding: 5px 10px;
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

.view-button {
    display: inline-block;
    padding: 8px 13px;
    background: #e0f2fe;
    color: #075985;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 45px 15px;
    color: #64748b;
}

.empty h3 {
    color: #253047;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 14px;
    border-radius: 8px;
}
.mobile-section-heading { display: none; }

@media(max-width: 600px) {
    body { width: 100%; max-width: 100%; overflow-x: hidden; padding: 12px; background: #f1f5f9; }
    .container { width: 100%; max-width: 100%; }
    .header { margin-bottom: 14px; }
    .header h1 { margin: 0; color: #1d2b3c; font-size: 22px; line-height: 1.2; letter-spacing: -.3px; }
    .header .muted { margin-top: 6px; font-size: 12px; line-height: 1.45; }
    .summary,
    .panel {
        width: 100%;
        padding: 16px;
        border: 1px solid #e7ebf0;
        border-radius: 14px;
        box-shadow: 0 3px 12px #2034480d;
    }
    .summary { margin-bottom: 14px; }
    .summary strong { font-size: 22px; }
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

    .filters input,
    .filters select {
        width: 100%;
        min-width: 0;
        min-height: 43px;
        border: 1px solid #d7dee8;
        border-radius: 9px;
        background: #fff;
    }
    .filters input:focus, .filters select:focus { border-color: #087b65; outline: 0; box-shadow: 0 0 0 3px #087b651a; }
    .filters button { min-height: 40px; border-radius: 9px; background: #087b65; }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <div class="page-heading">
                <h1>Orders Management</h1>
            </div>
            <div class="muted">View and manage customer orders</div>
        </div>
    </div>

    <div class="summary">
        <div class="muted">Total Orders</div>
        <strong><?= $totalOrders ?></strong>
    </div>

    <div class="panel">
        <h2 class="mobile-section-heading">Orders</h2>

        <?php if ($error !== null): ?>

            <div class="error"><?= e($error) ?></div>

        <?php else: ?>

            <form method="GET" class="filters">

                <input
                    type="text"
                    name="search"
                    placeholder="Search order number, customer or mobile"
                    value="<?= e($search) ?>"
                >

                <select name="status">
                    <option value="">All Order Statuses</option>

                    <?php foreach ($allowedStatuses as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= $status === $option ? "selected" : "" ?>
                        >
                            <?= e(ucfirst($option)) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <button type="submit">Search</button>

                <a href="index.php" class="reset-link">Reset</a>

            </form>

            <?php if (empty($orders)): ?>

                <div class="empty">
                    <h3>No Orders Found</h3>

                    <?php if ($totalOrders === 0): ?>
                        <p>No customer orders have been placed yet.</p>
                    <?php else: ?>
                        <p>No orders match your search or selected filter.</p>
                    <?php endif; ?>
                </div>

            <?php else: ?>

                <table>

                    <thead>
                        <tr>
                            <th>Order Number</th>
                            <th>Customer</th>
                            <th>Mobile</th>
                            <th>Items</th>
                            <th>Total Amount</th>
                            <th>Payment</th>
                            <th>Payment Status</th>
                            <th>Order Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($orders as $order): ?>

                        <tr>

                            <td>
                                <strong><?= e($order["order_number"]) ?></strong>
                            </td>

                            <td><?= e($order["customer_name"]) ?></td>

                            <td><?= e($order["customer_phone"]) ?></td>

                            <td><?= (int)$order["total_items"] ?></td>

                            <td>
                                ₹<?= number_format((float)$order["total_amount"], 2) ?>
                            </td>

                            <td><?= e(strtoupper($order["payment_method"])) ?></td>

                            <td>
                                <span class="status <?= statusClass((string)$order["payment_status"]) ?>">
                                    <?= e($order["payment_status"]) ?>
                                </span>
                            </td>

                            <td>
                                <span class="status <?= statusClass((string)$order["order_status"]) ?>">
                                    <?= e($order["order_status"]) ?>
                                </span>
                            </td>

                            <td>
                                <?= $order["created_at"]
                                    ? e(date("d M Y, h:i A", strtotime($order["created_at"])))
                                    : "-" ?>
                            </td>

                            <td>
                                <a
                                    class="view-button"
                                    href="view.php?id=<?= (int)$order["id"] ?>"
                                >
                                    View Details
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
