<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

require_once __DIR__ . "/../../config/db.php";

function e($value): string {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$allowedStatuses = ["new", "contacted", "converted", "closed"];
$error = null;
$success = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $token = (string)($_POST["csrf_token"] ?? "");
        if (!staff_auth_verify_csrf($token)) {
            throw new RuntimeException("Invalid security token. Refresh the page.");
        }

        $id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
        $newStatus = (string)($_POST["status"] ?? "");

        if (!$id || !in_array($newStatus, $allowedStatuses, true)) {
            throw new RuntimeException("Invalid enquiry update.");
        }

        $stmt = $pdo->prepare(
            "UPDATE enquiries SET status = :status WHERE id = :id"
        );
        $stmt->execute([
            ":status" => $newStatus,
            ":id" => $id
        ]);

        $success = "Enquiry status updated successfully.";
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$search = trim((string)($_GET["search"] ?? ""));
$status = trim((string)($_GET["status"] ?? ""));

$enquiries = [];
$total = 0;

try {
    $sql = "SELECT * FROM enquiries WHERE 1=1";
    $params = [];

    if ($search !== "") {
        $sql .= " AND (
            customer_name LIKE :name
            OR phone LIKE :phone
            OR email LIKE :email
            OR category LIKE :category
            OR message LIKE :message
        )";

        $term = "%" . $search . "%";
        $params = [
            ":name" => $term,
            ":phone" => $term,
            ":email" => $term,
            ":category" => $term,
            ":message" => $term
        ];
    }

    if (in_array($status, $allowedStatuses, true)) {
        $sql .= " AND status = :status";
        $params[":status"] = $status;
    }

    $sql .= " ORDER BY created_at DESC, id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $enquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = (int)$pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn();

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $error = "Unable to load enquiries. Please try again.";
}

$csrfToken = staff_auth_csrf_token();

function statusClass(string $status): string {
    return match ($status) {
        "new" => "warning",
        "contacted" => "info",
        "converted" => "success",
        "closed" => "danger",
        default => "info"
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enquiries Management | AquaSoft Admin</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #253047;
}

.container { max-width: 1300px; margin: auto; }

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 22px;
}

h1 { margin: 0 0 8px; }
.muted { color: #687386; }

.top-link {
    color: #087b55;
    text-decoration: none;
    font-weight: bold;
}

.summary, .panel {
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

.filters {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

input, select {
    padding: 11px 13px;
    border: 1px solid #d5dce5;
    border-radius: 7px;
    font-size: 14px;
}

input { min-width: 240px; }

button {
    padding: 9px 13px;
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
    min-width: 1100px;
}

th, td {
    padding: 14px 11px;
    text-align: left;
    border-bottom: 1px solid #e9edf2;
    vertical-align: top;
}

th {
    background: #f8fafc;
    white-space: nowrap;
}

.message {
    max-width: 280px;
    white-space: normal;
    overflow-wrap: anywhere;
}

.status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: capitalize;
}

.success { background: #dcfce7; color: #166534; }
.danger { background: #fee2e2; color: #991b1b; }
.warning { background: #fef3c7; color: #92400e; }
.info { background: #dbeafe; color: #1e40af; }

.status-form {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 125px;
}

.status-form select { min-width: 0; width: 100%; }

.empty {
    text-align: center;
    padding: 45px 15px;
    color: #64748b;
}

.notice {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.notice.success { background: #dcfce7; color: #166534; }
.notice.error { background: #fee2e2; color: #991b1b; }

@media(max-width: 600px) {
    body { padding: 14px; }
    .panel, .summary { padding: 12px; }
    .filters input, .filters select {
        width: 100%;
        min-width: 0;
    }
}
</style>
</head>

<body>
<div class="container">

    <div class="header">
        <div>
            <h1>Enquiries Management</h1>
            <div class="muted">View and manage customer enquiries</div>
        </div>

        <a class="top-link" href="../dashboard/admin.php">
            ← Back to Dashboard
        </a>
    </div>

    <div class="summary">
        <div class="muted">Total Enquiries</div>
        <strong><?= $total ?></strong>
    </div>

    <?php if ($success): ?>
        <div class="notice success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="panel">
        <form method="GET" class="filters">
            <input
                type="search"
                name="search"
                placeholder="Search name, phone, email, product..."
                value="<?= e($search) ?>"
            >

            <select name="status">
                <option value="">All Statuses</option>
                <?php foreach ($allowedStatuses as $item): ?>
                    <option value="<?= e($item) ?>" <?= $status === $item ? "selected" : "" ?>>
                        <?= e(ucfirst($item)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Search</button>
            <a class="reset-link" href="index.php">Reset</a>
        </form>

        <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Category / Product</th>
                    <th>Message</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Update Status</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!$enquiries): ?>
                <tr>
                    <td colspan="8" class="empty">
                        No enquiries found.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($enquiries as $enquiry): ?>
                    <?php $currentStatus = (string)$enquiry["status"]; ?>
                    <tr>
                        <td>#<?= (int)$enquiry["id"] ?></td>

                        <td><?= e($enquiry["customer_name"]) ?></td>

                        <td>
                            <?= e($enquiry["phone"]) ?><br>
                            <?= e($enquiry["email"]) ?>
                        </td>

                        <td><?= e($enquiry["category"]) ?></td>

                        <td class="message"><?= nl2br(e($enquiry["message"])) ?></td>

                        <td><?= e($enquiry["created_at"]) ?></td>

                        <td>
                            <span class="status <?= e(statusClass($currentStatus)) ?>">
                                <?= e($currentStatus) ?>
                            </span>
                        </td>

                        <td>
                            <form method="POST" class="status-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int)$enquiry["id"] ?>">

                                <select name="status">
                                    <?php foreach ($allowedStatuses as $item): ?>
                                        <option value="<?= e($item) ?>" <?= $currentStatus === $item ? "selected" : "" ?>>
                                            <?= e(ucfirst($item)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body>
</html>