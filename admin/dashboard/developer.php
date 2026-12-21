<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["developer"]);

$user = staff_auth_current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Developer Dashboard | AquaSoft</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; background: #f1f5f9; color: #1e293b; }
header { background: #123b56; color: white; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
header a { color: white; text-decoration: none; margin-left: 15px; }
main { padding: 30px; }
.card { background: white; padding: 25px; border-radius: 12px; max-width: 700px; }
h2 { color: #087b65; }
p { color: #64748b; line-height: 1.6; }
@media(max-width:600px) { main { padding: 16px; } header { padding: 18px; } }
</style>
</head>
<body>
<header>
    <h2>AquaSoft Developer Panel</h2>
    <nav>
        <a href="../">View Website</a>
        <a href="../logout.php" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
    </nav>
</header>
<main>
    <section class="card">
        <h1>Welcome, <?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?></h1>
        <p>You are logged in as Developer.</p>
        <h2>Developer Dashboard</h2>
        <p>Development tasks and assigned technical work will be available here.</p>
    </section>
</main>
</body>
</html>
