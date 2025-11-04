<?php

namespace App\Jobs;

use App\Models\NewsSource;
use App\Services\IngestService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class IngestSourceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $sourceId, public int $limit) {}

    public function handle(IngestService $ingest): void
    {
        $ingest->runForSources([$this->sourceId], $this->limit);
    }
}

