<?php

namespace App\Services;

use RuntimeException;

/** Заявка не может быть обработана: уже рассмотрена или email занят. */
class ApplicationProcessedException extends RuntimeException
{
}
