<?php

declare(strict_types=1);

namespace App\Services\MasterServices\FaceCade;

use App\Services\Core\Pattern\InterfaceFaceCade;
use App\Services\MasterServices\BusinessClass\PermissionModuleService;

class PermissionModuleFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return PermissionModuleService::class;
    }
}
