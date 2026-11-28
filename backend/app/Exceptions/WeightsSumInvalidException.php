<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

// Active indicator weights no longer sum to 1 (admin edited one weight at a time).
class WeightsSumInvalidException extends Exception
{
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'Bobot indikator belum valid. Hubungi admin.',
            'code' => 'WEIGHTS_SUM_INVALID',
        ], 422);
    }
}
