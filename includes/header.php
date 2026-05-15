<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? APP_NAME) ?> &mdash; <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <script>
        const BASE_URL   = '<?= BASE_URL ?>';
        const CSRF_TOKEN = '<?= csrfToken() ?>';
    </script>
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    <?php if (!empty($extraScripts)): ?>
        <?php foreach ($extraScripts as $script): ?>
            <script src="<?= BASE_URL ?>/assets/js/<?= h($script) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>

<div class="app-wrapper">
    <!-- Mobile overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="<?= BASE_URL ?>/pages/dashboard.php" class="sidebar-logo">
                <span class="logo-icon">&#9654;</span>
                <span class="logo-text"><?= APP_NAME ?></span>
            </a>
            <button class="sidebar-close-btn" onclick="closeSidebar()" aria-label="Close menu">&#10005;</button>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-section-label">Main</span>
                <a href="<?= BASE_URL ?>/pages/dashboard.php"  class="nav-item <?= ($activePage ?? '') === 'dashboard'  ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Dashboard
                </a>
            </div>

            <div class="nav-section">
                <span class="nav-section-label">Study Materials</span>
                <a href="<?= BASE_URL ?>/pages/semesters.php" class="nav-item <?= ($activePage ?? '') === 'semesters' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    Semesters
                </a>
                <a href="<?= BASE_URL ?>/pages/subjects.php"  class="nav-item <?= ($activePage ?? '') === 'subjects'  ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    Subjects
                </a>
                <a href="<?= BASE_URL ?>/pages/topics.php"    class="nav-item <?= ($activePage ?? '') === 'topics'    ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                    Topics
                </a>
                <a href="<?= BASE_URL ?>/pages/flashcards.php" class="nav-item <?= ($activePage ?? '') === 'flashcards' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    Flashcards
                </a>
            </div>

            <div class="nav-section">
                <span class="nav-section-label">Study Tools</span>
                <a href="<?= BASE_URL ?>/pages/roulette.php"  class="nav-item <?= ($activePage ?? '') === 'roulette'  ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                    Roulette Study
                </a>
                <a href="<?= BASE_URL ?>/pages/history.php"   class="nav-item <?= ($activePage ?? '') === 'history'   ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4.5"/></svg>
                    Study History
                </a>
            </div>

            <?php if (isAdmin()): ?>
            <div class="nav-section">
                <span class="nav-section-label">Administration</span>
                <a href="<?= BASE_URL ?>/admin/index.php"    class="nav-item <?= ($activePage ?? '') === 'admin-dashboard' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Admin Dashboard
                </a>
                <a href="<?= BASE_URL ?>/admin/users.php"    class="nav-item <?= ($activePage ?? '') === 'admin-users'     ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Users
                </a>
                <a href="<?= BASE_URL ?>/admin/activity.php" class="nav-item <?= ($activePage ?? '') === 'admin-activity'  ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    Activity Log
                </a>
            </div>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar"><?= strtoupper(substr(h($_SESSION['username'] ?? 'U'), 0, 1)) ?></div>
                <div class="user-details">
                    <span class="user-name"><?= h($_SESSION['username'] ?? '') ?></span>
                    <span class="user-role"><?= ucfirst($_SESSION['user_role'] ?? '') ?></span>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" title="Log out">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        </div>
    </aside>

    <!-- Main content area -->
    <div class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" onclick="openSidebar()" aria-label="Open menu">
                    <svg viewBox="0 0 24 24"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <h1 class="page-title"><?= h($pageTitle ?? '') ?></h1>
            </div>
            <div class="topbar-right">
                <button class="theme-toggle" id="themeToggle" title="Toggle dark mode" onclick="toggleTheme()">
                    <span class="sun-icon">&#9728;</span>
                    <span class="moon-icon">&#9790;</span>
                </button>
            </div>
        </header>

        <main class="page-content">
