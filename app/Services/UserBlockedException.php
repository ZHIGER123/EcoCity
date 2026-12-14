<?php

namespace App\Services;

use RuntimeException;

/** Блокировка запрещена бизнес-правилом (п. 5.5). */
class UserBlockedException extends RuntimeException
{
}
