<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\BaseController;
use App\Models\InvestmentRequestModel;
use App\Models\MemberProfileModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $userId = (int) auth()->id();
        $profile = model(MemberProfileModel::class)->findByUserId($userId);
        if ($profile === null) {
            return redirect()->to(site_url('login'))->with('error', 'Member profile not found.');
        }
        $model = model(InvestmentRequestModel::class);

        return view('member/dashboard/investments', [
            'title'   => 'Member Dashboard',
            'profile' => $profile,
            'summary' => service('investmentService')->memberSummary($userId),
            'rows'    => $model->forMember($userId, 5),
            'team'    => service('referralTeamService')->countsForSponsor($userId, 10),
        ]);
    }
}
