<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\FaceCade;

use App\Services\Core\Pattern\InterfaceFaceCade;
use App\Services\WorkspaceServices\BusinessClass\TeamService;

class TeamFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return TeamService::class;
    }
}
