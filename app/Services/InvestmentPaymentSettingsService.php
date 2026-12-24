<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class InvestmentPaymentSettingsService
{
    public function __construct(
        private readonly PaymentQrService $qr = new PaymentQrService(),
        private readonly AuditLogger $audit = new AuditLogger()
    ) {
    }

    /**
     * @return array{tron_usdt_address: string, qr_stored_name: ?string, qr_mime: ?string}
     */
    public function current(): array
    {
        $row = db_connect()->table('investment_payment_settings')
            ->where('id', 1)
            ->get()
            ->getRowArray();

        return [
            'tron_usdt_address' => (string) ($row['tron_usdt_address'] ?? ''),
            'qr_stored_name'    => isset($row['qr_stored_name']) ? (string) $row['qr_stored_name'] : null,
            'qr_mime'           => isset($row['qr_mime']) ? (string) $row['qr_mime'] : null,
        ];
    }

    public function qrUrl(?string $storedName): ?string
    {
        return $storedName === null || $storedName === ''
            ? null
            : site_url('media/investment-payment-qr');
    }

    /**
     * @return array{tron_usdt_address: string, qr_stored_name: ?string, qr_mime: ?string}
     */
    public function save(string $address, ?UploadedFile $upload, bool $removeQr, int $actorUserId): array
    {
        $address = trim($address);
        if (mb_strlen($address) > 64) {
            throw new InvalidArgumentException('The receiving address must be 64 characters or fewer.');
        }

        if ($actorUserId <= 0) {
            throw new InvalidArgumentException('An administrator is required to save investment payment details.');
        }

        $before = $this->current();
        $uploaded = null;
        if ($upload !== null && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
            $uploaded = $this->qr->storeUploadedQrLoose($upload, 'investment_qr');
        }

        $storedName = $removeQr ? null : $before['qr_stored_name'];
        $mime = $removeQr ? null : $before['qr_mime'];
        if ($uploaded !== null) {
            $storedName = $uploaded['stored_name'];
            $mime = $uploaded['mime'];
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $values = [
                'tron_usdt_address' => $address !== '' ? $address : null,
                'qr_stored_name'    => $storedName,
                'qr_mime'           => $mime,
                'updated_by'        => $actorUserId,
                'updated_at'        => date('Y-m-d H:i:s'),
            ];
            $exists = $db->table('investment_payment_settings')->where('id', 1)->countAllResults() > 0;
            $saved = $exists
                ? $db->table('investment_payment_settings')->where('id', 1)->update($values)
                : $db->table('investment_payment_settings')->insert(['id' => 1] + $values);
            if ($saved === false || $db->transStatus() === false) {
                throw new RuntimeException('Unable to save investment payment details.');
            }
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            if ($uploaded !== null) {
                $this->qr->deleteIfExists($uploaded['stored_name']);
            }
            throw $e;
        }

        if (($removeQr || $uploaded !== null) && $before['qr_stored_name'] !== null) {
            $this->qr->deleteIfExists($before['qr_stored_name']);
        }

        $this->audit->log('investment.payment_details_updated', $actorUserId, 'investment_payment_settings', '1', [
            'tron_address_configured' => $address !== '',
            'qr_configured'            => $storedName !== null,
        ]);

        return $this->current();
    }

    public function qrAbsolutePath(string $storedName): string
    {
        return $this->qr->absolutePath($storedName);
    }
}
