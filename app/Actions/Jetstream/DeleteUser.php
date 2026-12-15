<?php

namespace App\Actions\Jetstream;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    /**
     * Delete the given user. Providers are only disabled: their invoices and history must be kept.
     */
    public function delete(User $user): void
    {
        if ($profile = $user->providerProfile) {
            DB::transaction(function () use ($user, $profile) {
                $profile->update([
                    'status' => 'suspended',
                    'suspension_reason' => ProviderProfile::CLOSED_BY_OWNER,
                    'suspended_at' => now(),
                ]);
                $user->forceFill(['status' => false])->save();
                $user->tokens->each->delete();
            });

            return;
        }

        $user->deleteProfilePhoto();
        $user->tokens->each->delete();
        $user->delete();
    }
}
