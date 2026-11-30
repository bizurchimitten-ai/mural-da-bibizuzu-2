<?php

namespace App\Exceptions;

use RuntimeException;

class NumbersUnavailableException extends RuntimeException
{
    /** @param  list<int>  $numbers  números que não estão mais disponíveis */
    public function __construct(public readonly array $numbers, string $message = '')
    {
        parent::__construct($message ?: 'Números indisponíveis: '.implode(', ', $numbers));
    }
}
