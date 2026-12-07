<?php

namespace App\Exceptions;

use Exception;

class LdapAuthenticationException extends Exception
{
    protected ?string $adErrorCode;

    public function __construct(string $message, ?string $adErrorCode = null, int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->adErrorCode = $adErrorCode;
    }

    public function getAdErrorCode(): ?string
    {
        return $this->adErrorCode;
    }
}
