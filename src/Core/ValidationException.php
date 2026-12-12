<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Error con un mensaje pensado para mostrárselo al usuario. */
final class ValidationException extends RuntimeException
{
}
