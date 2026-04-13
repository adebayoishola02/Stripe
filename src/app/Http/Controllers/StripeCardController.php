<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStripeCardRequest;
use App\Http\Requests\UpdateStripeCardRequest;
use App\Http\Resources\StripeCardResource;
use App\Http\Resources\StripeCardResourceCollection;
use App\Models\StripeAccount;
use App\Models\StripeCard;
use App\Services\StripeCardService;
use App\Services\StripeCustomerProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Stripe\SetupIntent;
use Stripe\Stripe;

class StripeCardController
{
    protected $service;
    protected $customerService;

    public function __construct(StripeCardService $service, StripeCustomerProfileService $customerService)
    {
        $this->service = $service;
        $this->customerService = $customerService;
    }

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
                'data'    => new StripeCardResourceCollection($records),
                'message' => 'Stripe cards list retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(StoreStripeCardRequest $request): JsonResponse
    {
        $card = $this->service->create($request->validated(), Auth::user());

        return response()->json([
            'message' => 'Card saved successfully',
            'data' => new StripeCardResource($card)
        ], 201);
    }

    public function update(UpdateStripeCardRequest $request, StripeCard $stripeCard): JsonResponse
    {
        $stripeCard->update($request->validated());

        return response()->json([
            'message' => 'Card updated',
            'data' => new StripeCardResource($stripeCard)
        ]);
    }

    public function destroy(StripeCard $stripeCard): JsonResponse
    {
        $this->service->delete($stripeCard, Auth::user());

        return response()->json(['message' => 'Card deleted successfully']);
    }

    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new StripeCardResource($record),
                'message' => 'Stripe card retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stripe card not found.',
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function createIntent(string $customer_profile_uuid)
    {

        $customer = $this->customerService->findByUuid(Auth::user(), $customer_profile_uuid);
        $customerId = $customer->stripe_customer_id;
        $account_uuid = $customer->account_uuid;

        // 1. Get the merchant account (you need this for the access token)
        $account = StripeAccount::where('uuid', $account_uuid ?? null)
            ->where('company_uuid', Auth::user()->company_uuid)
            ->first();

        if (!$account || empty($account->stripe_secret_key || empty($account->stripe_publishable_key))) {
            throw new \Exception('Merchant account not found, secret or publishable key is missing.');
        }

        Stripe::setApiKey($account->stripe_secret_key);

        try {

            $setupIntent = SetupIntent::create([
                'customer'             => $customerId,
                'payment_method_types' => ['card'],
                'usage'                => 'off_session',   // Important for future off-session charges
                // You can add more options if needed:
                // 'metadata' => ['user_id' => auth()->id() ?? 'guest'],
            ]);

            return response()->json([
                'clientSecret' => $setupIntent->client_secret,
                'setup_intent_id' => $setupIntent->id,   // optional but useful
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An unexpected error occurred.'
            ], 500);
        }
    }

    public function set_as_default(string $uuid)
    {
        try {
            $card = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->setAsDefault($card, Auth::user());

            return response()->json([
                'success' => true,
                'message' => 'Card successfully set as default.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Card not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
