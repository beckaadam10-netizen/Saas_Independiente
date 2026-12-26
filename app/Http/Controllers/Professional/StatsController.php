<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Services\PremiumService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function __invoke(Request $request, ReportService $reports, PremiumService $premium): Response
    {
        $user = $request->user();
        $profile = $user->professionalProfile()->firstOrCreate([]);
        $advanced = (bool) $premium->benefit($user, 'advanced_stats');

        return Inertia::render('professional/Stats', $reports->professionalStats($profile->id, $user->id, $advanced));
    }
}
