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
    main { padding: 0 12px; }
    .panel { padding: 18px; }
}
</style>
</head>
<body>

<header>
    <strong>AquaSoft Staff Management</strong>
    <nav>
        <a href="dashboard/admin.php">Dashboard</a>
        <a href="../">View Website</a>
        <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
    </nav>
</header>

<main>

<section class="panel">
    <h1>Staff Management</h1>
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

    <div class="table-wrap">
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
</section>

</main>
</body>
</html>