<?php

namespace App\Services;

use App\Models\StripeCard;
use App\Models\StripeAccount;
use App\Models\StripeCustomerProfile;
use Stripe\StripeClient;
use Illuminate\Support\Facades\DB;
use Exception;
use Ramsey\Uuid\Uuid;

class StripeCardService
{

    /**
     * Get all account's card for the authenticated user (paginated).
     */
    public function getAll($user, array $filters = [])
    {
        $query = StripeCard::where('company_uuid', $user->company_uuid);

        // Search functionality
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('customer_profile_uuid', 'like', "%{$search}%")
                    ->orWhere('stripe_customer_id', 'like', "%{$search}%")
                    ->orWhere('card_last_four', 'like', "%{$search}%");
            });
        }

        // Sorting
        $orderBy = $filters['order_by'] ?? 'created_at';
        $sort    = $filters['sort'] ?? 'desc';

        $query->orderBy($orderBy, $sort);

        return $query->paginate($filters['per_page'] ?? 15);
    }

    public function findByUuid($user, string $uuid)
    {
        return StripeCard::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function create(array $data, $user)
    {
        return DB::transaction(function () use ($data, $user) {

            // 1. Get the merchant account (you need this for the access token)
            $account = StripeAccount::where('uuid', $data['account_uuid'] ?? null)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->stripe_secret_key || empty($account->stripe_publishable_key))) {
                throw new \Exception('Merchant account not found, secret or publishable key is missing.');
            }

            // 2. Get or create the Square customer profile first
            $customerProfile = StripeCustomerProfile::where('uuid', $data['customer_profile_uuid'])
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$customerProfile) {
                throw new \Exception('Customer profile not found.');
            }

            if (empty($customerProfile->stripe_customer_id)) {
                throw new \Exception('Square customer ID is missing. Please create the customer on Square first.');
            }

            $stripe = new StripeClient($account->stripe_secret_key);

            $paymentMethodId = $data['stripe_payment_method_id'];
            $stripeCustomerId = $customerProfile->stripe_customer_id;
            $isDefault = !empty($data['is_default']);

            // === IMPORTANT: Always attach the PaymentMethod to the Customer ===
            try {
                $stripe->paymentMethods->attach(
                    $paymentMethodId,
                    ['customer' => $stripeCustomerId]
                );
            } catch (\Stripe\Exception\CardException $e) {
                // Handle cases like card already attached or declined
                if (str_contains($e->getMessage(), 'already attached')) {
                    // It's okay, continue
                } else {
                    throw $e;
                }
            } catch (\Exception $e) {
                throw new \Exception('Failed to attach payment method to Stripe customer: ' . $e->getMessage());
            }

            // === Optional: Set as default payment method on the customer ===
            if ($isDefault) {
                $stripe->customers->update($stripeCustomerId, [
                    'invoice_settings' => [
                        'default_payment_method' => $data['stripe_payment_method_id']
                    ]
                ]);

                // If setting this card as default, remove default from other cards of this customer
                StripeCard::where('company_uuid', $user->company_uuid)
                    ->where('account_uuid', $data['account_uuid'])
                    ->where('customer_profile_uuid', $data['customer_profile_uuid'])
                    ->update(['is_default' => false]);
            }

            // === Retrieve fresh card details from Stripe (This is the key change) ===
            $paymentMethod = $stripe->paymentMethods->retrieve($paymentMethodId);

            // Safety check: Ensure it's a card PaymentMethod
            if ($paymentMethod->type !== 'card' || empty($paymentMethod->card)) {
                throw new \Exception('Invalid payment method: not a card.');
            }

            $card = $paymentMethod->card;

            return StripeCard::create([
                'uuid'                     => Uuid::uuid4()->toString(),
                'company_uuid'             => $user->company_uuid,
                'created_by_uuid'          => $user->uuid,
                'account_uuid'             => $data['account_uuid'],
                'customer_profile_uuid'    => $data['customer_profile_uuid'],
                'stripe_customer_id'       => $stripeCustomerId,
                'stripe_payment_method_id' => $paymentMethodId,
                // ←←← Use data from Stripe, not from $data (frontend) ←←←
                'card_brand'               => $card->brand ?? $card->display_brand ?? null,
                'card_last_four'           => $card->last4 ?? null,
                'card_exp_month'           => $card->exp_month ?? null,
                'card_exp_year'            => $card->exp_year ?? null,
                'is_default'               => $isDefault,
            ]);
        });
    }

    public function delete(StripeCard $stripeCard, $user)
    {
        return DB::transaction(function () use ($stripeCard, $user) {

            if ($stripeCard->company_uuid !== $user->company_uuid) {
                throw new Exception('Unauthorized');
            }

            $account = StripeAccount::where('company_uuid', $user->company_uuid)
                ->firstOrFail();

            $stripe = new StripeClient($account->stripe_secret_key);

            // Detach from Stripe (optional but recommended)
            $stripe->paymentMethods->detach($stripeCard->stripe_payment_method_id);

            $stripeCard->delete();

            return true;
        });
    }

    public function setAsDefault(StripeCard $card, $user)
    {
        return DB::transaction(function () use ($card, $user) {

            if ($card->company_uuid !== $user->company_uuid) {
                throw new Exception('Unauthorized');
            }

            $account = StripeAccount::where('company_uuid', $user->company_uuid)
                ->firstOrFail();

            $stripe = new StripeClient($account->stripe_secret_key);

            // 1. Unset ALL cards for this customer profile (including the one we're setting as default)
            StripeCard::where('company_uuid', $user->company_uuid)
                ->where('account_uuid', $card['account_uuid'])
                ->where('customer_profile_uuid', $card['customer_profile_uuid'])
                ->update(['is_default' => false]);

            // 2. Set the specific card as default
            $updated = StripeCard::where('company_uuid', $user->company_uuid)
                ->where('account_uuid', $card['account_uuid'])
                ->where('customer_profile_uuid', $card['customer_profile_uuid'])
                ->where('uuid', $card['uuid'])
                ->update(['is_default' => true]);

            if ($updated === 0) {
                throw new \Exception('Card not found or could not be set as default.');
            }

            // 3. Update on Stripe - This is the most important part
            try {
                $stripe->customers->update(
                    $card->customer_profile_uuid,   // Stripe Customer ID
                    [
                        'invoice_settings' => [
                            'default_payment_method' => $card->stripe_payment_method_id
                        ]
                    ]
                );
            } catch (\Stripe\Exception\ApiErrorException $e) {
                // Optional: Log the error but don't fail the whole transaction if you want to be lenient 
                // You can re-throw if you want strict behavior:
                throw $e;
            }

            // Optional: return the updated card
            return StripeCard::where('uuid', $card['uuid'])
                ->where('company_uuid', $user->company_uuid)
                ->first();
        });
    }
}
