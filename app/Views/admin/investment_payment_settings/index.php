<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<p class="page-subtitle">Set the TRON (TRC20) USDT receiving address and payment QR shown to members when they submit an investment.</p>

<div class="card-premium" style="max-width: 760px;">
    <form method="post" action="<?= site_url('admin/investment-payment-settings') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="tron_usdt_address">TRON (TRC20) USDT Receiving Address</label>
            <input class="form-control" id="tron_usdt_address" name="tron_usdt_address" type="text" maxlength="64"
                   value="<?= esc(old('tron_usdt_address', $settings['tron_usdt_address'])) ?>"
                   placeholder="Enter the USDT receiving address">
            <div class="form-text">Enter the address in the exact format provided by your payment provider. Members see it with the QR on the investment submission page.</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="payment_qr">USDT Payment QR</label>
            <?php if (! empty($qrUrl)): ?>
                <div class="mb-2">
                    <img src="<?= esc($qrUrl) ?>" alt="Investment USDT payment QR"
                         style="max-width:180px;max-height:180px;object-fit:contain;background:#fff;padding:.5rem;border-radius:.5rem;">
                </div>
            <?php endif; ?>
            <input class="form-control" id="payment_qr" name="payment_qr" type="file"
                   accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
            <div class="form-text">PNG, JPG, or WebP image. Maximum 5 MB.</div>
            <?php if (! empty($qrUrl)): ?>
                <div class="form-check mt-2">
                    <input class="form-check-input" id="remove_qr" name="remove_qr" type="checkbox" value="1">
                    <label class="form-check-label" for="remove_qr">Remove current QR</label>
                </div>
            <?php endif; ?>
        </div>

        <button class="btn btn-gold" type="submit">Save Investment Payment Details</button>
    </form>
</div>
<?= $this->endSection() ?>
