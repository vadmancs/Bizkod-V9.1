<?php

namespace App\Actions\Fortify;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Verification\VerificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private readonly VerificationService $verification) {}

    /**
     * Validate and create a newly registered user.
     *
     * A traveller only needs a name, e-mail and password. A guide gives a legal
     * name, username and phone number and has to accept the declaration about
     * the guide licence; that starts the verification process.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        // Visitors can only become a tourist or a guide. Agencies and admins are created by an admin.
        $role = Validator::make($input, ['role' => ['required', Rule::in(UserRole::selfAssignable())]])->validate()['role'];
        $isGuide = $role === UserRole::Guide->value;

        $data = Validator::make($input, [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
            'personalization_consent' => ['sometimes', 'boolean'],
        ] + ($isGuide ? [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash:ascii', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'regex:'.config('verification.phone_pattern')],
            'declaration' => ['accepted'],
            'ministry_consent' => ['sometimes', 'boolean'],
        ] : [
            'name' => ['required', 'string', 'max:255'],
        ]), [
            'phone.regex' => 'Please enter a Serbian phone number like +381641234567.',
            'declaration.accepted' => 'You have to confirm the declaration about your guide licence.',
            'terms.accepted' => 'You have to accept the terms of use.',
        ])->validate();

        // At most five new accounts per hour from one address (slows down fake sign-ups).
        $limitKey = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($limitKey, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many new accounts from this address. Please try again later.']);
        }
        RateLimiter::hit($limitKey, 3600);

        return DB::transaction(function () use ($data, $role, $isGuide) {
            $user = new User([
                'name' => $isGuide ? trim($data['first_name'].' '.$data['last_name']) : $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],   // hashed by the model cast
                'username' => $data['username'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
            $user->role = UserRole::from($role);   // never mass assigned
            $user->personalization_consent = (bool) ($data['personalization_consent'] ?? false);
            $user->save();

            $ip = request()->ip();
            if ($isGuide) {
                $consents = ['guide_declaration', 'terms', ...(($data['ministry_consent'] ?? false) ? ['ministry_consent'] : [])];
                $this->verification->start($user, $consents, $ip);
            } else {
                $this->verification->recordConsent($user, 'terms', $ip);
            }

            return $user;
        });
    }
}
