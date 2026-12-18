<?php

namespace App\Actions\Jetstream;

use App\Models\ClientEvent;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

        // The rows cascade with the account; the photo files have to be removed by hand.
        ClientEvent::where('user_id', $user->id)->pluck('id')->each(function (int $id) {
            Storage::disk('local')->deleteDirectory("event-photos/{$id}");
            Storage::disk('public')->deleteDirectory("invitation-photos/{$id}");
        });

        $user->deleteProfilePhoto();
        $user->tokens->each->delete();
        $user->delete();
    }
}
