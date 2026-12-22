<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Admin\Concerns\AdminAuthorization;
use App\Controllers\BaseController;
use InvalidArgumentException;

class InvestmentController extends BaseController
{
    use AdminAuthorization;

    public function index()
    {
        if (! $this->userCan('finance.payment.review')) {
            return $this->denyPermission();
        }

        $status = trim((string) $this->request->getGet('status'));
        if (! in_array($status, ['', 'pending', 'approved', 'rejected'], true)) {
            $status = '';
        }
        $search = trim((string) $this->request->getGet('q'));
        $model  = model(\App\Models\InvestmentRequestModel::class);

        return view('admin/investments/index', [
            'title'   => 'Investment Reviews',
            'summary' => service('investmentService')->adminSummary(),
            'rows'    => $model->adminList($status !== '' ? $status : null, $search !== '' ? $search : null, 25),
            'pager'   => $model->pager,
            'status'  => $status,
            'search'  => $search,
        ]);
    }

    public function approve(string $investmentRef)
    {
        return $this->review($investmentRef, 'approved');
    }

    public function reject(string $investmentRef)
    {
        if (! $this->userCan('finance.payment.approve')) {
            return $this->denyPermission();
        }
        if (! $this->validate(config('Validation')->investmentRejection)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        return $this->review($investmentRef, 'rejected', (string) $this->request->getPost('review_note'));
    }

    private function review(string $investmentRef, string $decision, string $note = '')
    {
        if (! $this->userCan('finance.payment.approve')) {
            return $this->denyPermission();
        }

        try {
            service('investmentService')->review($investmentRef, (int) auth()->id(), $decision, $note);
        } catch (InvalidArgumentException $e) {
            return redirect()->to(site_url('admin/investments'))->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Investment review failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->to(site_url('admin/investments'))->with('error', 'Unable to save the investment review.');
        }

        $message = $decision === 'approved'
            ? 'Investment approved and the 25-month earnings schedule started. A 5% commission is credited if a direct sponsor is linked.'
            : 'Investment rejected.';

        return redirect()->to(site_url('admin/investments'))->with('success', $message);
    }
}
