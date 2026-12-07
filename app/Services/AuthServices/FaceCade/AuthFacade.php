<?php

declare(strict_types=1);

namespace App\Services\AuthServices\FaceCade;

use App\Services\AuthServices\BusinessClass\AuthService;
use App\Services\Core\Pattern\InterfaceFaceCade;

class AuthFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return AuthService::class;
    }
}
