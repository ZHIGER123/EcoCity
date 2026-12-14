<?php

namespace App\Services;

use RuntimeException;

/**
 * Пользователь уже состоит в команде — операция не выполняется.
 * Сообщение — Приложение Б («Уже состоит в команде»).
 */
class AlreadyInTeamException extends RuntimeException
{
}
