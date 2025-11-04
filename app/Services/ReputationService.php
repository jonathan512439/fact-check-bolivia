<?php

namespace App\Services;

use App\Models\User;
use App\Models\News;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;

/**
 * Reputación Beta-smoothed:
 *  - Prior: alpha0=2, beta0=2 -> score inicial 0.5
 *  - Al cerrar una noticia (community por consenso o manual), se premia/castiga a votantes.
 */
class ReputationService
{
    public function currentWeight(User $u): float
    {
        $a = max(1, (int) $u->rep_alpha);
        $b = max(1, (int) $u->rep_beta);
        return round($a / ($a + $b), 4); // 0..1
    }

    public function updateUserAfterOutcome(User $u, bool $wasCorrect): void
    {
        $a = (int) $u->rep_alpha;
        $b = (int) $u->rep_beta;

        if ($wasCorrect) $a++; else $b++;

        $score = $a / ($a + $b);

        $u->rep_alpha = $a;
        $u->rep_beta  = $b;
        $u->rep_score = round($score, 4);
        $u->save();
    }

    /**
     * Cierra una noticia con outcome 'real'|'fake' y actualiza reputación de votantes.
     */
    public function settleNewsOutcome(News $news, string $outcome): void
    {
        if (!in_array($outcome, ['real','fake'], true)) return;

        DB::transaction(function () use ($news, $outcome) {
            $votes = Vote::where('news_id', $news->id)->get(['user_id','valor','weight_at_vote']);

            foreach ($votes as $v) {
                $user = User::find($v->user_id);
                if (!$user) continue;

                $wasCorrect = ( (int)$v->valor === ($outcome === 'real' ? 1 : 0) );
                $this->updateUserAfterOutcome($user, $wasCorrect);
            }

            // marca cierre
            $news->label_manual = $news->label_manual ?: $outcome;
            $news->closed_at    = now();
            $news->status       = 'community';
            $news->save();
        });
    }
}
