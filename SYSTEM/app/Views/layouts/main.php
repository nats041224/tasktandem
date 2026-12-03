<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'TaskTandem') ?> · TaskTandem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="app-body">
<aside class="sidebar">
    <a class="brand" href="<?= site_url('dashboard') ?>"><span class="brand-mark"><i class="bi bi-check2-all"></i></span><span>TASK<span class="brand-light"> TANDEM</span></span></a>
    <div class="sidebar-label">WORKSPACE</div>
    <nav class="side-nav">
        <a class="<?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('dashboard') ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
        <a class="<?= ($active ?? '') === 'create' ? 'active' : '' ?>" href="<?= site_url('tasks/create') ?>"><i class="bi bi-plus-square"></i> Create task</a>
        <a class="<?= ($active ?? '') === 'tasks' ? 'active' : '' ?>" href="<?= site_url('tasks') ?>"><i class="bi bi-list-task"></i> Task menu</a>
        <a class="<?= ($active ?? '') === 'notifications' ? 'active' : '' ?>" href="<?= site_url('notifications') ?>"><i class="bi bi-bell"></i> Notification</a>
        <a class="<?= ($active ?? '') === 'account' ? 'active' : '' ?>" href="<?= site_url('account') ?>"><i class="bi bi-person-circle"></i> My account</a>
        <form class="mobile-logout" action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button type="submit" class="side-nav-logout" aria-label="Logout"><i class="bi bi-box-arrow-left"></i></button></form>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-profile"><span class="avatar avatar-sm"><?= esc(strtoupper(substr(session()->get('user_name') ?: 'T', 0, 1))) ?></span><span><b><?= esc(session()->get('user_name')) ?></b><small>Team member</small></span></div>
        <form class="logout-form" action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="logout-link" type="submit"><i class="bi bi-box-arrow-left"></i> Logout</button></form>
    </div>
</aside>
<main class="main-shell">
    <header class="topbar"><div><span class="eyebrow"><?= esc($eyebrow ?? 'YOUR TEAM, IN SYNC') ?></span><h1><?= esc($title ?? 'Dashboard') ?></h1></div><div class="topbar-right"><a class="icon-button" href="<?= site_url('notifications') ?>" aria-label="Notifications"><i class="bi bi-bell"></i></a><span class="avatar"><?= esc(strtoupper(substr(session()->get('user_name') ?: 'T', 0, 1))) ?></span></div></header>
    <div class="page-content">
        <?php if ($success = session()->getFlashdata('success')): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><?= esc($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif ?>
        <?php if ($warning = session()->getFlashdata('warning')): ?><div class="alert alert-warning alert-dismissible fade show" role="alert"><?= esc($warning) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif ?>
        <?php if ($error = session()->getFlashdata('error')): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?= esc($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif ?>
        <?= $content ?>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
