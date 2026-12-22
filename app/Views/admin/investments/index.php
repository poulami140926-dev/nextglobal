<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Pending review</div><div class="h3 mb-0"><?= (int) $summary['pending_count'] ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Approved requests</div><div class="h3 mb-0"><?= (int) $summary['approved_count'] ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Rejected requests</div><div class="h3 mb-0"><?= (int) $summary['rejected_count'] ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card-premium"><div class="text-secondary small">Approved amount</div><div class="h3 mb-0">$<?= esc(number_format((float) $summary['approved_total'], 2)) ?></div></div></div>
</div>

<div class="card-premium">
    <form method="get" class="row g-2 align-items-end mb-3">
        <div class="col-md-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label): ?>
                    <option value="<?= esc($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="q">Search</label>
            <input class="form-control" id="q" name="q" value="<?= esc($search) ?>" placeholder="Investment ref, member, or transaction ref">
        </div>
        <div class="col-md-3"><button class="btn btn-outline-gold w-100" type="submit">Filter</button></div>
    </form>

    <div class="table-responsive">
        <table class="table-premium">
            <thead>
            <tr>
                <th>Investment</th>
                <th>Member</th>
                <th>Amount (USD)</th>
                <th>Payment Transaction Reference</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Review</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="7" class="text-secondary">No investment requests found.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><code><?= esc($row['investment_ref']) ?></code></td>
                        <td>
                            <a href="<?= site_url('admin/members/' . rawurlencode((string) $row['member_id'])) ?>"><?= esc($row['member_name']) ?></a>
                            <div class="small text-secondary"><?= esc($row['member_id']) ?></div>
                        </td>
                        <td>$<?= esc(number_format((float) $row['amount_usd'], 2)) ?></td>
                        <td><?= esc($row['transaction_reference']) ?></td>
                        <td><span class="badge-status <?= esc($row['status']) ?>"><?= esc(ucfirst($row['status'])) ?></span></td>
                        <td><?= esc($row['requested_at']) ?></td>
                        <td>
                            <?php if ($row['status'] === 'pending'): ?>
                                <div class="d-flex flex-column gap-2">
                                    <form method="post" action="<?= site_url('admin/investments/' . rawurlencode((string) $row['investment_ref']) . '/approve') ?>"
                                          onsubmit="return confirm('Approve and record this USD investment? No earnings or coin balances will be created.');">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                    </form>
                                    <form method="post" action="<?= site_url('admin/investments/' . rawurlencode((string) $row['investment_ref']) . '/reject') ?>">
                                        <?= csrf_field() ?>
                                        <input class="form-control form-control-sm mb-1" name="review_note" maxlength="500" required minlength="3" placeholder="Rejection reason">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span><?= esc($row['review_note'] ?: '—') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pager->links() ?>
</div>
<?= $this->endSection() ?>
