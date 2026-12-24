<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'Admin') ?> · <?= esc(\Config\Brand::NAME) ?></title>
    <?= view('components/brand_head') ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/brand.css') ?>" rel="stylesheet">
</head>
<body data-client-demo="<?= config('ClientDemo')->enabled ? 'true' : 'false' ?>">
<?php
$uri = uri_string();
$is = static function (string $prefix) use ($uri): bool {
    return $uri === $prefix || str_starts_with($uri, $prefix . '/');
};
?>
<div class="app-shell" data-app-shell>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <?= view('components/brand_lockup') ?>
        </div>

        <div class="nav-section-title">Dashboard</div>
        <a class="side-link <?= $uri === 'admin/dashboard' ? 'active' : '' ?>" href="<?= site_url('admin/dashboard') ?>">
            <i class="bi bi-grid-1x2"></i><span class="nav-label">Dashboard</span>
        </a>

        <div class="nav-section-title">Member Management</div>
        <a class="side-link <?= ($uri === 'admin/members' || $uri === 'admin/members/active' || $uri === 'admin/members/inactive' || (str_starts_with($uri, 'admin/members/') && $uri !== 'admin/members/create')) ? 'active' : '' ?>" href="<?= site_url('admin/members') ?>">
            <i class="bi bi-people"></i><span class="nav-label">All Members</span>
        </a>
        <a class="side-link <?= $uri === 'admin/members/create' ? 'active' : '' ?>" href="<?= site_url('admin/members/create') ?>">
            <i class="bi bi-person-plus"></i><span class="nav-label">Register Member</span>
        </a>
        <a class="side-link <?= str_starts_with($uri, 'admin/support') ? 'active' : '' ?>" href="<?= site_url('admin/support') ?>">
            <i class="bi bi-life-preserver"></i><span class="nav-label">Support Tickets</span>
        </a>

        <div class="nav-section-title">Investment Management</div>
        <a class="side-link <?= $is('admin/investments') ? 'active' : '' ?>" href="<?= site_url('admin/investments') ?>">
            <i class="bi bi-cash-stack"></i><span class="nav-label">Investment Reviews</span>
        </a>
        <a class="side-link <?= $is('admin/investment-payment-settings') ? 'active' : '' ?>" href="<?= site_url('admin/investment-payment-settings') ?>">
            <i class="bi bi-qr-code"></i><span class="nav-label">Investment Payment</span>
        </a>

        <div class="nav-section-title">System</div>
        <a class="side-link <?= str_starts_with($uri, 'admin/settings') || str_contains($uri, 'coming-soon/settings') ? 'active' : '' ?>" href="<?= site_url('admin/settings') ?>">
            <i class="bi bi-gear"></i><span class="nav-label">Settings</span>
        </a>
        <a class="side-link" href="<?= site_url('admin/logout') ?>">
            <i class="bi bi-box-arrow-left"></i><span class="nav-label">Logout</span>
        </a>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-gold mobile-toggle" type="button" data-sidebar-toggle aria-label="Toggle sidebar">
                    <i class="bi bi-list"></i>
                </button>
                <button class="btn btn-outline-gold d-none d-lg-inline-flex" type="button" data-sidebar-toggle aria-label="Collapse sidebar">
                    <i class="bi bi-layout-sidebar"></i>
                </button>
                <strong><?= esc($title ?? 'Admin') ?></strong>
            </div>
            <div class="text-secondary small"><?= esc(auth()->user()?->getEmail() ?? '') ?></div>
        </header>
        <main class="content">
            <?= view('components/alerts') ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
