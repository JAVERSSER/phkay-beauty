<?php

namespace App\Exceptions;

use RuntimeException;

/** ABA PayWay could not be reached, or gave an answer we cannot trust. */
class PayWayException extends RuntimeException {}
