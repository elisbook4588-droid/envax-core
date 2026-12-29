<?php

namespace App\Domains\Warehouse\Application;

use RuntimeException;

final class IdempotencyConflictException extends RuntimeException {}
