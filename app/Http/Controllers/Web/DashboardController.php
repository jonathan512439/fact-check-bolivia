<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\MetricsService;

class DashboardController extends Controller
{
    public function index(MetricsService $metrics)
    {
        $cards = [
            'total_news'       => $metrics->totalNews(),
            'news_24h'         => $metrics->newsLastHours(24),
            'votes_24h'        => $metrics->votesLastHours(24),
            'community_pct'    => $metrics->communityPct(),
            'ml_coverage_pct'  => $metrics->mlCoveragePct(),
            'avg_time_to_50'   => $metrics->avgTimeTo50VotesHours(),
        ];

        $series = [
            'news_daily'  => $metrics->newsPerDay(7),
            'votes_daily' => $metrics->votesPerDay(7),
        ];

        return view('dashboard.index', compact('cards','series'));
    }

    public function health()
    {
        return response()->json([
            'app' => 'ok',
            'time' => now()->toISOString(),
        ]);
    }
}
