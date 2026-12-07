<?php

declare(strict_types=1);

namespace App\Console\Commands\PipelineServices;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MakeFacecadeClassCommand extends Command
{
    protected $signature = 'services:make-facecade-class {domain : Nama folder domain, misal MasterServices} {name : Nama class Facade, misal ProjectFacade}';

    protected $description = 'Membuat scaffolding class Tier 1 Facade pada app/Services/{domain}/FaceCade/';

    public function handle(): int
    {
        $domain = trim((string) $this->argument('domain'));
        $name = trim((string) $this->argument('name'));
        $dir = app_path("Services/{$domain}/FaceCade");
        $file = "{$dir}/{$name}.php";

        if (File::exists($file)) {
            $this->error("File {$file} sudah ada.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($dir);

        $workerName = str_ends_with($name, 'Facade')
            ? substr($name, 0, -6).'Service'
            : $name.'Service';

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Services\\{$domain}\FaceCade;

use App\Services\\{$domain}\BusinessClass\\{$workerName};
use App\Services\Core\Pattern\InterfaceFaceCade;

class {$name} extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return {$workerName}::class;
    }
}

PHP;

        File::put($file, $stub);
        $this->info("Facade berhasil dibuat: {$file}");

        return self::SUCCESS;
    }
}
