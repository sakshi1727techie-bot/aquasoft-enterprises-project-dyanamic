<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["executive"]);

$user = staff_auth_current_user();
$modules = [
    "dashboard" => ["label" => "Dashboard", "description" => "Business operations overview.", "icon" => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1Z"/>'],
    "orders" => ["label" => "Orders", "description" => "Customer orders and authorized status management.", "icon" => '<path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/><circle cx="10" cy="21" r="1"/><circle cx="18" cy="21" r="1"/>'],
    "enquiries" => ["label" => "Enquiries", "description" => "Customer enquiries and follow-up handling.", "icon" => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8Z"/>'],
    "customers" => ["label" => "Customers", "description" => "Customer records required for assigned operations.", "icon" => '<path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M19 8v6M16 11h6"/>'],
    "followups" => ["label" => "Follow-ups", "description" => "Track follow-up status and notes.", "icon" => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
    "activity" => ["label" => "Activity Logs", "description" => "Executive activity records.", "icon" => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>']
];
$requestedModule = isset($_GET["module"]) && is_string($_GET["module"]) ? $_GET["module"] : "dashboard";
$activeModule = array_key_exists($requestedModule, $modules) ? $requestedModule : "dashboard";
$pageTitle = $modules[$activeModule]["label"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?> | AquaSoft Executive</title>
<link rel="stylesheet" href="staff-dashboard.css">
</head>
<body>
<div class="staff-mobile-overlay" aria-hidden="true"></div>
<aside class="staff-mobile-drawer" aria-label="Mobile executive navigation" aria-hidden="true">
    <div class="staff-mobile-drawer-head"><span>AquaSoft Executive</span><button class="staff-mobile-drawer-close" type="button" aria-label="Close navigation">×</button></div>
    <div class="staff-mobile-profile"><span class="staff-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "E"), 0, 1)), ENT_QUOTES, "UTF-8") ?></span><span><span class="staff-footer-name"><?= htmlspecialchars((string)($user["name"] ?? "Executive"), ENT_QUOTES, "UTF-8") ?></span><span class="staff-footer-role">Executive</span></span></div>
    <nav class="staff-mobile-nav"><?php foreach ($modules as $key => $module): ?><a class="staff-nav-link <?= $activeModule === $key ? "active" : "" ?>" href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $module["icon"] ?></svg><?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?></a><?php endforeach; ?></nav>
    <div class="staff-mobile-external"><a class="staff-nav-link" href="../../" target="_top">View Website</a><a class="staff-nav-link staff-logout" href="../logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">Logout</a></div>
</aside>
<div class="staff-workspace">
    <aside class="staff-sidebar">
        <a class="staff-brand" href="?module=dashboard"><span class="staff-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 16c2.2-2 4.4-2 6.6 0s4.4 2 6.6 0 3.8-2 5.8-.4"/><path d="M4 10.5c2-1.8 4-1.8 6 0s4 1.8 6 0 3.7-1.8 5.5-.3"/></svg></span><span><span class="staff-brand-name">AquaSoft</span><span class="staff-brand-subtitle">EXECUTIVE WORKSPACE</span></span></a>
        <nav class="staff-nav"><p class="staff-nav-label">Business</p><ul class="staff-nav-list">
            <?php foreach ($modules as $key => $module): ?><li><a class="staff-nav-link <?= $activeModule === $key ? "active" : "" ?>" href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>" <?= $activeModule === $key ? 'aria-current="page"' : "" ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $module["icon"] ?></svg><span><?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?></span></a></li><?php endforeach; ?>
        </ul></nav>
        <div class="staff-sidebar-footer"><span class="staff-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "E"), 0, 1)), ENT_QUOTES, "UTF-8") ?></span><div class="staff-footer-copy"><div class="staff-footer-name"><?= htmlspecialchars((string)($user["name"] ?? "Executive"), ENT_QUOTES, "UTF-8") ?></div><div class="staff-footer-role">Executive</div></div></div>
        <div class="staff-sidebar-footer-actions"><a class="staff-nav-link" href="../../" target="_top">View Website</a><a class="staff-nav-link staff-logout" href="../logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">Logout</a></div>
    </aside>
    <main class="staff-main">
        <header class="staff-topbar"><span class="staff-mobile-brand"><span class="staff-mobile-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 16c2.2-2 4.4-2 6.6 0s4.4 2 6.6 0 3.8-2 5.8-.4"/><path d="M4 10.5c2-1.8 4-1.8 6 0s4 1.8 6 0 3.7-1.8 5.5-.3"/></svg></span>AquaSoft</span><h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?></h1><button class="staff-menu-button" type="button" aria-label="Open navigation" aria-expanded="false">☰</button></header>
        <section class="staff-content"><div class="staff-content-inner">
            <?php if ($activeModule === "dashboard"): ?>
                <div class="staff-welcome"><div><h2>Welcome, <?= htmlspecialchars((string)($user["name"] ?? "Executive"), ENT_QUOTES, "UTF-8") ?></h2><p>Business operations workspace.</p></div><span class="staff-status-chip">UI PREVIEW</span></div>
                <div class="staff-section-heading"><h2>Business modules</h2></div>
                <div class="staff-module-grid"><?php foreach ($modules as $key => $module): ?><?php if ($key !== "dashboard"): ?><a class="staff-module-card" href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>"><span class="staff-module-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $module["icon"] ?></svg></span><div class="staff-module-title"><?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?></div><div class="staff-module-description"><?= htmlspecialchars($module["description"], ENT_QUOTES, "UTF-8") ?></div><span class="staff-module-state">Coming Soon</span></a><?php endif; ?><?php endforeach; ?></div>
            <?php else: ?>
                <div class="staff-placeholder"><h2><?= htmlspecialchars($modules[$activeModule]["label"], ENT_QUOTES, "UTF-8") ?></h2><p>This planned module is awaiting implementation and permission approval.<br><strong>Access Pending</strong></p></div>
            <?php endif; ?>
        </div></section>
    </main>
</div>
<script>(function(){var b=document.querySelector('.staff-menu-button'),d=document.querySelector('.staff-mobile-drawer'),o=document.querySelector('.staff-mobile-overlay'),c=document.querySelector('.staff-mobile-drawer-close');function s(v){d.classList.toggle('open',v);o.classList.toggle('open',v);d.setAttribute('aria-hidden',v?'false':'true');b.setAttribute('aria-expanded',v?'true':'false');document.body.style.overflow=v?'hidden':''}if(b)b.onclick=function(){s(true)};if(c)c.onclick=function(){s(false)};if(o)o.onclick=function(){s(false)};document.addEventListener('keydown',function(e){if(e.key==='Escape')s(false)});}());</script>
</body>
</html>
