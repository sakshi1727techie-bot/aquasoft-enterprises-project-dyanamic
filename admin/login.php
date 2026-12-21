<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/staff-auth.php";

staff_auth_start_session();

if (staff_auth_current_user() !== null) {
    $role = staff_auth_current_user()["role"];

    $dashboards = [
        "admin" => "dashboard/admin.php",
        "developer" => "dashboard/developer.php",
        "executive" => "dashboard/executive.php",
        "affiliate" => "dashboard/affiliate.php"
    ];

    if (isset($dashboards[$role])) {
        header("Location: " . $dashboards[$role]);
        exit;
    }
}

$error = isset($_GET["error"]);
$csrf = staff_auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login | AquaSoft</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .login-box {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 36px;
            border-radius: 14px;
            box-shadow: 0 10px 35px rgba(0,0,0,.08);
        }
        h1 { margin: 0 0 8px; color: #123b56; }
        p { color: #64748b; margin-bottom: 28px; }
        label { display: block; margin: 16px 0 8px; font-weight: 600; }
        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
        }
        button {
            width: 100%;
            padding: 14px;
            margin-top: 24px;
            border: 0;
            border-radius: 7px;
            background: #087b65;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover { background: #066451; }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 7px;
            font-size: 14px;
        }
        .note {
            text-align: center;
            font-size: 13px;
            margin-top: 22px;
        }
    </style>
</head>
<body>
    <main class="login-box">
        <h1>AquaSoft</h1>
        <p>Staff Portal – Secure Login</p>

        <?php if ($error): ?>
            <div class="error">
                Invalid login details or inactive account.
            </div>
        <?php endif; ?>

        <form method="POST" action="login-process.php">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrf, ENT_QUOTES, "UTF-8") ?>">

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email"
                   autocomplete="username" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required>

            <button type="submit">Login to Admin Panel</button>
        </form>

        <div class="note">
            Authorized staff only.
        </div>
    </main>
</body>
</html>
