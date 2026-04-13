<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStripeAccountRequest;
use App\Http\Requests\UpdateStripeAccountRequest;
use App\Http\Resources\StripeAccountResource;
use App\Http\Resources\StripeAccountResourceCollection;
use App\Services\StripeAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class StripeAccountController
{
    protected $service;

    public function __construct(StripeAccountService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of the Stripe accounts (paginated).
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->only([
                'page',
                'per_page',
                'search',
                'order_by',
                'sort',
            ]);

            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new StripeAccountResourceCollection($records),
                'message' => 'Stripe accounts list retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Stripe accounts list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created Stripe account
     */
    public function store(StoreStripeAccountRequest $request)
    {
        try {
            $record = $this->service->create($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new StripeAccountResource($record),
                'message' => 'Stripe account connected successfully.'
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'stripe_accounts_unique_credential')) {
                return response()->json([
                    'success' => false,
                    'message' => "A Stripe account with this enviroment combination already exists for your company."
                ], 500);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        } catch (Exception $e) {
            Log::error('Failed to create Stripe account', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified Stripe account.
     */
    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new StripeAccountResource($record),
                'message' => 'Stripe account retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stripe account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Stripe account', [
                'uuid'  => $uuid ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified Stripe account.
     */
    public function update(UpdateStripeAccountRequest $request, string $uuid)
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid);
            $updated = $this->service->update($request->validated(), $account);

            return response()->json([
                'success' => true,
                'data'    => new StripeAccountResource($updated),
                'message' => 'Stripe account updated successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stripe account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to update Stripe account', [
                'uuid'  => $uuid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove (disconnect) the specified Stripe account.
     */
    public function destroy(string $uuid)
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->delete($account);

            return response()->json([
                'success' => true,
                'message' => 'Stripe account deleted successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stripe account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to delete Stripe account', [
                'uuid'  => $uuid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
