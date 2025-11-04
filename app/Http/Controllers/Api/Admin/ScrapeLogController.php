<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScrapeLog;

class ScrapeLogController extends Controller
{
    public function index()
    {
        return ScrapeLog::orderByDesc('id')->limit(50)->get();
    }
}
