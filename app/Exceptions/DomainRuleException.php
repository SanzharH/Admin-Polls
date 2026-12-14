<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Нарушение бизнес-правила. Сообщение предназначено для показа пользователю.
 */
class DomainRuleException extends RuntimeException {}
