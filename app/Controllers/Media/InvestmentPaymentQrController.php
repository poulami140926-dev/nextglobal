<?php

declare(strict_types=1);

namespace App\Controllers\Media;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class InvestmentPaymentQrController extends BaseController
{
    public function show(): ResponseInterface
    {
        $user = auth()->user();
        if ($user === null || ! (
            $user->inGroup('member', 'admin')
            || $user->inGroup('finance_viewer', 'finance_operator', 'finance_approver', 'finance_auditor')
        )) {
            return $this->response->setStatusCode(403)->setBody('Forbidden.');
        }

        $settings = service('investmentPaymentSettingsService')->current();
        $stored = (string) ($settings['qr_stored_name'] ?? '');
        if ($stored === '') {
            return $this->response->setStatusCode(404)->setBody('QR not configured.');
        }

        try {
            $path = service('investmentPaymentSettingsService')->qrAbsolutePath($stored);
        } catch (Throwable) {
            return $this->response->setStatusCode(404)->setBody('QR not found.');
        }

        $mime = (string) ($settings['qr_mime'] ?? 'image/png');
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            $mime = 'image/png';
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }
}
