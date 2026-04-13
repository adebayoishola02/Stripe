<?php

namespace App\Http\Controllers;

use App\Services\StripePaymentService;
use App\Http\Requests\StoreStripePaymentRequest;
use App\Http\Resources\StripePaymentResource;
use App\Http\Resources\StripePaymentResourceCollection;
use Illuminate\Http\JsonResponse;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class StripePaymentController
{
    protected StripePaymentService $service;

    public function __construct(StripePaymentService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        try {

            $filters = $request->only(['page', 'per_page', 'search']);
            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new StripePaymentResourceCollection($records),
                'message' => 'Payments retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve stripe customers', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Process a new payment.
     */
    public function process(StoreStripePaymentRequest $request)
    {
        try {
            $payment = $this->service->processPayment($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new StripePaymentResource($payment),
                'message' => 'Payment processed successfully.'
            ], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e,
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to process Square payment', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data'  => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);   // or 422 for validation-like errors
        }
    }

    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new StripePaymentResource($record),
                'message' => 'Payment info retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve payment info', [
                'uuid'  => $uuid ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
