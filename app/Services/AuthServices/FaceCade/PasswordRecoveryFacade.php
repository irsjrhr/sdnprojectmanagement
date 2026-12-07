<?php

declare(strict_types=1);

namespace App\Services\AuthServices\FaceCade;

use App\Services\AuthServices\BusinessClass\PasswordRecoveryService;
use App\Services\Core\Pattern\InterfaceFaceCade;

class PasswordRecoveryFacade extends InterfaceFaceCade
{
    protected static function getBusinessClass(): string
    {
        return PasswordRecoveryService::class;
    }
}
