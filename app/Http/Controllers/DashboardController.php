<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): Response
    {
        return Inertia::render('Dashboard', [
            'stats'          => $dashboard->stats(),
            'pipeline'       => $dashboard->pipeline(),
            'recentInvoices' => $dashboard->recentActionInvoices(),
        ]);
    }
}
