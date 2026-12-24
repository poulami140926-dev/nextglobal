<?php

declare(strict_types=1);

namespace App\Controllers\SupportView;

use App\Controllers\BaseController;
use App\Models\InvestmentRequestModel;
use App\Models\MemberProfileModel;
use App\Models\SponsorRelationshipModel;
use CodeIgniter\Shield\Models\UserModel;

/**
 * Read-only member portal under /support-view (Phase 10D).
 * Uses impersonation target user id — never swaps Shield session.
 */
class PortalController extends BaseController
{
    /**
     * @return array<string, mixed>
     */
    private function ctx(): array
    {
        $ctx = service('impersonationService')->activeContext();
        if ($ctx === null) {
            throw new \RuntimeException('Support view context missing.');
        }

        return $ctx;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $view, array $data)
    {
        $ctx = $this->ctx();

        return view($view, array_merge($data, [
            'supportViewMode'    => true,
            'supportViewContext' => $ctx,
            'panelBase'          => 'support-view',
        ]));
    }

    public function dashboard()
    {
        $ctx    = $this->ctx();
        $userId = (int) $ctx['target_user_id'];
        service('auditLogger')->log(
            'admin.impersonation_member_viewed',
            (int) $ctx['admin_user_id'],
            'impersonation_session',
            (string) $ctx['session_ref'],
            ['target_member_id' => $ctx['target_member_id'], 'page' => 'dashboard']
        );

        $profile = model(MemberProfileModel::class)->findByUserId($userId);
        if ($profile === null) {
            return redirect()->to(site_url('support-view/ended'))->with('error', 'Member profile not found.');
        }
        $model = model(InvestmentRequestModel::class);

        return $this->render('member/dashboard/investments', [
            'title'   => 'Member Dashboard',
            'profile' => $profile,
            'summary' => service('investmentService')->memberSummary($userId),
            'rows'    => $model->forMember($userId, 5),
        ]);
    }

    public function profile()
    {
        $userId  = (int) $this->ctx()['target_user_id'];
        $profile = model(MemberProfileModel::class)->findByUserId($userId);
        if ($profile === null) {
            return redirect()->to(site_url('support-view/ended'))->with('error', 'Member profile not found.');
        }

        $user = model(UserModel::class)->findById($userId);

        return $this->render('member/profile/index', [
            'title'           => 'My Profile',
            'profile'         => $profile,
            'relationship'    => model(SponsorRelationshipModel::class)->findByMemberUserId($userId),
            'email'           => $user?->getEmail(),
            'activation'      => ['is_active' => $profile->account_status === 'active'],
            'completion'      => $profile->profileCompletionPercent(),
            'walletEvents'    => [],
            'walletCooldownUntil' => null,
            'supportReadOnly' => true,
        ]);
    }

    public function investments()
    {
        $userId = (int) $this->ctx()['target_user_id'];
        $model  = model(InvestmentRequestModel::class);
        $paymentSettings = service('investmentPaymentSettingsService')->current();

        return $this->render('member/investments/index', [
            'title'          => 'Investments',
            'profile'        => model(MemberProfileModel::class)->findByUserId($userId),
            'summary'        => service('investmentService')->memberSummary($userId),
            'rows'           => $model->forMember($userId, 20),
            'pager'          => $model->pager,
            'supportReadOnly'=> true,
            'paymentSettings' => $paymentSettings,
            'paymentQrUrl'    => service('investmentPaymentSettingsService')->qrUrl($paymentSettings['qr_stored_name']),
        ]);
    }

    public function referrals()
    {
        $userId  = (int) $this->ctx()['target_user_id'];
        $profile = model(MemberProfileModel::class)->findByUserId($userId);
        $list    = service('referralTeamService')->directReferrals($userId, [
            'status'   => $this->request->getGet('status'),
            'q'        => $this->request->getGet('q'),
            'per_page' => $this->request->getGet('per_page'),
            'page'     => $this->request->getGet('page'),
        ]);
        $counts = service('referralTeamService')->countsForSponsor($userId, 3);
        $kpis   = [
            KpiCardFactory::ok('direct_total', 'Direct Referrals', $list['summary']['total'], 'purple', 'bi-person-plus-fill', 'members'),
            KpiCardFactory::ok('direct_active', 'Active Direct', $list['summary']['active'], 'green', 'bi-person-check-fill', 'members'),
            KpiCardFactory::ok('direct_inactive', 'Inactive Direct', $list['summary']['inactive'], 'orange', 'bi-person-x-fill', 'members'),
            KpiCardFactory::ok('team_total', 'Total Team', $counts['total'], 'blue', 'bi-people-fill', 'members'),
        ];

        return $this->render('member/referrals/index', [
            'title'        => 'My Referrals',
            'profile'      => $profile,
            'rows'         => $list['rows'],
            'pager'        => $list['pager'],
            'filters'      => $list['filters'],
            'summary'      => $list['summary'],
            'kpis'         => $kpis,
            'referralLink' => site_url('register?sponsor=' . urlencode((string) $profile->member_id)),
        ]);
    }

    public function genealogy()
    {
        $userId  = (int) $this->ctx()['target_user_id'];
        $profile = model(MemberProfileModel::class)->findByUserId($userId);
        $depth   = 3;
        $tree    = service('referralTeamService')->subtree($userId, $depth, 300);
        $counts  = service('referralTeamService')->countsForSponsor($userId, 3);
        $kpis    = [
            KpiCardFactory::ok('level1', 'Level 1', $counts['levels'][1]['total'] ?? 0, 'cyan', 'bi-1-circle', 'members'),
            KpiCardFactory::ok('level2', 'Level 2', $counts['levels'][2]['total'] ?? 0, 'indigo', 'bi-2-circle', 'members'),
            KpiCardFactory::ok('level3', 'Level 3', $counts['levels'][3]['total'] ?? 0, 'teal', 'bi-3-circle', 'members'),
            KpiCardFactory::ok('team_total', 'Total Team', $counts['total'], 'blue', 'bi-diagram-3', 'members'),
        ];

        return $this->render('member/referrals/genealogy', [
            'title'   => 'Genealogy',
            'profile' => $profile,
            'tree'    => $tree,
            'counts'  => $counts,
            'kpis'    => $kpis,
            'depth'   => $depth,
        ]);
    }

    public function support()
    {
        $userId = (int) $this->ctx()['target_user_id'];
        $list   = service('supportTicketService')->memberList($userId);

        return $this->render('member/support/index', [
            'title'           => 'Support History',
            'rows'            => $list['rows'],
            'total'           => $list['total'],
            'categories'      => \App\Services\SupportTicketService::CATEGORIES,
            'statuses'        => \App\Services\SupportTicketService::STATUSES,
            'supportReadOnly' => true,
        ]);
    }

    public function blocked()
    {
        return redirect()->to(site_url('support-view/dashboard'))
            ->with('error', 'Read-only Support Mode — that action is blocked.');
    }
}
