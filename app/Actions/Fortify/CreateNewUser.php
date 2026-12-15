<?php

namespace App\Actions\Fortify;

use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\NewProviderPendingApproval;
use App\Notifications\ProviderRegistrationReceived;
use App\Rules\RomanianPhone;
use App\Services\AnafLookupService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // Compare in the stored (E.164) form, so "0722…" and "+40722…" count as the same number.
        $input['phone'] = User::normalizePhone($input['phone'] ?? null) ?? ($input['phone'] ?? null);

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:30', new RomanianPhone, 'unique:users'],
            'password' => $this->passwordRules(),
            'cui' => ['required', 'string', 'max:20', 'unique:provider_profiles,cui'],
            'company_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'county_id' => ['required', 'integer', 'exists:counties,id'],
            'locality_id' => ['required', 'integer', 'exists:localities,id'],
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ], [
            'phone.unique' => 'Există deja un cont cu acest număr de telefon.',
        ])->validate();

        // Authoritative re-check: the client-side lookup is UX only, the CUI
        // must resolve against ANAF again here before an account is created.
        $company = app(AnafLookupService::class)->lookup($input['cui']);

        if (! $company) {
            throw ValidationException::withMessages([
                'cui' => 'Nu am putut valida CUI-ul la ANAF. Verifică-l și încearcă din nou.',
            ]);
        }

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => Hash::make($input['password']),
        ]);

        $user->assignRole('furnizor');

        $profile = ProviderProfile::create([
            'user_id' => $user->id,
            'company_name' => $input['company_name'],
            'cui' => $company['cui'],
            'reg_com' => $company['reg_com'],
            'slug' => Str::slug($input['company_name']).'-'.Str::lower(Str::random(5)),
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $input['address'] ?? $company['address'],
            'county_id' => $input['county_id'],
            'locality_id' => $input['locality_id'],
            'status' => 'pending',
            // The lookup above just succeeded, so this CUI is a real, live-checked company.
            'anaf_verified_at' => now(),
            'anaf_status' => $company['stare_inregistrare'],
        ]);

        $user->notify(new ProviderRegistrationReceived($profile));
        User::role('admin')->get()->each->notify(new NewProviderPendingApproval($profile));

        return $user;
    }
}
