<?php

namespace App\Http\Controllers;

use App\Services\PlatformAnalyticsService;

class PlatformDashboardController extends Controller
{
    public function index(PlatformAnalyticsService $platformAnalyticsService)
    {
        return view('platform.dashboard.index', $platformAnalyticsService->snapshot());
    }
}
