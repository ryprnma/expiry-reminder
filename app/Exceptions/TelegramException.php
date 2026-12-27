<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The message is always safe to log or print: it never contains the bot token.
 */
class TelegramException extends RuntimeException {}
