<?php

namespace App\Services\Foghorn;

use RuntimeException;

/**
 * Foghorn said no, or could not be reached. The message is Foghorn's own
 * explanation (or ours, for connection problems) and is fine to show a person.
 */
class FoghornException extends RuntimeException
{
    public function __construct(string $message, public readonly string $error = 'error', public readonly int $status = 0)
    {
        parent::__construct($message, $status);
    }
}
