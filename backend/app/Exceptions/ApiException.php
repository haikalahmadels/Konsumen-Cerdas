<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

// Business-rule error with an API.md §1.5 code, e.g. new ApiException('…', 'PRETEST_REQUIRED', 403).
class ApiException extends Exception
{
    public function __construct(string $message, private string $errorCode, private int $status, private array $extra = [])
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->errorCode, ...$this->extra], $this->status);
    }
}
