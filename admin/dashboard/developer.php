<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["developer"]);

$user = staff_auth_current_user();
$modules = [
    "dashboard" => ["label" => "Dashboard", "description" => "Technical workspace overview.", "icon" => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1Z"/>'],
    "website" => ["label" => "Website Management", "description" => "Pages, content and public website maintenance.", "icon" => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>'],
    "media" => ["label" => "Media & File Management", "description" => "Website uploads and media inventory.", "icon" => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>'],
    "database" => ["label" => "Database & Backup", "description" => "Connection status and available backup history.", "icon" => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>'],
    "monitoring" => ["label" => "System Monitoring", "description" => "Server, PHP and system health information.", "icon" => '<path d="M3 12h4l2-7 4 14 2-7h6"/>'],
    "security" => ["label" => "Security & Maintenance", "description" => "Maintenance and security review tools.", "icon" => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>'],
    "activity" => ["label" => "Activity Logs", "description" => "Developer technical activity records.", "icon" => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>']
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
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?> | AquaSoft Developer</title>
<link rel="stylesheet" href="staff-dashboard.css">
</head>
<body>
<div class="staff-mobile-overlay" aria-hidden="true"></div>
<aside class="staff-mobile-drawer" aria-label="Mobile developer navigation" aria-hidden="true">
    <div class="staff-mobile-drawer-head"><span>AquaSoft Developer</span><button class="staff-mobile-drawer-close" type="button" aria-label="Close navigation">×</button></div>
    <div class="staff-mobile-profile"><span class="staff-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "D"), 0, 1)), ENT_QUOTES, "UTF-8") ?></span><span><span class="staff-footer-name"><?= htmlspecialchars((string)($user["name"] ?? "Developer"), ENT_QUOTES, "UTF-8") ?></span><span class="staff-footer-role">Developer</span></span></div>
    <nav class="staff-mobile-nav">
        <?php foreach ($modules as $key => $module): ?>
            <a class="staff-nav-link <?= $activeModule === $key ? "active" : "" ?>" href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $module["icon"] ?></svg><?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="staff-mobile-external"><a class="staff-nav-link" href="../../" target="_top">View Website</a><a class="staff-nav-link staff-logout" href="../logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">Logout</a></div>
</aside>
<div class="staff-workspace">
    <aside class="staff-sidebar">
        <a class="staff-brand" href="?module=dashboard">
            <span class="staff-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 16c2.2-2 4.4-2 6.6 0s4.4 2 6.6 0 3.8-2 5.8-.4"/><path d="M4 10.5c2-1.8 4-1.8 6 0s4 1.8 6 0 3.7-1.8 5.5-.3"/></svg></span>
            <span><span class="staff-brand-name">AquaSoft</span><span class="staff-brand-subtitle">DEVELOPER WORKSPACE</span></span>
        </a>
        <nav class="staff-nav"><p class="staff-nav-label">Technical</p><ul class="staff-nav-list">
            <?php foreach ($modules as $key => $module): ?>
                <li><a class="staff-nav-link <?= $activeModule === $key ? "active" : "" ?>" href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>" <?= $activeModule === $key ? 'aria-current="page"' : "" ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $module["icon"] ?></svg><span><?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?></span></a></li>
            <?php endforeach; ?>
        </ul></nav>
        <div class="staff-sidebar-footer"><span class="staff-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr((string)($user["name"] ?? "D"), 0, 1)), ENT_QUOTES, "UTF-8") ?></span><div class="staff-footer-copy"><div class="staff-footer-name"><?= htmlspecialchars((string)($user["name"] ?? "Developer"), ENT_QUOTES, "UTF-8") ?></div><div class="staff-footer-role">Developer</div></div></div>
        <div class="staff-sidebar-footer-actions"><a class="staff-nav-link" href="../../" target="_top">View Website</a><a class="staff-nav-link staff-logout" href="../logout.php" target="_top" onclick="return confirm('Are you sure you want to logout?');">Logout</a></div>
    </aside>
    <main class="staff-main">
        <header class="staff-topbar"><span class="staff-mobile-brand"><span class="staff-mobile-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 16c2.2-2 4.4-2 6.6 0s4.4 2 6.6 0 3.8-2 5.8-.4"/><path d="M4 10.5c2-1.8 4-1.8 6 0s4 1.8 6 0 3.7-1.8 5.5-.3"/></svg></span>AquaSoft</span><h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?></h1><button class="staff-menu-button" type="button" aria-label="Open navigation" aria-expanded="false">☰</button></header>
        <section class="staff-content"><div class="staff-content-inner">
            <?php if ($activeModule === "dashboard"): ?>
                <div class="staff-welcome"><div><h2>Welcome, <?= htmlspecialchars((string)($user["name"] ?? "Developer"), ENT_QUOTES, "UTF-8") ?></h2><p>Technical website management workspace.</p></div><span class="staff-status-chip">UI PREVIEW</span></div>
                <div class="staff-section-heading"><h2>Technical modules</h2></div>
                <div class="staff-module-grid">
                    <?php foreach ($modules as $key => $module): ?>
                        <?php if ($key !== "dashboard"): ?><a class="staff-module-card" href="?module=<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>"><span class="staff-module-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $module["icon"] ?></svg></span><div class="staff-module-title"><?= htmlspecialchars($module["label"], ENT_QUOTES, "UTF-8") ?></div><div class="staff-module-description"><?= htmlspecialchars($module["description"], ENT_QUOTES, "UTF-8") ?></div><span class="staff-module-state">Coming Soon</span></a><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="staff-placeholder"><h2><?= htmlspecialchars($modules[$activeModule]["label"], ENT_QUOTES, "UTF-8") ?></h2><p>This planned module is awaiting implementation and data/access approval.<br><strong>Access Pending</strong></p></div>
            <?php endif; ?>
        </div></section>
    </main>
</div>
<script>
(function(){var b=document.querySelector('.staff-menu-button'),d=document.querySelector('.staff-mobile-drawer'),o=document.querySelector('.staff-mobile-overlay'),c=document.querySelector('.staff-mobile-drawer-close');function s(v){d.classList.toggle('open',v);o.classList.toggle('open',v);d.setAttribute('aria-hidden',v?'false':'true');b.setAttribute('aria-expanded',v?'true':'false');document.body.style.overflow=v?'hidden':''}if(b)b.onclick=function(){s(true)};if(c)c.onclick=function(){s(false)};if(o)o.onclick=function(){s(false)};document.addEventListener('keydown',function(e){if(e.key==='Escape')s(false)});}());
</script>
</body>
</html>
