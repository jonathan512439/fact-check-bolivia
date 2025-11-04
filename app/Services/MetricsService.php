<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MetricsService
{
    public function totalNews(): int
    {
        return (int) DB::table('news')->count();
    }

    public function newsLastHours(int $h): int
    {
        return (int) DB::table('news')->where('created_at','>=', now()->subHours($h))->count();
    }

    public function votesLastHours(int $h): int
    {
        return (int) DB::table('votes')->where('created_at','>=', now()->subHours($h))->count();
    }

    public function communityPct(): float
    {
        $total = (int) DB::table('news')->count();
        if ($total === 0) return 0.0;
        $comm  = (int) DB::table('news')->where('status','community')->count();
        return round(($comm / $total) * 100, 2);
    }

    public function mlCoveragePct(): float
    {
        $total = (int) DB::table('news')->count();
        if ($total === 0) return 0.0;
        $ml = (int) DB::table('news')->whereNotNull('etiqueta_ml')->count();
        return round(($ml / $total) * 100, 2);
    }

    public function avgTimeTo50VotesHours(): ?float
    {
        // Si no tienes tracking específico del momento en que llegó a 50, aproximamos con created_at del voto #50 - created_at de la noticia
        $rows = DB::select("
            SELECT n.id,
                   TIMESTAMPDIFF(HOUR, n.created_at,
                     (SELECT v.created_at FROM votes v WHERE v.news_id = n.id ORDER BY v.created_at ASC LIMIT 1 OFFSET 49)
                   ) AS hours_to_50
            FROM news n
            WHERE (SELECT COUNT(*) FROM votes v2 WHERE v2.news_id = n.id) >= 50
            LIMIT 200
        ");
        $vals = array_values(array_filter(array_map(fn($r)=> $r->hours_to_50 ?? null, $rows), fn($x)=> $x !== null));
        if (!$vals) return null;
        return round(array_sum($vals) / count($vals), 2);
    }

    public function newsPerDay(int $days = 7): array
    {
        $rows = DB::table('news')
            ->selectRaw("DATE(created_at) as d, COUNT(*) as c")
            ->where('created_at','>=', now()->subDays($days))
            ->groupBy('d')
            ->orderBy('d','asc')
            ->get();
        return $rows->map(fn($r)=> ['date'=>$r->d, 'count'=>(int)$r->c])->toArray();
    }

    public function votesPerDay(int $days = 7): array
    {
        $rows = DB::table('votes')
            ->selectRaw("DATE(created_at) as d, COUNT(*) as c")
            ->where('created_at','>=', now()->subDays($days))
            ->groupBy('d')
            ->orderBy('d','asc')
            ->get();
        return $rows->map(fn($r)=> ['date'=>$r->d, 'count'=>(int)$r->c])->toArray();
    }
}
