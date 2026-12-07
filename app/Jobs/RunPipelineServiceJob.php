<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Core\Process\ProcessSync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunPipelineServiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $businessClass,
        public string $method,
        public array $payload = [],
        public ?string $transactionId = null
    ) {
    }

    public function handle(): void
    {
        ProcessSync::run($this->businessClass, $this->method, $this->payload, $this->transactionId);
    }
}
