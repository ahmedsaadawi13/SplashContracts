<?php
// FILE: /app/views/layouts/main.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? $this->e($title) . ' - ' : ''; ?>SplashContracts</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container-fluid">
            <div class="navbar-content">
                <a href="/dashboard" class="navbar-brand">SplashContracts</a>
                <ul class="navbar-menu">
                    <?php if (isset($currentUser)): ?>
                        <li><a href="/dashboard">Dashboard</a></li>
                        <li><a href="/contracts">Contracts</a></li>
                        <li><a href="/parties">Parties</a></li>
                        <?php if (in_array($currentUser['role'], array('tenant_admin', 'platform_admin'))): ?>
                            <li><a href="/users">Users</a></li>
                        <?php endif; ?>
                        <li>
                            <span style="color: var(--gray-600);">
                                <?php echo $this->e($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?>
                                (<?php echo $this->e($currentUser['role']); ?>)
                            </span>
                        </li>
                        <li><a href="/logout">Logout</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="app-layout">
        <?php if (isset($currentUser)): ?>
        <!-- Sidebar -->
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="/dashboard">📊 Dashboard</a></li>
                <li><a href="/contracts">📄 Contracts</a></li>
                <li><a href="/parties">👥 Parties</a></li>
                <li><a href="/templates">📋 Templates</a></li>
                <?php if (in_array($currentUser['role'], array('tenant_admin', 'legal_manager'))): ?>
                    <li><a href="/reports">📈 Reports</a></li>
                <?php endif; ?>
                <?php if ($currentUser['role'] === 'tenant_admin'): ?>
                    <li><a href="/users">👤 Users</a></li>
                    <li><a href="/settings">⚙️ Settings</a></li>
                <?php endif; ?>
                <?php if ($currentUser['role'] === 'platform_admin'): ?>
                    <li><a href="/admin/tenants">🏢 Tenants</a></li>
                    <li><a href="/admin/plans">💳 Plans</a></li>
                <?php endif; ?>
            </ul>
        </aside>
        <?php endif; ?>

        <!-- Main Content Area -->
        <main class="main-content">
            <?php if (isset($flash) && $flash): ?>
                <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'error' : $flash['type']; ?>">
                    <?php echo $this->e($flash['message']); ?>
                </div>
            <?php endif; ?>

            <?php echo $content; ?>
        </main>
    </div>

    <script src="/assets/js/main.js"></script>
</body>
</html>
