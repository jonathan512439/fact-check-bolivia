<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsSource;
use Illuminate\Http\Request;

class SourceController extends Controller
{
    public function index()
    {
        return NewsSource::orderBy('id','desc')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre'        => 'required|string|max:255',
            'tipo'          => 'in:rss,api',
            'url'           => 'required|url',
            'robots_txt_url'=> 'nullable|url',
            'allow_fetch'   => 'boolean',
            'crawl_delay'   => 'integer|min:0',
        ]);
        // Backward-compat: accept robots_url and map it
        if (!$data['robots_txt_url'] ?? false) {
            $alt = $request->input('robots_url');
            if ($alt && filter_var($alt, FILTER_VALIDATE_URL)) {
                $data['robots_txt_url'] = $alt;
            }
        }
        $src = NewsSource::create($data);
        return response()->json($src, 201);
    }
}
