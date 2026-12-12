<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Error que se convierte directamente en una página de error (404, 403...). */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'La página que buscas no existe.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'No tienes permiso para hacer esto.'): self
    {
        return new self(403, $message);
    }
}
