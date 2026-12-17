<?php

declare(strict_types=1);

namespace App\Support\Install;

use RuntimeException;

class InstallerException extends RuntimeException
{
    public static function forDatabase(string $message): self
    {
        return new self($message);
    }
}
