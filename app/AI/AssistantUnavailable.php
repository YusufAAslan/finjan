<?php

namespace App\AI;

use RuntimeException;

/**
 * The assistant could not answer (API error, refusal, malformed output).
 * The message is for logs only and is never shown to customers.
 */
class AssistantUnavailable extends RuntimeException {}
