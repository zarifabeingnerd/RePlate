<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a business rule blocks an action (e.g. claiming expired food,
 * exceeding capacity, wrong OTP). The message is safe to show to users.
 * Rendered globally: JSON 422 for API/AJAX, otherwise redirect back with
 * an error flash (see bootstrap/app.php).
 */
class DomainRuleException extends RuntimeException {}
