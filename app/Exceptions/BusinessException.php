<?php

namespace App\Exceptions;

use RuntimeException;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\Debug\ShouldntReport;

class BusinessException extends RuntimeException implements ShouldntReport
{
    protected int $statusCode;

    public function __construct(
        string $message,
        int $statusCode = 422
    ) {
        parent::__construct($message);

        $this->statusCode = $statusCode;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], $this->statusCode);
    }
}