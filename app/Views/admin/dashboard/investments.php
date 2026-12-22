<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Members</div><div class="h3 mb-0"><?= (int) $memberCount ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Pending investment reviews</div><div class="h3 mb-0"><?= (int) $summary['pending_count'] ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Approved investments</div><div class="h3 mb-0"><?= (int) $summary['approved_count'] ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Approved amount</div><div class="h3 mb-0">$<?= esc(number_format((float) $summary['approved_total'], 2)) ?></div></div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-gold" href="<?= site_url('admin/investments') ?>">Review Investments</a>
    <a class="btn btn-outline-gold" href="<?= site_url('admin/members') ?>">Members</a>
</div>

<div class="card-premium">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">Pending Investments</h2>
        <a href="<?= site_url('admin/investments?status=pending') ?>">View queue</a>
    </div>
    <div class="table-responsive">
        <table class="table-premium">
            <thead><tr><th>Reference</th><th>Member</th><th>Amount</th><th>Transaction Reference</th><th>Submitted</th></tr></thead>
            <tbody>
            <?php if ($pendingInvestments === []): ?>
                <tr><td colspan="5" class="text-secondary">No pending investments.</td></tr>
            <?php else: ?>
                <?php foreach ($pendingInvestments as $row): ?>
                    <tr>
                        <td><code><?= esc($row['investment_ref']) ?></code></td>
                        <td><?= esc($row['member_name']) ?> <span class="small text-secondary">(<?= esc($row['member_id']) ?>)</span></td>
                        <td>$<?= esc(number_format((float) $row['amount_usd'], 2)) ?></td>
                        <td><?= esc($row['transaction_reference']) ?></td>
                        <td><?= esc($row['requested_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
