<?php

namespace App\Exceptions;

use RuntimeException;

/** A page could not be fetched or read. The message is safe to show to the admin. */
class PageFetchException extends RuntimeException
{
    /** @param  int|null  $status  the HTTP status when the site answered with an error (e.g. 403 for "blocks bots") */
    public function __construct(string $message, public readonly ?int $status = null)
    {
        parent::__construct($message);
    }
}
