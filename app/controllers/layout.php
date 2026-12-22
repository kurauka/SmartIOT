<?php
require_once __DIR__ . '/../bootstrap.php';
$operator = user();
$pageTitle = $pageTitle ?? 'Overview';
$page = basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php', '.php');
$nav = [['dashboard','Overview','◫'],['devices','Device management','▣'],['control','Live control','◉'],['monitoring','Device monitoring','⌁'],['logs','Activity logs','≡'],['api','API management','⌘'],['settings','Settings','⚙']];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?= e(csrf()) ?>">
<title><?= e($pageTitle) ?> · ESP8266 IoT Control Center</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/css/app.css"><link rel="stylesheet" href="/assets/css/original-ui.css"><link rel="stylesheet" href="/assets/css/dashboard-organization.css"><link rel="stylesheet" href="/assets/css/dashboard-modern.css">
</head><body><div class="app-shell" id="appShell"><aside class="sidebar" id="sidebar">
<a class="brand" href="/dashboard.php"><span class="brand-mark"><i></i><i></i><i></i><i></i></span><span class="brand-copy">NEXUS<small>IoT CONTROL CENTER</small></span></a><p class="workspace-label">WORKSPACE</p>
<nav class="main-navigation" aria-label="Main navigation"><div class="nav-group">
<?php foreach ($nav as [$key,$label,$icon]): ?><a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="/<?= e($key) ?>.php" <?= $page === $key ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><?= e($icon) ?></span><span class="nav-label"><?= e($label) ?></span><?php if($key==='devices'): ?><b class="nav-count" id="navDeviceCount">1</b><?php endif; ?></a><?php endforeach; ?>
</div></nav><div class="sidebar-bottom"><div class="help-card"><span class="help-card-icon">✦</span><b>Need a hand?</b><p>Check setup and connectivity guidance.</p><a href="/README.md">View documentation <span>↗</span></a></div><div class="profile" id="profileMenu"><i class="profile-avatar"><?= e(strtoupper(substr($operator['name'],0,1))) ?></i><span class="profile-info"><b><?= e($operator['name']) ?></b><small>Administrator</small></span><button class="profile-menu" id="profileMenuButton" type="button" aria-label="Profile options">···</button><div class="profile-popover"><a href="/settings.php">Account settings</a><a href="/logout.php">Sign out</a></div></div></div></aside>
<main class="main-area"><header class="topbar"><div class="topbar-left"><button class="menu-button icon-button" id="sidebarToggle" aria-label="Toggle sidebar">☰</button><div class="topbar-context"><span>Workspace　/</span><b><?= e($pageTitle) ?></b></div></div><div class="topbar-actions"><label class="search-box"><span>⌕</span><input id="globalSearch" placeholder="Search anything..." type="search"><kbd>⌘ K</kbd></label><span class="topbar-divider"></span><button class="icon-button notification-button" type="button" aria-label="Notifications" title="Notifications">♧<i></i></button><button class="icon-button" id="themeToggle" title="Toggle theme" aria-label="Toggle light or dark theme">◐</button><span class="topbar-divider"></span><span class="top-user"><i><?= e(strtoupper(substr($operator['name'],0,1))) ?></i><span><?= e($operator['name']) ?></span><b>⌄</b></span><a class="topbar-logout" href="/logout.php">Sign out</a></div></header><section class="page-content">
