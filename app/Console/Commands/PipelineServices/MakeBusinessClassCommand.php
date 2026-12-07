<?php

declare(strict_types=1);

namespace App\Console\Commands\PipelineServices;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MakeBusinessClassCommand extends Command
{
    protected $signature = 'services:make-business-class {domain : Nama folder domain, misal MasterServices} {name : Nama class Worker, misal ProjectService}';

    protected $description = 'Membuat scaffolding class Tier 3 Business Worker pada app/Services/{domain}/BusinessClass/';

    public function handle(): int
    {
        $domain = trim((string) $this->argument('domain'));
        $name = trim((string) $this->argument('name'));
        $dir = app_path("Services/{$domain}/BusinessClass");
        $file = "{$dir}/{$name}.php";

        if (File::exists($file)) {
            $this->error("File {$file} sudah ada.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($dir);

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Services\\{$domain}\BusinessClass;

use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class {$name} extends BaseBusinessService
{
    /**
     * @DTO Payload Requirements:
     * - Tambahkan daftar field payload DTO yang dibutuhkan di sini.
     */
    public function handle(): array
    {
        return ResponseContract::success_ok('Berhasil dieksekusi.', \$this->payload());
    }
}

PHP;

        File::put($file, $stub);
        $this->info("Business Worker berhasil dibuat: {$file}");

        return self::SUCCESS;
    }
}
