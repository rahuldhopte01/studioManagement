<?php

namespace App\Http\Controllers;

use App\Services\PlatformAnalyticsService;

class PlatformAnalyticsController extends Controller
{
    public function index(PlatformAnalyticsService $platformAnalyticsService)
    {
        return view('platform.analytics.index', $platformAnalyticsService->snapshot());
    }
}
