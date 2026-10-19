<?php

namespace App\Exceptions;

use RuntimeException;

/** A business rule refused the operation; the message is shown to the user as-is. */
class ReservationException extends RuntimeException
{
}
