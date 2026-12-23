<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/staff-auth.php";
require_once __DIR__ . "/../config/db.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) || !staff_auth_verify_csrf($token)) {
        $error = "Invalid session. Please refresh the page.";
    } else {
        $action = $_POST["action"] ?? "";

        try {
            if ($action === "create") {
                $name = trim((string)($_POST["name"] ?? ""));
                $email = strtolower(trim((string)($_POST["email"] ?? "")));
                $role = (string)($_POST["role"] ?? "");
                $password = (string)($_POST["password"] ?? "");

                $allowedRoles = ["developer", "executive", "affiliate"];

                if (
                    $name === ""
                    || strlen($name) > 100
                    || !filter_var($email, FILTER_VALIDATE_EMAIL)
                    || strlen($email) > 150
                    || !in_array($role, $allowedRoles, true)
                    || strlen($password) < 12
                ) {
                    throw new RuntimeException("Please enter valid details. Password must be at least 12 characters.");
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO admins (name, email, password_hash, role, status)
                     VALUES (:name, :email, :password_hash, :role, 'active')"
                );

                $stmt->execute([
                    "name" => $name,
                    "email" => $email,
                    "password_hash" => $hash,
                    "role" => $role
                ]);

                header("Location: staff-management.php?created=1");
                exit;
            }

            if ($action === "toggle") {
                $staffId = filter_var(
                    $_POST["staff_id"] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$staffId || $staffId < 1) {
                    throw new RuntimeException("Invalid staff account.");
                }

                $stmt = $pdo->prepare(
                    "UPDATE admins
                     SET status = CASE
                         WHEN status = 'active' THEN 'inactive'
                         ELSE 'active'
                     END
                     WHERE id = :id
                     AND role IN ('developer', 'executive', 'affiliate')"
                );

                $stmt->execute(["id" => $staffId]);

                header("Location: staff-management.php?updated=1");
                exit;
            }

        } catch (PDOException $exception) {
            if ($exception->getCode() === "23000") {
                $error = "This email address is already registered.";
            } else {
                error_log("Staff management error: " . $exception->getMessage());
                $error = "Something went wrong. Please try again.";
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log("Staff management error: " . $exception->getMessage());
            $error = "Something went wrong. Please try again.";
        }
    }
}

if (isset($_GET["created"])) {
    $message = "Staff account created successfully.";
} elseif (isset($_GET["updated"])) {
    $message = "Staff account status updated.";
}

$staff = $pdo->query(
    "SELECT id, name, email, role, status, created_at
     FROM admins
     ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$csrf = staff_auth_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Management | AquaSoft</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}
header {
    background: #123b56;
    color: white;
    padding: 18px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}
header a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
}
.page-heading h1 { margin: 0; }
main {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 20px;
}
.panel {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}
.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}
label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}
input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}
button {
    padding: 11px 18px;
    border: none;
    border-radius: 6px;
    background: #087b65;
    color: white;
    cursor: pointer;
    font-weight: bold;
}
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}
th, td {
    padding: 13px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}
th { background: #f8fafc; }
.table-wrap { overflow-x: auto; }
.active { color: #087b65; font-weight: bold; }
.inactive { color: #dc2626; font-weight: bold; }
.message {
    padding: 12px;
    background: #dcfce7;
    color: #166534;
    border-radius: 6px;
    margin-bottom: 18px;
}
.error {
    padding: 12px;
    background: #fee2e2;
    color: #991b1b;
    border-radius: 6px;
    margin-bottom: 18px;
}
@media(max-width:600px) {
    body { width: 100%; max-width: 100%; overflow-x: hidden; }
    header { display: none; }
    main { width: 100%; max-width: 100%; margin: 14px auto 24px; padding: 0 12px; }
    .panel {
        padding: 16px;
        border: 1px solid #e7ebf0;
        border-radius: 14px;
        box-shadow: 0 3px 12px #2034480d;
    }
    main > .panel:first-of-type { margin-bottom: 14px; }
    .page-heading { gap: 0; }
    .page-heading h1 {
        margin: 0;
        color: #1d2b3c;
        font-size: 22px;
        line-height: 1.2;
        letter-spacing: -.3px;
    }
    .page-heading + p {
        margin: 6px 0 18px;
        color: #7c8797;
        font-size: 12px;
        line-height: 1.45;
    }
    main > .panel h2 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 15px;
        color: #253047;
        font-size: 16px;
        line-height: 1.25;
    }
    main > .panel h2::before {
        content: "";
        width: 3px;
        height: 18px;
        border-radius: 3px;
        background: #087b65;
    }
    main > .panel form:not(.mobile-staff-actions form) { margin-top: 0; }
    .form-grid { grid-template-columns: 1fr; gap: 13px; }
    .form-grid > div { min-width: 0; }
    label {
        margin-bottom: 6px;
        color: #3b4658;
        font-size: 12px;
    }
    input, select {
        min-height: 43px;
        padding: 10px 12px;
        border: 1px solid #d7dee8;
        border-radius: 9px;
        background: #fff;
        color: #253047;
        font-size: 14px;
        transition: border-color .18s ease, box-shadow .18s ease;
    }
    input:focus, select:focus {
        border-color: #087b65;
        outline: 0;
        box-shadow: 0 0 0 3px #087b651a;
    }
    main > .panel form p {
        margin: 16px 0 0;
    }
    main > .panel form p button {
        width: 100%;
        min-height: 44px;
        border-radius: 9px;
        background: #087b65;
        box-shadow: 0 3px 8px #087b6526;
        transition: background-color .18s ease, transform .18s ease, box-shadow .18s ease;
    }
    main > .panel form p button:hover { background: #06634f; }
    main > .panel form p button:active { transform: translateY(1px); box-shadow: 0 1px 4px #087b6526; }
    .staff-management-panel { display: none; }
    .mobile-staff-section { display: block !important; }
    .desktop-staff-table { display: none; }
    .mobile-staff-list { display: grid; gap: 9px; }
    .mobile-staff-row {
        display: grid;
        grid-template-columns: 46px minmax(0, 1fr) auto 18px;
        align-items: center;
        gap: 9px;
        width: 100%;
        min-height: 68px;
        padding: 9px 8px 9px 10px;
        border: 1px solid #e7ebf0;
        border-radius: 11px;
        background: #fff;
        box-shadow: 0 2px 8px #2530470a;
        cursor: pointer;
    }
    .mobile-staff-row:focus { outline: 2px solid #087b65; outline-offset: 2px; }
    .mobile-staff-avatar {
        display: grid;
        width: 42px;
        height: 42px;
        place-items: center;
        border-radius: 50%;
        background: #e6f4f1;
        color: #087b65;
        font-size: 14px;
        font-weight: 700;
    }
    .mobile-staff-main { min-width: 0; }
    .mobile-staff-name { overflow: hidden; color: #253047; font-size: 14px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
    .mobile-staff-role { margin-top: 4px; color: #687386; font-size: 11px; }
    .mobile-staff-status {
        justify-self: end;
        padding: 5px 7px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 700;
    }
    .mobile-staff-status.active { background: #dcfce7; color: #166534; }
    .mobile-staff-status.inactive { background: #fee2e2; color: #991b1b; }
    .mobile-staff-arrow { color: #96a0ae; font-size: 24px; line-height: 1; text-align: right; }
    .mobile-empty { padding: 25px 10px; color: #64748b; text-align: center; }

    .mobile-staff-detail {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 100;
        overflow-y: auto;
        background: #f1f5f9;
    }
    .mobile-staff-detail.open { display: block; }
    .mobile-staff-detail-header {
        display: flex;
        min-height: 58px;
        align-items: center;
        gap: 10px;
        padding: 10px 14px;
        border-bottom: 1px solid #e3e8ef;
        background: #fff;
    }
    .mobile-staff-detail-back {
        display: grid;
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        place-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #087b65;
        font-size: 20px;
        cursor: pointer;
    }
    .mobile-staff-detail-header h2 { margin: 0; font-size: 17px; }
    .mobile-staff-detail-content { padding: 14px 12px 28px; }
    .mobile-staff-detail-card {
        border: 1px solid #e7ebf0;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 8px #2530470a;
    }
    .mobile-staff-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px;
        border-bottom: 1px solid #edf0f4;
    }
    .mobile-staff-profile .mobile-staff-avatar { width: 52px; height: 52px; font-size: 17px; }
    .mobile-staff-profile-name { font-size: 15px; font-weight: 700; }
    .mobile-staff-profile-role { margin-top: 4px; color: #687386; font-size: 11px; }
    .mobile-staff-fields { padding: 4px 14px 14px; }
    .mobile-staff-field { padding: 10px 0; border-bottom: 1px solid #edf0f4; }
    .mobile-staff-field:last-child { border-bottom: 0; }
    .mobile-staff-label { display: block; margin-bottom: 4px; color: #7c8797; font-size: 10px; font-weight: 700; text-transform: uppercase; }
    .mobile-staff-value { color: #253047; font-size: 13px; overflow-wrap: anywhere; }
    .mobile-staff-actions { margin-top: 12px; }
    .mobile-staff-actions form { margin: 0; }
    .mobile-staff-actions button { width: 100%; }
}

.mobile-staff-section { display: none; }

@media(min-width:601px) {
    .mobile-staff-section,
    .mobile-staff-detail { display: none !important; }
}
</style>
</head>
<body>

<header>
    <strong>AquaSoft Staff Management</strong>
    <nav>
        <a href="../" target="_top">View Website</a>
        <a href="logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
    </nav>
</header>

<main>

<section class="panel">
    <div class="page-heading">
        <h1>Staff Management</h1>
    </div>
    <p>Create and manage Developer, Executive and Affiliate accounts.</p>

    <?php if ($message): ?>
        <div class="message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <h2>Create Staff Account</h2>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="create">

        <div class="form-grid">
            <div>
                <label for="name">Full Name</label>
                <input id="name" name="name" maxlength="100" required>
            </div>

            <div>
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" maxlength="150" required>
            </div>

            <div>
                <label for="role">Staff Role</label>
                <select id="role" name="role" required>
                    <option value="">Select Role</option>
                    <option value="developer">Developer</option>
                    <option value="executive">Executive</option>
                    <option value="affiliate">Affiliate</option>
                </select>
            </div>

            <div>
                <label for="password">Temporary Password</label>
                <input type="password" id="password" name="password"
                       minlength="12" autocomplete="new-password" required>
            </div>
        </div>

        <p><button type="submit">Create Staff Account</button></p>
    </form>
</section>

<section class="panel">
    <h2>All Staff Accounts</h2>

    <div class="table-wrap desktop-staff-table">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($staff as $member): ?>
                <tr>
                    <td><?= e($member["id"]) ?></td>
                    <td><?= e($member["name"]) ?></td>
                    <td><?= e($member["email"]) ?></td>
                    <td><?= e(ucfirst($member["role"])) ?></td>
                    <td class="<?= $member["status"] === "active" ? "active" : "inactive" ?>">
                        <?= e(ucfirst($member["status"])) ?>
                    </td>
                    <td>
                        <?php if ($member["role"] !== "admin"): ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="staff_id" value="<?= e($member["id"]) ?>">
                                <button type="submit">
                                    <?= $member["status"] === "active" ? "Deactivate" : "Activate" ?>
                                </button>
                            </form>
                        <?php else: ?>
                            Admin Account
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$staff): ?>
                <tr>
                    <td colspan="6">No staff accounts found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mobile-staff-section">
        <div class="mobile-staff-list" aria-label="Staff accounts">
            <?php foreach ($staff as $member): ?>
                <?php
                $initial = strtoupper(substr(trim((string)$member["name"]), 0, 1));
                $detailId = "mobile-staff-detail-" . (int)$member["id"];
                ?>
                <div class="mobile-staff-row" role="button" tabindex="0" data-detail-target="<?= e($detailId) ?>">
                    <span class="mobile-staff-avatar" aria-hidden="true"><?= e($initial ?: "S") ?></span>
                    <div class="mobile-staff-main">
                        <div class="mobile-staff-name"><?= e($member["name"]) ?></div>
                        <div class="mobile-staff-role"><?= e(ucfirst((string)$member["role"])) ?></div>
                    </div>
                    <span class="mobile-staff-status <?= $member["status"] === "active" ? "active" : "inactive" ?>"><?= e(ucfirst((string)$member["status"])) ?></span>
                    <span class="mobile-staff-arrow" aria-hidden="true">›</span>
                </div>
            <?php endforeach; ?>
            <?php if (!$staff): ?>
                <div class="mobile-empty">No staff accounts found.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php foreach ($staff as $member): ?>
    <?php $initial = strtoupper(substr(trim((string)$member["name"]), 0, 1)); ?>
    <section class="mobile-staff-detail" id="mobile-staff-detail-<?= (int)$member["id"] ?>" aria-hidden="true">
        <div class="mobile-staff-detail-header">
            <button class="mobile-staff-detail-back" type="button" aria-label="Back to staff list">←</button>
            <h2>Staff Details</h2>
        </div>
        <div class="mobile-staff-detail-content">
            <div class="mobile-staff-detail-card">
                <div class="mobile-staff-profile">
                    <span class="mobile-staff-avatar" aria-hidden="true"><?= e($initial ?: "S") ?></span>
                    <div>
                        <div class="mobile-staff-profile-name"><?= e($member["name"]) ?></div>
                        <div class="mobile-staff-profile-role"><?= e(ucfirst((string)$member["role"])) ?> · <?= e(ucfirst((string)$member["status"])) ?></div>
                    </div>
                </div>
                <div class="mobile-staff-fields">
                    <div class="mobile-staff-field"><span class="mobile-staff-label">Staff ID</span><span class="mobile-staff-value">#<?= (int)$member["id"] ?></span></div>
                    <div class="mobile-staff-field"><span class="mobile-staff-label">Name</span><span class="mobile-staff-value"><?= e($member["name"]) ?></span></div>
                    <div class="mobile-staff-field"><span class="mobile-staff-label">Email</span><span class="mobile-staff-value"><?= e($member["email"]) ?></span></div>
                    <div class="mobile-staff-field"><span class="mobile-staff-label">Role</span><span class="mobile-staff-value"><?= e(ucfirst((string)$member["role"])) ?></span></div>
                    <div class="mobile-staff-field"><span class="mobile-staff-label">Status</span><span class="mobile-staff-value"><?= e(ucfirst((string)$member["status"])) ?></span></div>
                    <div class="mobile-staff-field"><span class="mobile-staff-label">Created</span><span class="mobile-staff-value"><?= e($member["created_at"]) ?: "—" ?></span></div>
                </div>
            </div>
            <?php if ($member["role"] !== "admin"): ?>
                <div class="mobile-staff-actions">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="staff_id" value="<?= e($member["id"]) ?>">
                        <button type="submit"><?= $member["status"] === "active" ? "Deactivate" : "Activate" ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>

<script>
(function () {
    if (!window.matchMedia || !window.matchMedia("(max-width: 600px)").matches) return;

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

    document.querySelectorAll(".mobile-staff-row").forEach(function (row) {
        function activate() { openDetail(row.dataset.detailTarget); }
        row.addEventListener("click", activate);
        row.addEventListener("keydown", function (event) {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                activate();
            }
        });
    });

    document.querySelectorAll(".mobile-staff-detail-back").forEach(function (button) {
        button.addEventListener("click", function () { closeDetail(button.closest(".mobile-staff-detail")); });
    });

    document.addEventListener("keydown", function (event) {
        if (event.key !== "Escape") return;
        var detail = document.querySelector(".mobile-staff-detail.open");
        if (detail) closeDetail(detail);
    });
}());
</script>
</main>
</body>
</html>