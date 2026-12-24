<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\BaseController;
use App\Models\InvestmentRewardLedgerModel;
use InvalidArgumentException;

class InvestmentController extends BaseController
{
    public function index()
    {
        $userId = (int) auth()->id();
        $model = model(\App\Models\InvestmentRequestModel::class);
        $ledger = model(InvestmentRewardLedgerModel::class);
        $paymentSettings = service('investmentPaymentSettingsService')->current();

        return view('member/investments/index', [
            'title'          => 'Investments',
            'profile'        => model(\App\Models\MemberProfileModel::class)->findByUserId($userId),
            'summary'        => service('investmentService')->memberSummary($userId),
            'walletBalances' => $ledger->walletBalances($userId),
            'walletRows'     => $ledger->forMember($userId, 25),
            'rows'           => $model->forMember($userId, 20),
            'pager'           => $model->pager,
            'paymentSettings' => $paymentSettings,
            'paymentQrUrl'    => service('investmentPaymentSettingsService')->qrUrl($paymentSettings['qr_stored_name']),
        ]);
    }

    public function withdrawalPage()
    {
        $userId = (int) auth()->id();
        $ledger = model(InvestmentRewardLedgerModel::class);
        $rewards = service('investmentRewardService');

        return view('member/investments/withdrawal', [
            'title'               => 'Withdraw Investment Earnings',
            'profile'             => model(\App\Models\MemberProfileModel::class)->findByUserId($userId),
            'availableBalance'    => $ledger->walletBalances($userId)['daily_earnings'],
            'withdrawalWindowOpen'=> $rewards->withdrawalWindowIsOpen(),
        ]);
    }

    public function withdraw()
    {
        try {
            $result = service('investmentRewardService')->withdrawWallet(
                (int) auth()->id(),
                (string) $this->request->getPost('amount_usd')
            );
        } catch (InvalidArgumentException|\RuntimeException $e) {
            return redirect()->to(site_url('member/investments'))->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('member/investments'))
            ->with('success', '$' . $result['amount_usd'] . ' withdrawn from the investment wallet.');
    }

    public function submit()
    {
        if (! $this->validate(config('Validation')->investmentSubmission)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $investment = service('investmentService')->submit(
                (int) auth()->id(),
                (string) $this->request->getPost('amount_usd'),
                (string) $this->request->getPost('transaction_reference')
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Investment submission failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Unable to submit the investment for review.');
        }

        return redirect()->to(site_url('member/investments'))
            ->with('success', 'Investment ' . $investment['investment_ref'] . ' submitted for administrator review.');
    }
}
