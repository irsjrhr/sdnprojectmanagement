<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\FaceCade;

use App\Services\Core\Pattern\InterfaceFaceCade;
use App\Services\WorkspaceServices\BusinessClass\SlaService;

class SlaFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return SlaService::class;
    }
}
