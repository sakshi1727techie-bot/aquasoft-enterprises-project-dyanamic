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
    body { width: 100%; max-width: 100%; overflow-x: hidden; padding: 12px; }
    .container { width: 100%; max-width: 100%; }
    .header { margin-bottom: 14px; }
    .header h1 { margin: 0; color: #1d2b3c; font-size: 22px; line-height: 1.2; letter-spacing: -.3px; }
    .header .muted { margin-top: 6px; font-size: 12px; line-height: 1.45; }

    .panel, .summary {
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
        content: "◎";
        display: grid;
        width: 25px;
        height: 25px;
        place-items: center;
        border-radius: 7px;
        background: #eaf7f5;
        color: #087b65;
    }
    .filters input, .filters select {
        width: 100%;
        min-width: 0;
        min-height: 43px;
        border: 1px solid #d7dee8;
        border-radius: 9px;
        background: #fff;
    }
    .filters input:focus, .filters select:focus { border-color: #087b65; outline: 0; box-shadow: 0 0 0 3px #087b651a; }
    .filters button { min-height: 40px; border-radius: 9px; background: #087b65; }
    .filters { gap: 8px; margin-bottom: 12px; }
    .filters input { flex: 1 1 100%; }
    .filters select { flex: 1 1 auto; }
    .desktop-enquiry-table { display: none; }
    .mobile-enquiry-list { display: grid; gap: 9px; }

    .mobile-enquiry-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto 18px;
        align-items: center;
        gap: 8px;
        width: 100%;
        min-height: 76px;
        padding: 11px 8px 11px 12px;
        border: 1px solid #e7ebf0;
        border-radius: 11px;
        background: #fff;
        color: #253047;
        box-shadow: 0 2px 8px #2530470a;
        cursor: pointer;
    }

    .mobile-enquiry-row:focus { outline: 2px solid #087b65; outline-offset: 2px; }
    .mobile-enquiry-main { min-width: 0; }
    .mobile-enquiry-name { overflow: hidden; color: #253047; font-size: 14px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
    .mobile-enquiry-id { margin-top: 3px; color: #7c8797; font-size: 10px; }
    .mobile-enquiry-category { margin-top: 5px; overflow: hidden; color: #687386; font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
    .mobile-enquiry-status { justify-self: end; }
    .mobile-enquiry-arrow { color: #96a0ae; font-size: 24px; line-height: 1; }

    .mobile-enquiry-detail {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 100;
        overflow-y: auto;
        background: #f4f6f9;
    }

    .mobile-enquiry-detail.open { display: block; }
    .mobile-detail-header {
        display: flex;
        min-height: 58px;
        align-items: center;
        gap: 10px;
        padding: 10px 14px;
        border-bottom: 1px solid #e3e8ef;
        background: #fff;
    }
    .mobile-detail-back {
        display: grid;
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        place-items: center;
        border: 1px solid #d7dee8;
        border-radius: 8px;
        background: #fff;
        color: #087b65;
        font-size: 20px;
        cursor: pointer;
    }
    .mobile-detail-header h2 { margin: 0; color: #253047; font-size: 17px; }
    .mobile-detail-content { padding: 14px 12px 28px; }
    .mobile-detail-card {
        border: 1px solid #e7ebf0;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 8px #2530470a;
    }
    .mobile-detail-card h3 { margin: 0; padding: 13px 14px 11px; border-bottom: 1px solid #edf0f4; font-size: 15px; }
    .mobile-detail-fields { padding: 4px 14px 14px; }
    .mobile-detail-field { padding: 10px 0; border-bottom: 1px solid #edf0f4; }
    .mobile-detail-field:last-child { border-bottom: 0; }
    .mobile-detail-label { display: block; margin-bottom: 4px; color: #7c8797; font-size: 10px; font-weight: 700; text-transform: uppercase; }
    .mobile-detail-value { color: #253047; font-size: 13px; line-height: 1.45; overflow-wrap: anywhere; }
    .mobile-detail-status-form { margin-top: 12px; padding: 14px; border: 1px solid #e7ebf0; border-radius: 12px; background: #fff; }
    .mobile-detail-status-form label { display: block; margin-bottom: 7px; color: #687386; font-size: 12px; font-weight: 700; }
    .mobile-detail-status-form select { width: calc(100% - 82px); min-width: 0; }
    .mobile-detail-status-form button { width: 74px; margin-left: 4px; }
}

@media(min-width: 601px) {
    .mobile-section-heading,
    .mobile-enquiry-list,
    .mobile-enquiry-detail { display: none !important; }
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
        <h2 class="mobile-section-heading">Enquiries</h2>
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

        <div class="desktop-enquiry-table" style="overflow-x:auto;">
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

        <div class="mobile-enquiry-list" aria-label="Enquiries">
            <?php if (!$enquiries): ?>
                <div class="empty">No enquiries found.</div>
            <?php else: ?>
                <?php foreach ($enquiries as $enquiry): ?>
                    <?php $currentStatus = (string)$enquiry["status"]; ?>
                    <div
                        class="mobile-enquiry-row"
                        role="button"
                        tabindex="0"
                        data-detail-target="mobile-enquiry-detail-<?= (int)$enquiry["id"] ?>"
                    >
                        <div class="mobile-enquiry-main">
                            <div class="mobile-enquiry-name"><?= e($enquiry["customer_name"]) ?></div>
                            <div class="mobile-enquiry-id">Enquiry #<?= (int)$enquiry["id"] ?></div>
                            <div class="mobile-enquiry-category"><?= e($enquiry["category"]) ?></div>
                        </div>
                        <span class="status mobile-enquiry-status <?= e(statusClass($currentStatus)) ?>"><?= e($currentStatus) ?></span>
                        <span class="mobile-enquiry-arrow" aria-hidden="true">›</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php foreach ($enquiries as $enquiry): ?>
    <?php $currentStatus = (string)$enquiry["status"]; ?>
    <section class="mobile-enquiry-detail" id="mobile-enquiry-detail-<?= (int)$enquiry["id"] ?>" aria-hidden="true">
        <div class="mobile-detail-header">
            <button class="mobile-detail-back" type="button" aria-label="Back to enquiries">←</button>
            <h2>Enquiry #<?= (int)$enquiry["id"] ?></h2>
        </div>
        <div class="mobile-detail-content">
            <div class="mobile-detail-card">
                <h3><?= e($enquiry["customer_name"]) ?></h3>
                <div class="mobile-detail-fields">
                    <div class="mobile-detail-field"><span class="mobile-detail-label">Enquiry ID</span><span class="mobile-detail-value">#<?= (int)$enquiry["id"] ?></span></div>
                    <div class="mobile-detail-field"><span class="mobile-detail-label">Phone</span><span class="mobile-detail-value"><?= e($enquiry["phone"]) ?: "—" ?></span></div>
                    <div class="mobile-detail-field"><span class="mobile-detail-label">Email</span><span class="mobile-detail-value"><?= e($enquiry["email"]) ?: "—" ?></span></div>
                    <div class="mobile-detail-field"><span class="mobile-detail-label">Product / Service</span><span class="mobile-detail-value"><?= e($enquiry["category"]) ?: "—" ?></span></div>
                    <div class="mobile-detail-field"><span class="mobile-detail-label">Message</span><span class="mobile-detail-value"><?= nl2br(e($enquiry["message"])) ?: "—" ?></span></div>
                    <div class="mobile-detail-field"><span class="mobile-detail-label">Date</span><span class="mobile-detail-value"><?= e($enquiry["created_at"]) ?: "—" ?></span></div>
                    <div class="mobile-detail-field"><span class="mobile-detail-label">Status</span><span class="mobile-detail-value"><?= e(ucfirst($currentStatus)) ?></span></div>
                </div>
            </div>
            <form method="POST" class="mobile-detail-status-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int)$enquiry["id"] ?>">
                <label for="mobile-status-<?= (int)$enquiry["id"] ?>">Update status</label>
                <select id="mobile-status-<?= (int)$enquiry["id"] ?>" name="status">
                    <?php foreach ($allowedStatuses as $item): ?>
                        <option value="<?= e($item) ?>" <?= $currentStatus === $item ? "selected" : "" ?>><?= e(ucfirst($item)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Update</button>
            </form>
        </div>
    </section>
<?php endforeach; ?>

<script>
(function () {
    if (!window.matchMedia || !window.matchMedia("(max-width: 600px)").matches) {
        return;
    }

    function openDetail(detailId) {
        var detail = document.getElementById(detailId);
        if (!detail) return;
        detail.classList.add("open");
        detail.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";
    }

    function closeDetail(detail) {
        detail.classList.remove("open");
        detail.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";
    }

    document.querySelectorAll(".mobile-enquiry-row").forEach(function (row) {
        function activate() { openDetail(row.dataset.detailTarget); }
        row.addEventListener("click", activate);
        row.addEventListener("keydown", function (event) {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                activate();
            }
        });
    });

    document.querySelectorAll(".mobile-detail-back").forEach(function (button) {
        button.addEventListener("click", function () { closeDetail(button.closest(".mobile-enquiry-detail")); });
    });

    document.addEventListener("keydown", function (event) {
        if (event.key !== "Escape") return;
        var openDetailView = document.querySelector(".mobile-enquiry-detail.open");
        if (openDetailView) closeDetail(openDetailView);
    });
}());
</script>
</body>
</html>