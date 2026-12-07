<?php

declare(strict_types=1);

namespace App\Console\Commands\PipelineServices;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RunFacecadeCommand extends Command
{
    protected $signature = 'services:run-facecade
        {facade : Nama class atau FQCN Facade, misal UserFacade}
        {method : Nama method yang akan dieksekusi}
        {--payload= : JSON payload DTO}
        {--async : Jalankan via queue background}';

    protected $description = 'Menjalankan Tier 1 Facade Pipeline secara resmi melalui CLI';

    public function handle(): int
    {
        $facadeInput = trim((string) $this->argument('facade'));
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

        $fqcn = $this->resolveClass($facadeInput, 'FaceCade');
        if (! $fqcn) {
            $this->error("Facade class '{$facadeInput}' tidak ditemukan.");

            return self::FAILURE;
        }

        $result = $fqcn::execute($method, $payload, $async);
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
