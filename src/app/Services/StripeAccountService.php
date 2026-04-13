<?php

namespace App\Services;

use App\Models\StripeAccount;
use Illuminate\Support\Facades\DB;

class StripeAccountService
{
    /**
     * Get all Stripe accounts for the authenticated user (paginated).
     */
    public function getAll($user, array $filters = [])
    {
        $query = StripeAccount::where('company_uuid', $user->company_uuid);

        // Search functionality
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('stripe_publishable_key', 'like', "%{$search}%")
                    ->orWhere('stripe_secret_key', 'like', "%{$search}%");
            });
        }

        // Sorting
        $orderBy = $filters['order_by'] ?? 'created_at';
        $sort    = $filters['sort'] ?? 'desc';

        $query->orderBy($orderBy, $sort);

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Create a new Stripe account (usually called from OAuth callback).
     *
     * @param array $data Validated data from OAuth callback
     * @param \App\Models\User $user Authenticated user
     * @return StripeAccount
     */
    public function create(array $data, $user)
    {
        return DB::transaction(function () use ($data, $user) {

            $account = new StripeAccount();
            $account->company_uuid              = $user->company_uuid;
            $account->created_by_uuid           = $user->uuid;
            $account->stripe_secret_key         = $data['stripe_secret_key'];
            $account->stripe_publishable_key    = $data['stripe_publishable_key'];
            $account->environment               = $data['environment'] ?? 'sandbox';
            $account->status                    = $data['status'] ?? 'active';
            $account->save();

            return $account;
        });
    }

    /**
     * Find Stripe account by UUID for the current user.
     */
    public function findByUuid($user, string $uuid)
    {
        return StripeAccount::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    /**
     * Update Stripe account (mainly for status, location_id, etc.).
     */
    public function update(array $data, StripeAccount $account)
    {
        return DB::transaction(function () use ($data, $account) {

            // Only allow these exact fields (matches your Update request rules) 
            $allowedFields = [
                'stripe_secret_key'     => $data['stripe_secret_key'] ?? $account->stripe_secret_key,
                'stripe_publishable_key'    => $data['stripe_publishable_key'] ?? $account->stripe_publishable_key,
                'environment'           => $data['environment'] ?? $account->environment,
                'status'                => $data['status']        ?? $account->status,
            ];
            $account->update($allowedFields);

            return $account->fresh();
        });
    }

    /**
     * Delete (Disconnect) Stripe account.
     */
    public function delete(StripeAccount $account)
    {
        return DB::transaction(fn() => $account->delete());
    }
}
