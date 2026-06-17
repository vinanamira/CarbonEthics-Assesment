<?php

namespace App\Exceptions;

interface ApiException
{
    public function errorCode(): string;

    public function publicMessage(): string;
}
