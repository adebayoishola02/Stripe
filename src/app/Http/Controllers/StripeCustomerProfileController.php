<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStripeCustomerProfileRequest;
use App\Http\Requests\UpdateStripeCustomerProfileRequest;
use App\Http\Resources\StripeCustomerProfileResource;
use App\Http\Resources\StripeCustomerProfileResourceCollection;
use App\Services\StripeAccountService;
use App\Services\StripeCustomerProfileService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class StripeCustomerProfileController
{
    protected $service;
    protected $accountService;

    public function __construct(StripeCustomerProfileService $service, StripeAccountService $accountService)
    {
        $this->service = $service;
        $this->accountService = $accountService;
    }

    public function index(Request $request)
    {
        try {

            $filters = $request->only(['page', 'per_page', 'search']);
            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new StripeCustomerProfileResourceCollection($records),
                'message' => 'Customer profiles retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve stripe customers', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreStripeCustomerProfileRequest $request)
    {

        try {

            $customer = $this->service->create($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new StripeCustomerProfileResource($customer),
                'message' => 'Customer profile saved successfully.'
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'squareup_profile_unique_credential')) {
                return response()->json([
                    'success' => false,
                    'message' => "A SquareUp customer profile with this account_uuid and square_reference_id combination already exists for your company."
                ], 500);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        } catch (Exception $e) {
            Log::error('Failed to save square customer', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateStripeCustomerProfileRequest $request, string $uuid)
    {
        try {

            $customer = $this->service->findByUuid(Auth::user(), $uuid);
            $updated = $this->service->update($request->validated(), $customer, Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new StripeCustomerProfileResource($updated),
                'message' => 'Customer profile updated successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Customer not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to update square customer', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new StripeCustomerProfileResource($record),
                'message' => 'Square customer profile retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Square customer profile not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Square customer profile', [
                'uuid'  => $uuid ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(string $uuid)
    {
        try {

            $customer = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->delete($customer, Auth::user());

            return response()->json([
                'success' => true,
                'message' => 'Customer profile removed successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Customer not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to delete stripe customer', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
