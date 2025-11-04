<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use GuzzleHttp\Client;

class HealthController extends Controller
{
    public function index()
    {
        $dbOk = false; $mlOk = null; $mlStatus = null;
        try {
            DB::select('select 1');
            $dbOk = true;
        } catch (\Throwable $e) {
            $dbOk = false;
        }

        $mlUrl = rtrim(config('services.ml.url', env('ML_SERVICE_URL', '')), '/');
        if ($mlUrl) {
            try {
                $cli = new Client(['timeout'=>3,'connect_timeout'=>2,'http_errors'=>false]);
                $res = $cli->get($mlUrl.'/health');
                $mlStatus = $res->getStatusCode();
                $mlOk = ($mlStatus === 200);
            } catch (\Throwable $e) {
                $mlOk = false; $mlStatus = null;
            }
        }

        return response()->json([
            'app' => 'ok',
            'db' => $dbOk ? 'ok' : 'fail',
            'ml' => $mlOk,
            'ml_status' => $mlStatus,
            'time' => now()->toISOString(),
        ], 200);
    }
}

