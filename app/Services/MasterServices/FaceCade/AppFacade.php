<?php

declare(strict_types=1);

namespace App\Services\MasterServices\FaceCade;

use App\Services\Core\Pattern\InterfaceFaceCade;
use App\Services\MasterServices\BusinessClass\AppService;

class AppFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return AppService::class;
    }
}
