<?php

declare(strict_types=1);

namespace App\Services\MasterServices\FaceCade;

use App\Services\Core\Pattern\InterfaceFaceCade;
use App\Services\MasterServices\BusinessClass\ActiveAuthorizationService;

class ActiveAuthorizationFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return ActiveAuthorizationService::class;
    }
}
