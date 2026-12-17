<?php

declare(strict_types=1);

namespace App\Services\MonitoringServices\FaceCade;

use App\Services\Core\Pattern\InterfaceFaceCade;
use App\Services\MonitoringServices\BusinessClass\MonitoringTrafficService;

class MonitoringTrafficFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return MonitoringTrafficService::class;
    }
}
