<?php

namespace App\Exceptions;

use RuntimeException;

/** The login code could not be handed to Telegram. */
class LoginCodeException extends RuntimeException {}
