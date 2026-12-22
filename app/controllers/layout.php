<?php
require_once __DIR__ . '/../bootstrap.php';
$operator = user();
$pageTitle = $pageTitle ?? 'Overview';
$page = basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php', '.php');
$navGroups = [
	'WORKSPACE' => [
		['dashboard','Overview','<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
		['devices','Device management','<rect x="4" y="5" width="16" height="14" rx="2"/><path d="M8 9h8M8 13h5M9 19v2m6-2v2"/>'],
	],
	'TELEMETRY' => [
		['control','Live control','<path d="M12 3v18M5 8h14M5 16h14"/><circle cx="12" cy="8" r="2"/><circle cx="8" cy="16" r="2"/>'],
		['monitoring','Device monitoring','<path d="M3 12h4l3-8 4 16 3-8h4"/>'],
		['logs','Activity logs','<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>'],
	],
	'SYSTEM' => [
		['api','API management','<path d="m8 8-4 4 4 4m8-8 4 4-4 4m-3-11-2 14"/>'],
		['settings','Settings','<path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z" transform="translate(-1 -1) scale(.96)"/>'],
	],
];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?= e(csrf()) ?>">
<title><?= e($pageTitle) ?> · ESP8266 IoT Control Center</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/css/app.css"><link rel="stylesheet" href="/assets/css/original-ui.css"><link rel="stylesheet" href="/assets/css/dashboard-organization.css"><link rel="stylesheet" href="/assets/css/dashboard-modern.css"><link rel="stylesheet" href="/assets/css/sidebar-telemetry.css">
</head><body><div class="app-shell" id="appShell"><aside class="sidebar" id="sidebar">
<div class="sidebar-masthead"><a class="brand" href="/dashboard.php" aria-label="NEXUS Control Center"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 19V5l14 14V5"/></svg></span><span class="brand-copy"><b>NEXUS</b><small>CONTROL SYSTEMS</small></span></a><button class="sidebar-collapse" id="sidebarCollapseToggle" type="button" aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg></button></div>
<nav class="main-navigation" aria-label="Main navigation">
<?php foreach ($navGroups as $groupLabel => $items): ?><section class="nav-group" aria-label="<?= e(ucfirst(strtolower($groupLabel))) ?>"><h2 class="nav-section-label"><?= e($groupLabel) ?></h2><?php foreach ($items as [$key,$label,$icon]): ?><a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="/<?= e($key) ?>.php" aria-label="<?= e($label) ?>" title="<?= e($label) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg></span><span class="nav-label"><?= e($label) ?></span><?php if($key==='devices'): ?><b class="nav-count" id="navDeviceCount">—</b><?php endif; ?></a><?php endforeach; ?></section><?php endforeach; ?>
</nav>
<div class="sidebar-bottom"><section class="gateway-widget" aria-label="Gateway telemetry"><div class="gateway-heading"><span class="gateway-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 8a10 10 0 0 1 14 0M8 11a6 6 0 0 1 8 0m-5 4h2m-1 0v4"/></svg></span><span class="gateway-title">GATEWAY STATUS</span><i class="gateway-indicator" id="gatewayIndicator" aria-hidden="true"></i></div><div class="gateway-state" id="gatewayState">CHECKING API UPLINK</div><div class="gateway-details"><span id="gatewayLatency">API · — ms</span><span id="gatewayFirmware">FW · —</span></div></section><div class="profile" id="profileMenu"><span class="profile-online-dot" aria-hidden="true"></span><span class="profile-info"><b><?= e($operator['name']) ?></b><small>ADMINISTRATOR</small></span><button class="profile-menu" id="profileMenuButton" type="button" aria-label="Account settings" title="Account settings" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.9.3l-.1.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.5-1.1 1.7 1.7 0 0 0-1.1.2l-.2.1-2.9-1.7.1-.2a1.7 1.7 0 0 0-.3-1.9l-.1-.1v-3.4l.2-.1a1.7 1.7 0 0 0 1.1-1.5 1.7 1.7 0 0 0-.2-1.1l-.1-.2 1.7-2.9.2.1a1.7 1.7 0 0 0 1.9-.3l.1-.1h3.4l.1.2a1.7 1.7 0 0 0 1.5 1.1 1.7 1.7 0 0 0 1.1-.2l.2-.1 2.9 1.7-.1.2a1.7 1.7 0 0 0 .3 1.9l.1.1V15Z"/></svg></button><div class="profile-popover"><a href="/settings.php">Account settings</a><a href="/logout.php">Sign out</a></div></div></div></aside>
<main class="main-area"><header class="topbar"><div class="topbar-left"><button class="menu-button icon-button" id="sidebarToggle" aria-label="Toggle sidebar">☰</button><div class="topbar-context"><span>Workspace　/</span><b><?= e($pageTitle) ?></b></div></div><div class="topbar-actions"><label class="search-box"><span>⌕</span><input id="globalSearch" placeholder="Search anything..." type="search"><kbd>⌘ K</kbd></label><span class="topbar-divider"></span><button class="icon-button notification-button" type="button" aria-label="Notifications" title="Notifications">♧<i></i></button><button class="icon-button" id="themeToggle" title="Toggle theme" aria-label="Toggle light or dark theme">◐</button><span class="topbar-divider"></span><span class="top-user"><i><?= e(strtoupper(substr($operator['name'],0,1))) ?></i><span><?= e($operator['name']) ?></span><b>⌄</b></span><a class="topbar-logout" href="/logout.php">Sign out</a></div></header><section class="page-content">
