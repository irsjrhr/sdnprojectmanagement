<?php

declare(strict_types=1);

namespace App\Services\MasterServices\FaceCade;

use App\Services\Core\Pattern\InterfaceFaceCade;
use App\Services\MasterServices\BusinessClass\DashboardService;

class DashboardFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return DashboardService::class;
    }
}
