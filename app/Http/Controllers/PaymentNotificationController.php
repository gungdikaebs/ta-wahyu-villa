<?php

namespace App\Http\Controllers;

use App\Services\MidtransException;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentNotificationController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        try {
            $payments->handleNotification($request->all());
        } catch (MidtransException) {
            return response()->json(['status' => 'verification_pending'], 503);
        }

        return response()->json(['status' => 'ok']);
    }
}
