<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

$user = staff_auth_current_user();
$modules = [
    "website_settings" => [
        "label" => "Website Settings",
        "description" => "Manage approved private website configuration.",
        "src" => "../cms/settings.php",
        "icon" => '<path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-4V21a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 3 14H2.8v-4H3a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.2 7l2.8-2.8.1.1A1.7 1.7 0 0 0 9 4.6 1.7 1.7 0 0 0 10 3h4a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2v4H21a1.7 1.7 0 0 0-1.6 1Z"/>'
    ],
    "products" => [
        "label" => "Products",
        "description" => "Maintain the product catalog, pricing and availability.",
        "src" => "../products/index.php",
        "icon" => '<path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>'
    ],
    "orders" => [
        "label" => "Orders",
        "description" => "Review customer orders and their fulfillment status.",
        "src" => "../orders/index.php",
        "icon" => '<path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/><circle cx="10" cy="21" r="1"/><circle cx="18" cy="21" r="1"/>'
    ],
    "enquiries" => [
        "label" => "Enquiries",
        "description" => "Respond to customer questions and update their status.",
        "src" => "../enquiries/index.php",
        "icon" => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>'
    ],
    "staff" => [
        "label" => "Staff Management",
        "description" => "Manage Developer, Executive and Affiliate accounts.",
        "src" => "../staff-management.php",
        "icon" => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>'
    ]
];

$requestedModule = $_GET["module"] ?? "dashboard";
$activeModule = is_string($requestedModule) && isset($modules[$requestedModule])
    ? $requestedModule
    : "dashboard";
$isDashboard = $activeModule === "dashboard";
$pageTitle = $isDashboard ? "Dashboard" : $modules[$activeModule]["label"];
$dashboardDataError = null;
$kpis = null;
$recentOrders = [];
$recentEnquiries = [];
$formatDashboardDate = static function ($value): string {
    $timestamp = strtotime((string)$value);
    return $timestamp === false ? "—" : date("d M Y", $timestamp);
};

if ($isDashboard) {
    require_once __DIR__ . "/../../config/db.php";

    try {
        $kpis = [
            "products" => (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
            "orders" => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
            "enquiries" => (int)$pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn(),
            "staff" => (int)$pdo->query(
                "SELECT COUNT(*) FROM admins WHERE role IN ('developer', 'executive', 'affiliate')"
            )->fetchColumn()
        ];

        $recentOrders = $pdo->query(
            "SELECT
                o.id,
                o.order_number,
                o.total_amount,
                o.order_status,
                o.created_at,
                c.name AS customer_name
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);

        $recentEnquiries = $pdo->query(
            "SELECT id, customer_name, category, status, created_at
             FROM enquiries
             ORDER BY created_at DESC, id DESC
             LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        error_log("Admin dashboard data error: " . $exception->getMessage());
        $dashboardDataError = "Dashboard data could not be loaded. Please try again later.";
        $kpis = null;
        $recentOrders = [];
        $recentEnquiries = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?> | AquaSoft Admin</title>
<style>
:root {
    color-scheme: light;
    font-family: Inter, "Segoe UI", Arial, sans-serif;
    color: #202b3c;
    background: #f5f7fb;
    font-synthesis: none;
    text-rendering: optimizeLegibility;
}

* { box-sizing: border-box; }

body {
    margin: 0;
    min-width: 320px;
    height: 100vh;
    overflow: hidden;
}

a { color: inherit; }

.workspace {
    display: grid;
    grid-template-columns: 248px minmax(0, 1fr);
    height: 100%;
}

.sidebar {
    display: flex;
    flex-direction: column;
    min-height: 0;
    background: #fff;
    border-right: 1px solid #e8ebf1;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    min-height: 82px;
    padding: 18px 22px;
    border-bottom: 1px solid #edf0f4;
    text-decoration: none;
}

.brand-mark {
    display: grid;
    width: 36px;
    height: 36px;
    place-items: center;
    border-radius: 11px;
    background: #e9f4f4;
    color: #087b78;
}

.brand-mark svg { width: 21px; height: 21px; }
.brand-name { font-size: 15px; font-weight: 750; letter-spacing: -.3px; }
.brand-subtitle { margin-top: 3px; color: #8a94a5; font-size: 10px; letter-spacing: 1px; }

.nav-section {
    flex: 1;
    overflow-y: auto;
    padding: 23px 14px 0;
}

.nav-label {
    margin: 0 0 9px 10px;
    color: #929bad;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.nav-list {
    display: grid;
    gap: 4px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 11px;
    min-height: 42px;
    padding: 0 11px;
    border-radius: 8px;
    color: #536074;
    font-size: 13px;
    font-weight: 550;
    text-decoration: none;
    transition: background-color .15s ease, color .15s ease;
}

.nav-link:hover { background: #f4f7f9; color: #087b78; }
.nav-link[aria-current="page"] { background: #eaf5f4; color: #087b78; font-weight: 700; }
.nav-link svg { width: 17px; height: 17px; flex: 0 0 17px; }
.nav-link path, .nav-link circle, .brand-mark path { vector-effect: non-scaling-stroke; }

.sidebar-footer {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: auto;
    padding: 16px 18px;
    border-top: 1px solid #edf0f4;
}

.avatar {
    display: grid;
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    place-items: center;
    border-radius: 50%;
    background: #e9eaff;
    color: #6253c7;
    font-size: 12px;
    font-weight: 700;
}

.user-name {
    overflow: hidden;
    color: #303b4e;
    font-size: 12px;
    font-weight: 650;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-role { margin-top: 3px; color: #929bad; font-size: 11px; }

.main-area {
    display: flex;
    min-width: 0;
    min-height: 0;
    flex-direction: column;
}

.topbar {
    display: flex;
    min-height: 62px;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 0 30px;
    background: #fff;
    border-bottom: 1px solid #e8ebf1;
}

.page-title { margin: 0; font-size: 15px; font-weight: 700; }
.topbar-actions { display: flex; align-items: center; gap: 19px; }
.topbar-actions a { color: #657187; font-size: 12px; text-decoration: none; }
.topbar-actions a:hover { color: #087b78; }
.topbar-actions .logout {
    display: inline-flex;
    min-height: 36px;
    align-items: center;
    justify-content: center;
    padding: 0 14px;
    border: 1px solid #c93636;
    border-radius: 8px;
    background: #c93636;
    color: #fff !important;
    font-size: 12px;
    font-weight: 700;
    transition: background-color .18s ease, border-color .18s ease, transform .18s ease;
}
.topbar-actions .logout:hover { background: #a92929; border-color: #a92929; color: #fff; }
.topbar-actions .logout:active { transform: translateY(1px); }

.content {
    min-height: 0;
    flex: 1;
    overflow: auto;
    padding: 25px clamp(18px, 3.5vw, 48px) 36px;
}

.dashboard-content { max-width: 1160px; margin: 0 auto; }

.welcome {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    min-height: 116px;
    margin-bottom: 17px;
    padding: 24px 28px;
    border-radius: 13px;
    background: linear-gradient(110deg, #123f58, #087b78);
    color: #fff;
    box-shadow: 0 8px 20px #0e4b5d20;
}

.welcome h2 { margin: 0 0 7px; font-size: clamp(20px, 2.4vw, 26px); letter-spacing: -.5px; }
.welcome p { margin: 0; color: #d3e8e9; font-size: 13px; }
.welcome-badge { padding: 9px 13px; border: 1px solid #ffffff45; border-radius: 8px; color: #fff; font-size: 12px; white-space: nowrap; }

.overview-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 18px;
}

.overview-card, .panel {
    border: 1px solid #eaedf2;
    border-radius: 11px;
    background: #fff;
    box-shadow: 0 2px 8px #25304708;
}

.overview-card { min-height: 118px; padding: 18px; }
.overview-card-label { color: #7d8798; font-size: 12px; }
.overview-card-value { margin: 11px 0 5px; color: #28354a; font-size: 22px; font-weight: 750; letter-spacing: -.5px; }
.overview-card-note { color: #929bad; font-size: 11px; }

.lower-grid { display: grid; grid-template-columns: 1.15fr .85fr; gap: 17px; }
.panel { padding: 20px; }
.panel h2 { margin: 0 0 17px; font-size: 15px; }

.module-list { display: grid; gap: 0; }
.module-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-top: 1px solid #eff1f4;
    text-decoration: none;
}

.module-row:first-child { padding-top: 0; border-top: 0; }
.module-icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 9px; background: #eef7f6; color: #087b78; }
.module-icon svg { width: 17px; height: 17px; }
.module-row-copy { min-width: 0; }
.module-row-title { color: #344156; font-size: 12px; font-weight: 650; }
.module-row-description { margin-top: 4px; color: #8993a3; font-size: 11px; line-height: 1.4; }
.module-row-arrow { margin-left: auto; color: #a0a9b7; font-size: 18px; }
.module-row:hover .module-row-title, .module-row:hover .module-row-arrow { color: #087b78; }

.activity-note {
    display: flex;
    gap: 12px;
    padding: 15px;
    border-radius: 9px;
    background: #f7f9fb;
    color: #667287;
    font-size: 12px;
    line-height: 1.6;
}

.activity-dot { width: 9px; height: 9px; flex: 0 0 9px; margin-top: 5px; border-radius: 50%; background: #1c9a89; }
.module-frame { display: block; width: 100%; min-height: 0; flex: 1; border: 0; background: #f4f6f9; }

@media (max-width: 1000px) {
    .workspace { grid-template-columns: 218px minmax(0, 1fr); }
    .topbar { padding: 0 22px; }
    .overview-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 700px) {
    body { height: auto; min-height: 100vh; overflow: auto; }
    .workspace { display: flex; min-height: 100vh; flex-direction: column; }
    .sidebar { flex: 0 0 auto; border-right: 0; border-bottom: 1px solid #e8ebf1; }
    .brand { min-height: 65px; padding: 12px 17px; }
    .nav-section { flex: 0 0 auto; overflow-x: auto; overflow-y: hidden; padding: 11px 12px; }
    .nav-label { margin-left: 7px; }
    .nav-list { display: flex; width: max-content; min-width: 100%; gap: 5px; }
    .nav-link { min-height: 38px; padding: 0 10px; white-space: nowrap; }
    .sidebar-footer { display: none; }
    .main-area { min-height: calc(100vh - 164px); flex: 1; }
    .topbar { min-height: 55px; padding: 0 17px; }
    .content { padding: 17px 14px 26px; }
    .welcome { align-items: flex-start; flex-direction: column; padding: 21px; }
    .welcome-badge { align-self: flex-start; }
    .lower-grid { grid-template-columns: 1fr; }
    .module-frame { min-height: 72vh; }
}

@media (max-width: 420px) {
    .overview-grid { gap: 9px; }
    .overview-card { min-height: 105px; padding: 13px; }
    .overview-card-value { font-size: 19px; }
    .topbar-actions { gap: 11px; }
    .topbar-actions a { font-size: 11px; }
}

.sidebar {
    background: #10283e;
    border-color: #20394f;
    color: #fff;
}

.brand { border-color: #20394f; }
.brand-mark { background: #183b52; color: #59d8cb; }
.brand-name { color: #f5f8fb; }
.brand-subtitle { color: #91a5b7; }
.nav-label { color: #8299ab; }
.nav-link { color: #c1ced9; }
.nav-link:hover { background: #19374e; color: #80e6dc; }
.nav-link[aria-current="page"] {
    background: #1a4057;
    color: #72e1d4;
    box-shadow: inset 3px 0 #46caba;
}
.sidebar-footer { border-color: #20394f; }
.avatar { background: #214c5e; color: #87e5d9; }
.user-name { color: #f0f5f8; }
.user-role { color: #98aaba; }
.sidebar-actions {
    display: flex;
    gap: 7px;
    margin-left: auto;
}
.sidebar-actions a {
    display: grid;
    width: 31px;
    height: 31px;
    place-items: center;
    border: 1px solid #365064;
    border-radius: 8px;
    color: #b7c8d4;
    text-decoration: none;
    transition: color .15s ease, background-color .15s ease, border-color .15s ease;
}
.sidebar-actions a:hover { background: #21465b; border-color: #3b6b78; color: #8be8dc; }
.sidebar-actions svg { width: 15px; height: 15px; }
.admin-sidebar-footer-actions {
    display: grid;
    gap: 3px;
    padding: 10px 14px 14px;
    border-top: 1px solid #20394f;
}
.admin-sidebar-footer-actions a {
    display: flex;
    min-height: 38px;
    align-items: center;
    border-radius: 8px;
    padding: 0 11px;
    color: #c1ced9;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
}
.admin-sidebar-footer-actions a:hover { background: #19374e; color: #80e6dc; }
.admin-sidebar-footer-actions .admin-sidebar-logout {
    min-height: 40px;
    justify-content: center;
    border: 1px solid #c93636;
    background: #c93636;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    transition: background-color .18s ease, border-color .18s ease, transform .18s ease;
}
.admin-sidebar-footer-actions .admin-sidebar-logout:hover {
    background: #a92929;
    border-color: #a92929;
    color: #fff;
}
.admin-sidebar-footer-actions .admin-sidebar-logout:active { transform: translateY(1px); }
.topbar { min-height: 70px; padding: 0 32px; }
.page-title { color: #1d2b3c; font-size: 17px; }
.topbar-actions { gap: 17px; }
.profile-chip { display: flex; align-items: center; gap: 9px; margin-right: 5px; }
.profile-chip .avatar { width: 34px; height: 34px; flex-basis: 34px; }
.profile-copy { line-height: 1.3; }
.profile-name, .profile-role { display: block; }
.profile-name { color: #344156; font-size: 12px; font-weight: 650; }
.profile-role { margin-top: 2px; color: #8c97a8; font-size: 10px; }
.content { background: #f3f6f8; padding-top: 28px; }
.dashboard-content { max-width: 1320px; }
.welcome {
    min-height: 106px;
    margin-bottom: 20px;
    padding: 22px 26px;
    border: 1px solid #dfe9eb;
    background: #fff;
    color: #1d2b3c;
    box-shadow: 0 4px 16px #172f4009;
}
.welcome h2 { font-size: 22px; }
.welcome p { color: #768497; }
.welcome-badge { border-color: #cdebe7; background: #effaf8; color: #087c76; }
.overview-grid { gap: 16px; margin-bottom: 21px; }
.overview-card {
    position: relative;
    min-height: 142px;
    padding: 18px 19px;
    border-color: #e7ebf0;
    border-radius: 12px;
    box-shadow: 0 3px 12px #20344808;
    color: inherit;
    cursor: pointer;
    text-decoration: none;
    transition: transform .16s ease, box-shadow .16s ease;
}
.overview-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px #20344812; }
.overview-card:active { transform: translateY(0) scale(.99); }
.kpi-topline { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.overview-card-label { color: #68778a; font-size: 12px; font-weight: 600; }
.kpi-icon {
    display: grid;
    width: 35px;
    height: 35px;
    place-items: center;
    border-radius: 10px;
    background: #eaf7f5;
    color: #0b8d82;
}
.kpi-icon svg { width: 18px; height: 18px; }
.kpi-icon.orders-icon { background: #edf2ff; color: #556dc4; }
.kpi-icon.enquiries-icon { background: #fff5e8; color: #bb7927; }
.kpi-icon.staff-icon { background: #f2edff; color: #7956bd; }
.overview-card-value { margin: 11px 0 3px; color: #1d2b3c; font-size: 27px; letter-spacing: -.7px; }
.overview-card-note { color: #8a96a5; font-size: 11px; }
.quick-access { margin-bottom: 21px; }
.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 11px;
}
.section-heading h2 { margin: 0; color: #253448; font-size: 15px; }
.quick-access-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.quick-link {
    display: flex;
    min-height: 62px;
    align-items: center;
    gap: 11px;
    padding: 12px 14px;
    border: 1px solid #e7ebf0;
    border-radius: 10px;
    background: #fff;
    color: #344156;
    text-decoration: none;
    box-shadow: 0 2px 8px #20344806;
    transition: border-color .15s ease, transform .15s ease, box-shadow .15s ease;
}
.quick-link:hover { transform: translateY(-2px); border-color: #b8e3dd; box-shadow: 0 7px 16px #2034480d; }
.quick-link .module-icon { width: 33px; height: 33px; flex-basis: 33px; }
.quick-link-label { font-size: 12px; font-weight: 650; }
.quick-link-arrow { margin-left: auto; color: #9aa5b2; font-size: 17px; }
.business-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.panel {
    min-width: 0;
    padding: 19px;
    border-color: #e7ebf0;
    border-radius: 12px;
    box-shadow: 0 3px 12px #20344808;
}
.panel h2 { margin: 0; color: #253448; font-size: 15px; }
.panel-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 15px; }
.panel-link { color: #087e79; font-size: 11px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.panel-link:hover { color: #075e5b; text-decoration: underline; }
.table-wrap { width: 100%; overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 11px; text-align: left; }
.data-table th { padding: 10px 8px; background: #f7f9fb; color: #788597; font-size: 10px; font-weight: 650; white-space: nowrap; }
.data-table td { padding: 12px 8px; border-bottom: 1px solid #edf0f3; color: #566478; vertical-align: middle; }
.data-table tbody tr:last-child td { border-bottom: 0; }
.data-table strong { color: #2b394c; font-weight: 650; }
.record-link { color: inherit; text-decoration: none; }
.record-link:hover strong { color: #087e79; }
.data-subtext { display: block; margin-top: 3px; color: #929dac; font-size: 10px; }
.amount-cell { color: #26364a !important; font-weight: 650; white-space: nowrap; }
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 650;
    white-space: nowrap;
}
.status-success { background: #e8f7ef; color: #24804f; }
.status-warning { background: #fff4dc; color: #996515; }
.status-danger { background: #ffebeb; color: #b34e4e; }
.status-info { background: #eaf1ff; color: #526db2; }
.empty-state, .load-error {
    padding: 25px 14px;
    border-radius: 9px;
    background: #f7f9fb;
    color: #788597;
    font-size: 12px;
    line-height: 1.6;
    text-align: center;
}
.load-error { margin-bottom: 16px; background: #fff2f0; color: #a44c41; }
.activity-note { background: #f7f9fb; }
.lower-grid { grid-template-columns: 1fr 1fr; }

@media (max-width: 1000px) {
    .topbar { min-height: 64px; padding: 0 22px; }
    .quick-access-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 700px) {
    .sidebar { border-bottom-color: #20394f; }
    .nav-link:hover { background: #19374e; }
    .sidebar-footer { display: flex; padding: 12px 16px; }
    .topbar { min-height: 60px; padding: 0 16px; }
    .topbar-actions { gap: 10px; }
    .profile-copy { display: none; }
    .profile-chip { margin-right: 0; }
    .content { padding: 18px 14px 26px; }
    .welcome { min-height: auto; }
    .business-grid { grid-template-columns: 1fr; }
}

@media (max-width: 480px) {
    .overview-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .overview-card { min-height: 128px; }
    .quick-access-grid { gap: 8px; }
    .quick-link { min-height: 58px; padding: 10px; }
    .quick-link-label { font-size: 11px; }
    .panel { padding: 14px; }
    .profile-chip { display: none; }
}

/* Mobile/tablet application shell: desktop layout above remains unchanged. */
.mobile-shell,
.mobile-nav-overlay,
.mobile-nav-drawer,
.mobile-dashboard-intro,
.mobile-profile-card { display: none; }

@media (max-width: 820px) {
    body { height: auto; min-height: 100vh; overflow: auto; background: #f2f5f7; }
    .workspace { display: block; height: auto; min-height: 100vh; }
    .workspace > .sidebar { display: none; }
    .workspace > .main-area { min-height: 100vh; }
    .topbar { display: none; }
    .main-area { display: block; }

    .mobile-shell { display: block; position: sticky; top: 0; z-index: 50; }
    .mobile-header {
        display: flex;
        min-height: 68px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 16px;
        background: #10283e;
        color: #fff;
        box-shadow: 0 3px 14px rgba(13, 38, 58, .18);
    }
    .mobile-brand { display: flex; align-items: center; gap: 10px; min-width: 0; text-decoration: none; color: #fff; }
    .mobile-brand-mark {
        display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center;
        border-radius: 11px; background: #173e55; color: #62d8cb;
    }
    .mobile-brand-mark svg { width: 23px; height: 23px; }
    .mobile-brand-name { display: block; font-size: 16px; font-weight: 750; line-height: 1.1; }
    .mobile-brand-subtitle { display: block; margin-top: 4px; color: #9fb3c2; font-size: 9px; font-weight: 700; letter-spacing: 1.2px; }
    .mobile-menu-button {
        display: grid; width: 42px; height: 42px; flex: 0 0 42px; place-items: center;
        border: 1px solid #345268; border-radius: 11px; background: transparent; color: #fff; cursor: pointer;
    }
    .mobile-menu-button svg { width: 22px; height: 22px; }

    .mobile-nav-overlay { display: block; position: fixed; inset: 0; z-index: 90; background: rgba(4, 18, 30, .48); opacity: 0; visibility: hidden; transition: opacity .22s ease, visibility .22s ease; }
    .mobile-nav-overlay.open { opacity: 1; visibility: visible; }
    .mobile-nav-drawer {
        display: flex; position: fixed; inset: 0 auto 0 0; z-index: 100; width: min(84vw, 320px);
        flex-direction: column; background: #10283e; color: #fff; box-shadow: 12px 0 32px rgba(4, 18, 30, .28);
        transform: translateX(-102%); transition: transform .25s ease;
    }
    .mobile-nav-drawer.open { transform: translateX(0); }
    .mobile-drawer-head { display: flex; min-height: 68px; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid #294459; }
    .mobile-drawer-title { font-size: 15px; font-weight: 750; }
    .mobile-drawer-close { display: grid; width: 38px; height: 38px; place-items: center; border: 0; border-radius: 9px; background: #19384e; color: #fff; cursor: pointer; }
    .mobile-drawer-close svg { width: 20px; height: 20px; }
    .mobile-drawer-profile {
        display: flex; align-items: center; gap: 11px; margin: 14px 14px 8px; padding: 12px;
        border: 1px solid #294459; border-radius: 12px; background: #16344b;
    }
    .mobile-drawer-avatar { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 50%; background: #225365; color: #87e5d9; font-weight: 750; }
    .mobile-drawer-name { font-size: 13px; font-weight: 700; }
    .mobile-drawer-role { margin-top: 3px; color: #9fb3c2; font-size: 10px; }
    .mobile-drawer-nav { overflow-y: auto; padding: 8px 12px; }
    .mobile-drawer-nav a {
        display: flex; min-height: 48px; align-items: center; gap: 12px; margin-bottom: 3px; padding: 0 12px;
        border-radius: 10px; color: #c5d2dc; font-size: 13px; font-weight: 650; text-decoration: none;
    }
    .mobile-drawer-nav a svg { width: 19px; height: 19px; flex: 0 0 19px; }
    .mobile-drawer-nav a.active { background: #1a4057; color: #72e1d4; box-shadow: inset 3px 0 #46caba; }
    .mobile-drawer-nav a:not(.active):hover { background: #19374e; }
    .mobile-drawer-external { margin-top: auto; padding: 10px 12px 18px; border-top: 1px solid #294459; }
    .mobile-drawer-external a { color: #d4dee5; }
    .mobile-drawer-external .mobile-logout {
        min-height: 40px;
        justify-content: center;
        border: 1px solid #c93636;
        border-radius: 8px;
        background: #c93636;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        transition: background-color .18s ease, border-color .18s ease, transform .18s ease;
    }
    .mobile-drawer-external .mobile-logout:hover {
        background: #a92929;
        border-color: #a92929;
        color: #fff;
    }
    .mobile-drawer-external .mobile-logout:active { transform: translateY(1px); }

    .content { overflow: visible; padding: 14px 16px 30px; background: #f2f5f7; }
    .dashboard-content { max-width: 760px; }
    .welcome, .welcome-badge { display: none; }
    .mobile-dashboard-intro { display: block; margin-bottom: 14px; padding: 18px 19px; border-radius: 13px; background: #123f58; color: #fff; box-shadow: 0 7px 18px rgba(18,63,88,.16); }
    .mobile-dashboard-intro h2 { margin: 0 0 6px; font-size: 19px; line-height: 1.25; }
    .mobile-dashboard-intro p { margin: 0; color: #d2e6e8; font-size: 12px; }
    .mobile-profile-card {
        display: flex; align-items: center; gap: 11px; margin-bottom: 14px; padding: 12px;
        border: 1px solid #e6eaef; border-radius: 12px; background: #fff; box-shadow: 0 2px 8px rgba(32,48,71,.05);
    }
    .mobile-profile-avatar { display: grid; width: 42px; height: 42px; flex: 0 0 42px; place-items: center; border-radius: 50%; background: #e7f6f4; color: #087b78; font-size: 16px; font-weight: 750; }
    .mobile-profile-name { color: #26364a; font-size: 13px; font-weight: 750; }
    .mobile-profile-role { margin-top: 3px; color: #8793a3; font-size: 11px; }

    .overview-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
    .overview-card { min-height: 118px; padding: 14px; border-radius: 12px; }
    .kpi-topline { align-items: flex-start; }
    .overview-card-label { max-width: calc(100% - 42px); font-size: 11px; line-height: 1.25; }
    .kpi-icon { width: 32px; height: 32px; flex: 0 0 32px; }
    .overview-card-value { margin-top: 10px; font-size: 24px; }
    .overview-card-note { font-size: 10px; line-height: 1.25; }

    .quick-access { margin-bottom: 16px; }
    .section-heading { margin-bottom: 8px; }
    .quick-access-grid { grid-template-columns: 1fr; gap: 8px; }
    .quick-link { min-height: 54px; padding: 9px 12px; border-radius: 11px; }
    .quick-link-label { font-size: 13px; }

    .business-grid { grid-template-columns: 1fr; gap: 14px; }
    .panel { padding: 14px; border-radius: 12px; }
    .table-wrap { overflow: visible; }
    .data-table { display: block; }
    .data-table thead { display: none; }
    .data-table tbody { display: grid; gap: 8px; }
    .data-table tr { display: block; padding: 10px; border: 1px solid #edf0f3; border-radius: 10px; background: #fff; }
    .data-table td { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 5px 0; border: 0; text-align: right; }
    .data-table td:first-child { text-align: left; }
    .data-table td::before { color: #929dac; content: attr(data-mobile-label); font-size: 10px; text-align: left; }
    .data-table td:first-child::before { display: none; }
    .panel-link { font-size: 10px; }
    .module-frame { min-height: calc(100vh - 68px); height: calc(100vh - 68px); }
}

@media (max-width: 480px) {
    .mobile-header { padding-left: 14px; padding-right: 14px; }
    .content { padding-left: 12px; padding-right: 12px; }
}
</style>
</head>
<body>
<div class="mobile-shell">
    <header class="mobile-header">
        <a class="mobile-brand" href="?module=dashboard" aria-label="AquaSoft Admin dashboard">
            <span class="mobile-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 16c2.2-2 4.4-2 6.6 0s4.4 2 6.6 0 3.8-2 5.8-.4"/>
                    <path d="M4 10.5c2-1.8 4-1.8 6 0s4 1.8 6 0 3.7-1.8 5.5-.3"/>
                </svg>
            </span>
            <span>
                <span class="mobile-brand-name">AquaSoft</span>
                <span class="mobile-brand-subtitle">ADMIN WORKSPACE</span>
            </span>
        </a>
        <button class="mobile-menu-button" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="mobileNavDrawer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </header>
</div>
<div class="mobile-nav-overlay" aria-hidden="true"></div>
<aside class="mobile-nav-drawer" id="mobileNavDrawer" aria-label="Mobile admin navigation" aria-hidden="true">
    <div class="mobile-drawer-head">
        <span class="mobile-drawer-title">AquaSoft Admin</span>
        <button class="mobile-drawer-close" type="button" aria-label="Close navigation">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <div class="mobile-drawer-profile">
        <span class="mobile-drawer-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "A"), 0, 1)), ENT_QUOTES, "UTF-8") ?></span>
        <span><span class="mobile-drawer-name"><?= htmlspecialchars((string)($user["name"] ?? "Administrator"), ENT_QUOTES, "UTF-8") ?></span><span class="mobile-drawer-role">Administrator</span></span>
    </div>
    <nav class="mobile-drawer-nav">
        <a href="?module=dashboard" class="<?= $isDashboard ? "active" : "" ?>" <?= $isDashboard ? 'aria-current="page"' : "" ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1V10Z"/></svg>
            Dashboard
        </a>
        <?php foreach ($modules as $key => $module): ?>
            <a href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>" class="<?= $activeModule === $key ? "active" : "" ?>" <?= $activeModule === $key ? 'aria-current="page"' : "" ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $module["icon"] ?></svg>
                <?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="mobile-drawer-nav mobile-drawer-external">
        <a href="../../" target="_top">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7"/><path d="M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/></svg>
            View Website
        </a>
        <a class="mobile-logout" href="../logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
            Logout
        </a>
    </div>
</aside>
<div class="workspace">
    <aside class="sidebar" aria-label="Admin navigation">
        <a class="brand" href="?module=dashboard" aria-label="AquaSoft Admin dashboard">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 16c2.2-2 4.4-2 6.6 0s4.4 2 6.6 0 3.8-2 5.8-.4"/>
                    <path d="M4 10.5c2-1.8 4-1.8 6 0s4 1.8 6 0 3.7-1.8 5.5-.3"/>
                    <path d="M7 5.5c1.7-1.3 3.3-1.3 5 0s3.3 1.3 5 0"/>
                </svg>
            </span>
            <span>
                <span class="brand-name">AquaSoft</span>
                <span class="brand-subtitle">ADMIN WORKSPACE</span>
            </span>
        </a>

        <nav class="nav-section" aria-label="Workspace modules">
            <p class="nav-label">Workspace</p>
            <ul class="nav-list">
                <li>
                    <a class="nav-link" href="?module=dashboard" <?= $isDashboard ? 'aria-current="page"' : "" ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1V10Z"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <?php foreach ($modules as $key => $module): ?>
                    <li>
                        <a class="nav-link" href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>" <?= $activeModule === $key ? 'aria-current="page"' : "" ?>>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <?= $module["icon"] ?>
                            </svg>
                            <span><?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="sidebar-footer">
            <span class="avatar" aria-hidden="true">
                <?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "A"), 0, 1)), ENT_QUOTES, "UTF-8") ?>
            </span>
            <div style="min-width:0">
                <div class="user-name"><?= htmlspecialchars((string)($user["name"] ?? "Administrator"), ENT_QUOTES, "UTF-8") ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
        <div class="admin-sidebar-footer-actions">
            <a href="../../" target="_top">View Website</a>
            <a class="admin-sidebar-logout" href="../logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
        </div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <h1 class="page-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?></h1>
            <div class="topbar-actions">
                <div class="profile-chip">
                    <span class="avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "A"), 0, 1)), ENT_QUOTES, "UTF-8") ?></span>
                    <span class="profile-copy">
                        <span class="profile-name"><?= htmlspecialchars((string)($user["name"] ?? "Administrator"), ENT_QUOTES, "UTF-8") ?></span>
                        <span class="profile-role">Administrator</span>
                    </span>
                </div>
                <a href="../../" target="_top">View website</a>
                <a class="logout" href="../logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
            </div>
        </header>

        <?php if ($isDashboard): ?>
            <section class="content" aria-label="Dashboard overview">
                <div class="dashboard-content">
                    <section class="mobile-dashboard-intro" aria-label="Welcome">
                        <h2>Manage Your AquaSoft Store</h2>
                        <p>Your business operations at a glance.</p>
                    </section>
                    <section class="mobile-profile-card" aria-label="Administrator profile">
                        <span class="mobile-profile-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "A"), 0, 1)), ENT_QUOTES, "UTF-8") ?></span>
                        <span>
                            <div class="mobile-profile-name"><?= htmlspecialchars((string)($user["name"] ?? "Administrator"), ENT_QUOTES, "UTF-8") ?></div>
                            <div class="mobile-profile-role">Administrator</div>
                        </span>
                    </section>
                    <div class="welcome">
                        <div>
                            <h2>Good to see you, <?= htmlspecialchars((string)($user["name"] ?? "Administrator"), ENT_QUOTES, "UTF-8") ?></h2>
                            <p>Here is a live overview of your AquaSoft store and customer activity.</p>
                        </div>
                        <span class="welcome-badge">Live workspace data</span>
                    </div>

                    <?php if ($dashboardDataError !== null): ?>
                        <div class="load-error" role="alert"><?= htmlspecialchars($dashboardDataError, ENT_QUOTES, "UTF-8") ?></div>
                    <?php endif; ?>

                    <section class="overview-grid" aria-label="Store metrics">
                        <a class="overview-card" href="?module=products" aria-label="Open Products Management">
                            <div class="kpi-topline">
                                <div class="overview-card-label">Total Products</div>
                                <span class="kpi-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>
                                    </svg>
                                </span>
                            </div>
                            <div class="overview-card-value"><?= $kpis === null ? "—" : number_format($kpis["products"]) ?></div>
                            <div class="overview-card-note">Products in your catalog</div>
                        </a>
                        <a class="overview-card" href="?module=orders" aria-label="Open Orders Management">
                            <div class="kpi-topline">
                                <div class="overview-card-label">Total Orders</div>
                                <span class="kpi-icon orders-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/><circle cx="10" cy="21" r="1"/><circle cx="18" cy="21" r="1"/>
                                    </svg>
                                </span>
                            </div>
                            <div class="overview-card-value"><?= $kpis === null ? "—" : number_format($kpis["orders"]) ?></div>
                            <div class="overview-card-note">Orders received</div>
                        </a>
                        <a class="overview-card" href="?module=enquiries" aria-label="Open Enquiries Management">
                            <div class="kpi-topline">
                                <div class="overview-card-label">Total Enquiries</div>
                                <span class="kpi-icon enquiries-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
                                    </svg>
                                </span>
                            </div>
                            <div class="overview-card-value"><?= $kpis === null ? "—" : number_format($kpis["enquiries"]) ?></div>
                            <div class="overview-card-note">Customer enquiries received</div>
                        </a>
                        <a class="overview-card" href="?module=staff" aria-label="Open Staff Management">
                            <div class="kpi-topline">
                                <div class="overview-card-label">Total Staff</div>
                                <span class="kpi-icon staff-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>
                                    </svg>
                                </span>
                            </div>
                            <div class="overview-card-value"><?= $kpis === null ? "—" : number_format($kpis["staff"]) ?></div>
                            <div class="overview-card-note">Developer, Executive and Affiliate accounts</div>
                        </a>
                    </section>

                    <div class="business-grid">
                        <section class="panel">
                            <div class="panel-heading">
                                <h2>Recent orders</h2>
                                <a class="panel-link" href="?module=orders">View all orders&nbsp; →</a>
                            </div>
                            <?php if ($dashboardDataError !== null): ?>
                                <div class="empty-state">Order data is temporarily unavailable.</div>
                            <?php elseif (!$recentOrders): ?>
                                <div class="empty-state">No orders have been placed yet.</div>
                            <?php else: ?>
                                <div class="table-wrap">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Order</th>
                                                <th>Customer</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($recentOrders as $order): ?>
                                            <?php
                                            $orderStatus = strtolower((string)$order["order_status"]);
                                            $orderStatusClass = in_array($orderStatus, ["delivered", "confirmed"], true)
                                                ? "success"
                                                : ($orderStatus === "cancelled" ? "danger" : ($orderStatus === "pending" ? "warning" : "info"));
                                            ?>
                                            <tr>
                                                <td>
                                                    <a class="record-link" href="../orders/view.php?id=<?= (int)$order["id"] ?>">
                                                        <strong><?= htmlspecialchars((string)$order["order_number"], ENT_QUOTES, "UTF-8") ?></strong>
                                                    </a>
                                                    <span class="data-subtext"><?= htmlspecialchars($formatDashboardDate($order["created_at"]), ENT_QUOTES, "UTF-8") ?></span>
                                                </td>
                                                <td data-mobile-label="Customer"><?= htmlspecialchars((string)$order["customer_name"], ENT_QUOTES, "UTF-8") ?></td>
                                                <td class="amount-cell" data-mobile-label="Total">₹<?= number_format((float)$order["total_amount"], 2) ?></td>
                                                <td data-mobile-label="Status"><span class="status-badge status-<?= $orderStatusClass ?>"><?= htmlspecialchars(ucfirst($orderStatus), ENT_QUOTES, "UTF-8") ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>

                        <section class="panel">
                            <div class="panel-heading">
                                <h2>Recent enquiries</h2>
                                <a class="panel-link" href="?module=enquiries">View all enquiries&nbsp; →</a>
                            </div>
                            <?php if ($dashboardDataError !== null): ?>
                                <div class="empty-state">Enquiry data is temporarily unavailable.</div>
                            <?php elseif (!$recentEnquiries): ?>
                                <div class="empty-state">No customer enquiries have been received yet.</div>
                            <?php else: ?>
                                <div class="table-wrap">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Customer</th>
                                                <th>Category</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($recentEnquiries as $enquiry): ?>
                                            <?php
                                            $enquiryStatus = strtolower((string)$enquiry["status"]);
                                            $enquiryStatusClass = match ($enquiryStatus) {
                                                "converted" => "success",
                                                "closed" => "danger",
                                                "new" => "warning",
                                                default => "info"
                                            };
                                            ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars((string)$enquiry["customer_name"], ENT_QUOTES, "UTF-8") ?></strong>
                                                    <span class="data-subtext">#<?= (int)$enquiry["id"] ?></span>
                                                </td>
                                                <td data-mobile-label="Category"><?= htmlspecialchars((string)$enquiry["category"], ENT_QUOTES, "UTF-8") ?></td>
                                                <td data-mobile-label="Date"><?= htmlspecialchars($formatDashboardDate($enquiry["created_at"]), ENT_QUOTES, "UTF-8") ?></td>
                                                <td data-mobile-label="Status"><span class="status-badge status-<?= $enquiryStatusClass ?>"><?= htmlspecialchars(ucfirst($enquiryStatus), ENT_QUOTES, "UTF-8") ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>
                </div>
            </section>
        <?php else: ?>
            <iframe
                class="module-frame"
                src="<?= htmlspecialchars($modules[$activeModule]["src"], ENT_QUOTES, "UTF-8") ?>"
                title="<?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?> management"
            ></iframe>
        <?php endif; ?>
    </main>
</div>
<script>
(function () {
    var button = document.querySelector('.mobile-menu-button');
    var drawer = document.querySelector('.mobile-nav-drawer');
    var overlay = document.querySelector('.mobile-nav-overlay');
    var closeButton = document.querySelector('.mobile-drawer-close');

    function setDrawer(open) {
        if (!drawer || !overlay || !button) return;
        drawer.classList.toggle('open', open);
        overlay.classList.toggle('open', open);
        drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        overlay.setAttribute('aria-hidden', open ? 'false' : 'true');
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
    }

    if (button) button.addEventListener('click', function () { setDrawer(true); });
    if (closeButton) closeButton.addEventListener('click', function () { setDrawer(false); });
    if (overlay) overlay.addEventListener('click', function () { setDrawer(false); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') setDrawer(false);
    });
    document.querySelectorAll('.mobile-drawer-nav a').forEach(function (link) {
        link.addEventListener('click', function () { setDrawer(false); });
    });
}());
</script>
</body>
</html>
