<?php

namespace App\Services;

use App\Models\StripePayment;
use App\Models\StripeAccount;
use App\Models\StripeCard;
use Ramsey\Uuid\Uuid;
use Illuminate\Support\Facades\DB;
use Stripe\Charge;
use Stripe\PaymentIntent;
use Stripe\Stripe;

class StripePaymentService
{

    /**
     * Get all Stripe paments for the authenticated user (paginated).
     */
    public function getAll($user, array $filters = [])
    {
        $query = StripePayment::where('company_uuid', $user->company_uuid);

        // Search functionality
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('idempotency_key', 'like', "%{$search}%");
            });
        }

        // Sorting
        $orderBy = $filters['order_by'] ?? 'created_at';
        $sort    = $filters['sort'] ?? 'desc';

        $query->orderBy($orderBy, $sort);

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Process payment with Stripe - supports both:
     * 1. Saved Card (Card on File) → send existing payment_method_id + customer_id
     * 2. Direct / One-time Charge → send new payment_method_id from frontend
     */
    public function processPayment(array $data, $user)
    {
        return DB::transaction(function () use ($data, $user) {

            $account = StripeAccount::where('uuid', $data['account_uuid'] ?? null)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->stripe_secret_key)) {
                throw new \Exception('Merchant Stripe account not found or secret key is missing.');
            }

            Stripe::setApiKey($account->stripe_secret_key);

            // For Stripe Connect (if you're using connected accounts)
            $requestOptions = [];
            if (!empty($account->stripe_account_id)) {
                $requestOptions['stripe_account'] = $account->stripe_account_id;
            }

            $idempotencyKey = $data['idempotency_key'] ?? 'stripe_' . Uuid::uuid4()->toString();

            // === Determine payment_method_id (your requested logic) ===
            $payment_method_id = null;
            $customer_profile_uuid = $data['customer_profile_uuid'] ?? null;
            $customer_id = null;
            $used_card_uuid = null;

            if (!empty($data['card_uuid'])) {

                // === CARD ON FILE FLOW ===
                $card = StripeCard::where('company_uuid', $user->company_uuid)
                    ->where('account_uuid', $data['account_uuid'])
                    ->where('customer_profile_uuid', $data['customer_profile_uuid'])
                    ->where('uuid', $data['card_uuid'])
                    ->firstOrFail();

                $payment_method_id = $card->stripe_payment_method_id;   // pm_xxxx from your saved card
                $customer_profile_uuid = $card->customer_profile_uuid ?? $customer_profile_uuid;
                $customer_id = $card->stripe_customer_id; // Use customer_id from saved card if available

                // Optional: You can also store which saved card was used
                $used_card_uuid = $card->uuid;
            } elseif (!empty($data['payment_method_id'])) {
                // === DIRECT / ONE-TIME CHARGE FLOW ===
                $payment_method_id = $data['payment_method_id'];   // pm_xxxx from frontend (Stripe Elements)

            } else {
                throw new \Exception('Either card_uuid or payment_method_id must be provided.');
            }

            if (empty($payment_method_id)) {
                throw new \Exception('Payment method could not be determined.');
            }

            $payment = new StripePayment([
                'uuid'                  => Uuid::uuid4()->toString(),
                'company_uuid'          => $user->company_uuid,
                'created_by_uuid'       => $user->uuid,
                'account_uuid'          => $account->uuid,
                'customer_profile_uuid' => $customer_profile_uuid,
                'payment_method_id'     => $payment_method_id,
                'amount'                => $data['amount'],
                'currency'              => strtoupper($data['currency'] ?? 'USD'),
                'note'                  => $data['note'] ?? null,
                'idempotency_key'       => $idempotencyKey,
                // 'card_uuid'             => $used_card_uuid,
                'status'                => 'pending',
            ]);

            $payment->save();

            $intentData = [
                'amount'               => (int) round($data['amount'] * 100),
                'currency'             => $payment->currency,
                'customer'             => $customer_id,
                'payment_method'       => $payment->payment_method_id,
                'confirm'              => true,
                // 'idempotency_key'      => $idempotencyKey,
                'description'          => $payment->note,
                'metadata'             => [
                    'payment_uuid'     => $payment->uuid,
                    'transaction_id'   => $payment->transaction_id,
                ],
                // Fixed automatic_payment_methods configuration
                'automatic_payment_methods' => [
                    'enabled'       => true,
                    'allow_redirects' => 'never',
                ],
                'capture_method'       => 'automatic',
            ];

            // Optional: Save card for future use (only if customer opted in)
            if (!empty($data['save_card']) && $payment->customer_id) {
                $intentData['setup_future_usage'] = 'off_session';   // or 'on_session'
            }

            $intentData = array_filter($intentData, fn($v) => $v !== null);

            // === IMPORTANT: idempotency_key goes in the SECOND array ===
            $requestOptions['idempotency_key'] = $idempotencyKey;

            try {
                $paymentIntent = PaymentIntent::create($intentData, $requestOptions);

                $payment->stripe_payment_intent_id      = $paymentIntent->id;
                $payment->stripe_charge_id              = $paymentIntent->latest_charge ?? null;
                $payment->status                        = $paymentIntent->status;
                $payment->receipt_url                   = $paymentIntent->charges->data[0]->receipt_url ?? null;
                $payment->raw_response                  = $paymentIntent->toArray();
                $payment->save();

                return $payment;
            } catch (\Stripe\Exception\ApiErrorException $e) {
                $payment->status = 'failed';
                $payment->raw_response = ['error' => $e->getMessage()];
                $payment->save();
                throw new \Exception('Stripe payment failed: ' . $e->getMessage());
            }
        });
    }


    public function findByUuid($user, string $uuid)
    {
        return StripePayment::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }
}
