<?php

namespace App\Exceptions;

use RuntimeException;

/** The text message could not be handed to the SMS service. */
class SmsException extends RuntimeException {}
