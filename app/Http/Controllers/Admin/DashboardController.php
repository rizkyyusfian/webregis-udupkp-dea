<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Reports\Services\AdminDashboardSummary;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(AdminDashboardSummary $dashboard): View
    {
        return view('admin.dashboard', ['summary' => $dashboard->build()]);
    }
}
