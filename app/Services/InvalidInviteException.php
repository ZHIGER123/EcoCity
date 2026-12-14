<?php

namespace App\Services;

use RuntimeException;

/**
 * Приглашение недействительно (просрочено, отозвано, исчерпано или
 * токен неизвестен) — единое сообщение и 404 без раскрытия причины (п. 6.6).
 */
class InvalidInviteException extends RuntimeException
{
}
