<?php

namespace App\Exceptions;

use RuntimeException;

class ClosedMonthException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Este mês está fechado.');
    }
}
