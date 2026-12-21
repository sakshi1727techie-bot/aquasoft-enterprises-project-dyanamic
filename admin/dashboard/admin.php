<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

$user = staff_auth_current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | AquaSoft</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

header {
    background: #123b56;
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

header a {
    color: white;
    text-decoration: none;
    margin-left: 15px;
}

main {
    padding: 30px;
}

.welcome {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 20px;
}

.card {
    display: block;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
    text-decoration: none;
    color: inherit;
}

.card h3 {
    color: #087b65;
    margin-top: 0;
}

.card p {
    color: #64748b;
    line-height: 1.5;
}

.card-link:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 18px rgba(0,0,0,.09);
}

@media(max-width:600px) {
    main {
        padding: 16px;
    }

    header {
        padding: 18px;
    }
}
</style>
</head>

<body>

<header>
    <h2>AquaSoft Admin Panel</h2>

    <nav>
        <a href="../../">View Website</a>
        <a href="../logout.php" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
    </nav>
</header>

<main>

    <section class="welcome">
        <h1>Welcome, <?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?></h1>
        <p>You are logged in as Administrator.</p>
    </section>

    <section class="cards">

        <a class="card card-link" href="../staff-management.php">
            <h3>Staff Management</h3>
            <p>Create and manage Developer, Executive and Affiliate accounts.</p>
        </a>

        <a class="card card-link" href="../products/">
            <h3>Products</h3>
            <p>Manage AquaSoft product information.</p>
        </a>

        <a class="card card-link" href="../orders/">
            <h3>Orders</h3>
            <p>View and manage customer orders.</p>
        </a>

        <a class="card card-link" href="../enquiries/">
            <h3>Enquiries</h3>
            <p>View and manage customer enquiries.</p>
        </a>

    </section>

</main>

</body>
</html>