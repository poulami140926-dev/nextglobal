<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\Files\UploadedFile;
use InvalidArgumentException;
use Throwable;

class InvestmentPaymentSettingsController extends BaseController
{
    public function index()
    {
        if (! $this->canManage()) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Permission denied.');
        }

        $settings = service('investmentPaymentSettingsService')->current();

        return view('admin/investment_payment_settings/index', [
            'title'   => 'Investment Payment Details',
            'settings'=> $settings,
            'qrUrl'   => service('investmentPaymentSettingsService')->qrUrl($settings['qr_stored_name']),
        ]);
    }

    public function save()
    {
        if (! $this->canManage()) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Permission denied.');
        }

        /** @var UploadedFile|null $qr */
        $qr = $this->request->getFile('payment_qr');

        try {
            service('investmentPaymentSettingsService')->save(
                (string) $this->request->getPost('tron_usdt_address'),
                $qr,
                (bool) $this->request->getPost('remove_qr'),
                (int) auth()->id()
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Investment payment settings save failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Unable to save investment payment details.');
        }

        return redirect()->to(site_url('admin/investment-payment-settings'))
            ->with('success', 'Investment payment details updated.');
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->inGroup('admin') || $user->can('admin.settings'));
    }
}
