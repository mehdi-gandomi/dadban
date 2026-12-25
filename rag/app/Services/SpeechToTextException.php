<?php

namespace App\Services;

use RuntimeException;

/** Speech-to-text failure with a user-facing Persian message and HTTP status. */
class SpeechToTextException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 503)
    {
        parent::__construct($message);
    }
}
