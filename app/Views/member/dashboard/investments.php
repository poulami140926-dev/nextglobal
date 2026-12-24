<?= $this->extend('layouts/member') ?>
<?= $this->section('content') ?>

<div class="card-premium mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <div class="text-secondary small">Member</div>
            <h1 class="h4 mb-1"><?= esc($profile->member_name) ?></h1>
            <div class="text-secondary">ID <code><?= esc($profile->member_id) ?></code> · Account <?= esc(ucfirst($profile->account_status)) ?></div>
        </div>
        <a class="btn btn-gold" href="<?= site_url('member/investments') ?>">Submit Investment</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card-premium">
            <div class="text-secondary small">Approved investment total</div>
            <div class="h3 mb-0">$<?= esc(number_format((float) $summary['approved_total'], 2)) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-premium">
            <div class="text-secondary small">Pending review</div>
            <div class="h3 mb-0"><?= (int) $summary['pending_count'] ?></div>
        </div>
    </div>
</div>

<div class="alert alert-info">Approved investments accrue 8% monthly for up to 25 months, allocated daily. The direct sponsor receives a one-time 5% commission. View tracked wallet balances and entries on the Investments page.</div>

<div class="card-premium mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 mb-1">My Team Genealogy</h2>
            <p class="small text-secondary mb-0">Your sponsor tree, organized by referral level.</p>
        </div>
        <a class="btn btn-sm btn-outline-gold" href="<?= site_url('member/genealogy') ?>">View Genealogy Tree</a>
    </div>
    <div class="row g-3">
        <?php foreach (($team['levels'] ?? []) as $level => $stats): ?>
            <div class="col-6 col-md-3">
                <div class="text-secondary small">Level <?= (int) $level ?></div>
                <strong><?= (int) ($stats['total'] ?? 0) ?> members</strong>
                <div class="small text-secondary">
                    <?= (int) ($stats['active'] ?? 0) ?> active · <?= (int) ($stats['inactive'] ?? 0) ?> inactive
                </div>
            </div>
        <?php endforeach; ?>
        <div class="col-6 col-md-3">
            <div class="text-secondary small">Total Team</div>
            <strong><?= (int) ($team['total'] ?? 0) ?> members</strong>
            <div class="small text-secondary">
                <?= (int) ($team['active'] ?? 0) ?> active · <?= (int) ($team['inactive'] ?? 0) ?> inactive
            </div>
        </div>
    </div>
</div>

<div class="card-premium">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">Recent Investments</h2>
        <a href="<?= site_url('member/investments') ?>">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table-premium">
            <thead><tr><th>Reference</th><th>Amount</th><th>Transaction Reference</th><th>Status</th><th>Submitted</th></tr></thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="5" class="text-secondary">No investment submissions yet.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><code><?= esc($row['investment_ref']) ?></code></td>
                        <td>$<?= esc(number_format((float) $row['amount_usd'], 2)) ?></td>
                        <td><?= esc($row['transaction_reference']) ?></td>
                        <td><span class="badge-status <?= esc($row['status']) ?>"><?= esc(ucfirst($row['status'])) ?></span></td>
                        <td><?= esc($row['requested_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
