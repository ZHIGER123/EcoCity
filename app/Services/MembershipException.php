<?php

namespace App\Services;

use RuntimeException;

/**
 * Операция с составом команды запрещена — операция не выполняется,
 * причина выводится пользователю (п. 6.5).
 */
class MembershipException extends RuntimeException
{
}
