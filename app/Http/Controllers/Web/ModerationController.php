<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Services\ReputationService;
use App\Services\NewsDomainService;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function index(Request $request)
    {
        $q = News::query()->where('status','quarantine')->orderByDesc('id');

        if ($s = $request->query('q')) {
            $q->where(function($qq) use ($s) {
                $qq->where('titulo','like',"%{$s}%")
                   ->orWhere('texto','like',"%{$s}%");
            });
        }

        $news = $q->paginate(12)->withQueryString();
        return view('moderation.index', compact('news'));
    }

    public function show($id)
    {
        $news = News::with(['votes' => function($q){ $q->latest(); }])->findOrFail($id);
        abort_unless($news->status === 'quarantine', 403, 'Solo items en cuarentena');

        // métricas ponderadas (rápidas)
        $wTotal = 0; $wReal = 0;
        foreach ($news->votes as $v) {
            $w = $v->weight_at_vote ?? 0.5;
            $wTotal += $w;
            if ((int)$v->valor === 1) $wReal += $w;
        }
        $eff = $wTotal>0 ? round($wReal/$wTotal,4) : 0;

        return view('moderation.show', compact('news','eff','wTotal'));
    }

    public function decide($id, Request $request, ReputationService $rep, NewsDomainService $domain)
    {
        $data = $request->validate([
            'decision' => ['required','in:real,fake,skip'],
        ]);

        $news = News::findOrFail($id);
        abort_unless(in_array($news->status, ['quarantine','pending'], true), 403);

        if ($data['decision'] === 'skip') {
            return back()->with('ok','Sin cambios.');
        }

        // cierra la noticia y actualiza reputación de votantes
        $rep->settleNewsOutcome($news, $data['decision']);

        // recomputa por consistencia
        $domain->recomputeCountersAndStatus($news->fresh());

        return redirect()->route('mod.index')->with('ok','Caso resuelto.');
    }
}
