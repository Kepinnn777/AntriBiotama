<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $input['username'] = Str::lower((string) ($input['username'] ?? ''));
        $input['email'] = Str::lower((string) ($input['email'] ?? ''));

        Validator::make($input, [
            ...$this->profileRules(),
            'username' => ['required', 'string', 'max:255', Rule::unique(User::class)],
            'nik' => ['required', 'digits:16', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'max:20'],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'nik' => $input['nik'],
            'phone' => $input['phone'],
            'role' => 'pasien',
            'password' => $input['password'],
        ]);
    }
}
