<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\InvestmentRequestModel;
use App\Models\MemberProfileModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $model = model(InvestmentRequestModel::class);

        return view('admin/dashboard/investments', [
            'title'             => 'Admin Dashboard',
            'summary'           => service('investmentService')->adminSummary(),
            'memberCount'       => model(MemberProfileModel::class)->countByStatus(null, true),
            'pendingInvestments'=> $model->adminList('pending', null, 5),
        ]);
    }
}
