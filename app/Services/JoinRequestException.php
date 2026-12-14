<?php

namespace App\Services;

use RuntimeException;

/**
 * Операция с заявкой на вступление запрещена — сообщение-причина
 * показывается пользователю, изменение не выполняется (п. 6.4).
 */
class JoinRequestException extends RuntimeException
{
}
