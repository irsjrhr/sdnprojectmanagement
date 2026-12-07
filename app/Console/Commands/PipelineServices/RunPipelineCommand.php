<?php

declare(strict_types=1);

namespace App\Console\Commands\PipelineServices;

use App\Services\Core\Process\ProcessAsync;
use App\Services\Core\Process\ProcessSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RunPipelineCommand extends Command
{
    protected $signature = 'services:run-pipeline
        {worker : Nama class atau FQCN Business Worker, misal UserService}
        {method : Nama method bisnis 0-parameter}
        {--payload= : JSON payload DTO}
        {--async : Jalankan via queue background}';

    protected $description = 'Menjalankan Tier 2 Processing Pipeline Runner (ProcessSync / ProcessAsync)';

    protected $aliases = ['services:run-processing', 'services:run-processing-pipeline'];

    public function handle(): int
    {
        $workerInput = trim((string) $this->argument('worker'));
        $method = trim((string) $this->argument('method'));
        $async = (bool) $this->option('async');
        $payloadRaw = $this->option('payload');

        $payload = [];
        if (is_string($payloadRaw) && $payloadRaw !== '') {
            $decoded = json_decode($payloadRaw, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                $this->error('Parameter --payload harus berupa JSON object yang valid.');

                return self::FAILURE;
            }
            $payload = $decoded;
        }

        $fqcn = $this->resolveClass($workerInput, 'BusinessClass');
        if (! $fqcn) {
            $this->error("Business Worker '{$workerInput}' tidak ditemukan.");

            return self::FAILURE;
        }

        $result = $async
            ? ProcessAsync::run($fqcn, $method, $payload)
            : ProcessSync::run($fqcn, $method, $payload);

        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return ($result['success'] ?? false) ? self::SUCCESS : self::FAILURE;
    }

    private function resolveClass(string $input, string $layerFolder): ?string
    {
        if (class_exists($input)) {
            return $input;
        }

        foreach (File::allFiles(app_path('Services')) as $file) {
            if ($file->getFilename() === $input.'.php' && str_contains($file->getPath(), $layerFolder)) {
                $relative = str_replace([app_path(), '/', '.php'], ['App', '\\', ''], $file->getPathname());
                $relative = str_replace('\\\\', '\\', $relative);
                if (class_exists($relative)) {
                    return $relative;
                }
            }
        }

        return null;
    }
}
