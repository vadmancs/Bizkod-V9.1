<?php

namespace App\Actions\Fortify;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            // Visitors can only become a tourist or a guide. Agencies and admins are created by an admin.
            'role' => ['required', Rule::in(UserRole::selfAssignable())],
            'personalization_consent' => ['sometimes', 'boolean'],
        ])->validate();

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],   // hashed by the model cast
        ]);
        $user->role = UserRole::from($data['role']);
        $user->personalization_consent = (bool) ($data['personalization_consent'] ?? false);
        $user->save();

        return $user;
    }
}
