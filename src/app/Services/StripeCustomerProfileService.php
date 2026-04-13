<?php

namespace App\Services;

use App\Models\StripeAccount;
use App\Models\StripeCustomerProfile;
use Stripe\StripeClient;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class StripeCustomerProfileService
{

    /**
     * Get all Stripe accounts for the authenticated user (paginated).
     */
    public function getAll($user, array $filters = [])
    {
        $query = StripeCustomerProfile::where('company_uuid', $user->company_uuid);

        // Search functionality
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('stripe_customer_id', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Sorting
        $orderBy = $filters['order_by'] ?? 'created_at';
        $sort    = $filters['sort'] ?? 'desc';

        $query->orderBy($orderBy, $sort);

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Find Stripe account by UUID for the current user.
     */
    public function findByUuid($user, string $uuid)
    {
        return StripeCustomerProfile::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }


    public function create(array $data, $user): StripeCustomerProfile
    {
        return DB::transaction(function () use ($data, $user) {

            // 1. Get the merchant account (you need this for the access token)
            $account = StripeAccount::where('uuid', $data['account_uuid'] ?? null)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->stripe_secret_key || empty($account->stripe_publishable_key))) {
                throw new \Exception('Merchant account not found, secret or publishable key is missing.');
            }

            // 2. Prepare customer data for Stripe
            $customerData = [
                'name'     => ($data['first_name'] ?? null) . ' ' . ($data['last_name'] ?? null),
                'email'    => $data['email'] ?? null,
                'phone'    => $data['phone'] ?? null,
                'address'  => [
                    'line1'       => $data['address_line1'] ?? null,
                    'line2'       => $data['address_line2'] ?? null,
                    'city'        => $data['city'] ?? null,
                    'state'       => $data['state'] ?? null,
                    'postal_code' => $data['postal_code'] ?? null,
                    'country'     => $data['country'] ?? 'US',
                ],
            ];

            // Clean up null values (Stripe prefers omitting null keys)
            $customerData = array_filter($customerData, fn($value) => $value !== null);
            if (isset($customerData['address'])) {
                $customerData['address'] = array_filter($customerData['address'], fn($value) => $value !== null);
            }

            // 3. If this is a Connect account, pass the connected account ID
            $opts = $account->stripe_account_id ? ['stripe_account' => $account->stripe_account_id] : [];

            try {

                // 4. Create customer on Stripe
                $stripeClient  = new StripeClient($account->stripe_secret_key);
                $stripeCustomer = $stripeClient->customers->create($customerData, $opts);

                // 5. Save locally
                $localStripeProfile = StripeCustomerProfile::create([
                    'uuid'                => Uuid::uuid4()->toString(),
                    'company_uuid'        => $user->company_uuid,
                    'created_by_uuid'     => $user->uuid,
                    'account_uuid'        => $account->uuid,
                    'stripe_customer_id'  => $stripeCustomer->id,
                    'first_name'          => $data['first_name'],
                    'last_name'           => $data['last_name'],
                    'email'               => $stripeCustomer->email,
                    'phone'               => $stripeCustomer->phone,
                    'address_line1'       => $stripeCustomer->address?->line1,
                    'address_line2'       => $stripeCustomer->address?->line2,
                    'city'                => $stripeCustomer->address?->city,
                    'state'               => $stripeCustomer->address?->state,
                    'postal_code'         => $stripeCustomer->address?->postal_code,
                    'country'             => $stripeCustomer->address?->country,
                    'metadata'            => $stripeCustomer->metadata?->toArray() ?? [],
                    'status'              => 'active',
                ]);

                return $localStripeProfile;
            } catch (\Stripe\Exception\ApiErrorException $e) {
                throw new \Exception('Stripe API error: ' . $e->getMessage());
            } catch (\Exception $e) {
                throw $e;
            }
        });
    }

    public function update(array $data, $customer, $user): StripeCustomerProfile
    {

        // 1. Get the merchant account (you need this for the access token)
        $account = StripeAccount::where('uuid', $customer['account_uuid'] ?? null)
            ->where('company_uuid', $user->company_uuid)
            ->first();

        if (!$account || empty($account->stripe_secret_key || empty($account->stripe_publishable_key))) {
            throw new \Exception('Merchant account not found, secret or publishable key is missing.');
        }

        $updateData = array_filter([
            'name'     => ($data['first_name'] ?? null) . ' ' . ($data['last_name'] ?? null),
            'email'    => $data['email'] ?? null,
            'phone'    => $data['phone'] ?? null,
            'address'  => [
                'line1'       => $data['address_line1'] ?? null,
                'line2'       => $data['address_line2'] ?? null,
                'city'        => $data['city'] ?? null,
                'state'       => $data['state'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'country'     => $data['country'] ?? 'US',
            ],
        ]);

        $opts = $customer->stripe_account_id ? ['stripe_account' => $customer->stripe_account_id] : [];

        $stripeClient  = new StripeClient($account->stripe_secret_key);
        $stripeClient->customers->update($customer->stripe_customer_id, $updateData, $opts);

        $customer->update($data);
        return $customer->fresh();
    }

    public function deleteXXX(array $customer, $user)
    {
        return DB::transaction(function () use ($customer, $user) {

            // 1. Get the merchant account (you need this for the access token)
            $account = StripeAccount::where('uuid', $customer['account_uuid'] ?? null)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->stripe_secret_key || empty($account->stripe_publishable_key))) {
                throw new \Exception('Merchant account not found, secret or publishable key is missing.');
            }

            if (empty($customerProfile->square_customer_id)) {
                throw new \Exception('Square customer ID is missing. Please create the customer on Square first.');
            }

            try {
            } catch (\Exception $e) {
                throw new \Exception('Failed to delete customer on Square: ' . $e->getMessage());
            } catch (\Exception $e) {
                throw $e;
            }
        });
    }

    public function delete(StripeCustomerProfile $customer, $user)
    {
        return DB::transaction(function () use ($customer, $user) {

            // 1. Get the merchant Stripe account
            $account = StripeAccount::where('uuid', $customer['account_uuid'] ?? null)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->stripe_secret_key)) {
                throw new Exception('Merchant account not found or Stripe secret key is missing.');
            }

            // 2. Get the Stripe customer ID from the passed data
            $stripeCustomerId = $customer['stripe_customer_id'] ?? null;

            if (empty($stripeCustomerId)) {
                throw new Exception('Stripe customer ID is missing. Cannot delete customer.');
            }

            try {

                // Initialize Stripe client with the merchant's secret key
                $stripeClient = new StripeClient($account->stripe_secret_key);

                // 3. Delete customer on Stripe
                $stripeClient->customers->delete($stripeCustomerId);

                // 4. Delete locally
                // Example A: If you have a separate CustomerProfile model
                if (isset($customer['uuid'])) {
                    StripeCustomerProfile::where('uuid', $customer['uuid'])
                        ->where('company_uuid', $user->company_uuid)
                        ->delete();
                }
            } catch (\Stripe\Exception\ApiErrorException $e) {
                // Stripe-specific errors (e.g., customer not found, permission issue)
                throw new Exception('Failed to delete customer on Stripe: ' . $e->getMessage());
            } catch (Exception $e) {
                throw new Exception('An error occurred while deleting the customer: ' . $e->getMessage());
            }

            // If we reach here, both Stripe and local deletion succeeded
            return true; // or return the deleted record if needed
        });
    }
}
