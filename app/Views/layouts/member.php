<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <?php if (! empty($supportViewMode)): ?>
        <meta http-equiv="Cache-Control" content="no-store">
    <?php endif; ?>
    <title><?= esc($title ?? 'Member') ?> · <?= esc(\Config\Brand::NAME) ?></title>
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
$supportViewMode = ! empty($supportViewMode);
$panelBase       = $supportViewMode ? 'support-view' : 'member';
$uri             = uri_string();
$is = static function (string $prefix) use ($uri): bool {
    return $uri === $prefix || str_starts_with($uri, $prefix . '/');
};
$panelUrl = static function (string $path) use ($panelBase): string {
    return site_url($panelBase . '/' . ltrim($path, '/'));
};
$sv = $supportViewContext ?? null;
?>
<div class="app-shell" data-app-shell>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <?= view('components/brand_lockup') ?>
        </div>

        <div class="nav-section-title">Account</div>
        <a class="side-link <?= $is($panelBase . '/dashboard') ? 'active' : '' ?>" href="<?= $panelUrl('dashboard') ?>">
            <i class="bi bi-grid-1x2"></i><span class="nav-label">Dashboard</span>
        </a>
        <a class="side-link <?= $is($panelBase . '/profile') ? 'active' : '' ?>" href="<?= $panelUrl('profile') ?>">
            <i class="bi bi-person-circle"></i><span class="nav-label">My Profile</span>
        </a>
        <?php if (! $supportViewMode): ?>
        <a class="side-link <?= $uri === 'member/security' ? 'active' : '' ?>" href="<?= site_url('member/security') ?>">
            <i class="bi bi-shield-lock"></i><span class="nav-label">Security</span>
        </a>
        <?php endif; ?>

        <div class="nav-section-title">Investments</div>
        <a class="side-link <?= $uri === $panelBase . '/investments' ? 'active' : '' ?>" href="<?= $panelUrl('investments') ?>">
            <i class="bi bi-cash-stack"></i><span class="nav-label">My Investments</span>
        </a>
        <?php if (! $supportViewMode): ?>
        <a class="side-link <?= $uri === 'member/investments/withdraw' ? 'active' : '' ?>" href="<?= site_url('member/investments/withdraw') ?>">
            <i class="bi bi-box-arrow-up"></i><span class="nav-label">Withdraw Earnings</span>
        </a>
        <?php endif; ?>

        <div class="nav-section-title">Team </div>
        <a class="side-link <?= $is($panelBase . '/referrals') && ! $is($panelBase . '/referrals/business') ? 'active' : '' ?>" href="<?= $panelUrl('referrals') ?>">
            <i class="bi bi-people"></i><span class="nav-label">My Referrals</span>
        </a>
        <a class="side-link <?= $is($panelBase . '/genealogy') ? 'active' : '' ?>" href="<?= $panelUrl('genealogy') ?>">
            <i class="bi bi-diagram-3"></i><span class="nav-label">Genealogy</span>
        </a>

        <div class="nav-section-title">Help</div>
        <a class="side-link <?= $is($panelBase . '/support') ? 'active' : '' ?>" href="<?= $panelUrl('support') ?>">
            <i class="bi bi-life-preserver"></i><span class="nav-label">Support</span>
        </a>
        <?php if ($supportViewMode): ?>
        <form method="post" action="<?= site_url('support-view/end') ?>" class="px-3 mt-2">
            <?= csrf_field() ?>
            <button class="btn btn-outline-gold btn-sm w-100" type="submit">
                <i class="bi bi-x-circle"></i> End Member View
            </button>
        </form>
        <?php else: ?>
        <a class="side-link" href="<?= site_url('logout') ?>">
            <i class="bi bi-box-arrow-left"></i><span class="nav-label">Logout</span>
        </a>
        <?php endif; ?>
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
                <strong><?= esc($title ?? 'Member') ?></strong>
            </div>
            <div class="text-secondary small"><?= $supportViewMode ? 'Admin Support View' : 'Member Panel' ?></div>
        </header>
        <main class="content">
            <?php if ($supportViewMode && is_array($sv)): ?>
                <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" role="status">
                    <div>
                        <strong>ADMIN VIEW — Viewing member <?= esc((string) ($sv['target_member_id'] ?? '')) ?></strong>
                        <div class="small mb-0">
                            <?= esc((string) ($sv['target_name'] ?? '')) ?> · Read-only Support Mode · Not a member login
                        </div>
                    </div>
                    <form method="post" action="<?= site_url('support-view/end') ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-dark" type="submit">End Session</button>
                    </form>
                </div>
            <?php endif; ?>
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
