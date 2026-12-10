<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Division;
use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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
        $rules = [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ];

        /** @var list<string> $allowedDomains */
        $allowedDomains = config('helpdesk.allowed_email_domains', []);

        if ($allowedDomains !== []) {
            $rules['email'][] = function (string $attribute, mixed $value, Closure $fail) use ($allowedDomains): void {
                $domain = Str::lower(Str::after((string) $value, '@'));

                if (! in_array($domain, $allowedDomains, true)) {
                    $fail(__('Registration is restricted to authorized company email domains.'));
                }
            };
        }

        Validator::make($input, $rules)->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => UserRole::Employee,
            'division' => $input['division'] ?? Division::Other->value,
        ]);
    }
}
