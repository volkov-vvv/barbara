<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\AppSettings;
use App\Services\DefaultDictionaryEnrollmentService;
use Illuminate\Support\Facades\Validator;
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
        $allowRoleSelection = app(AppSettings::class)->allowRegistrationRoleSelection();
        $selectableRoles = [UserRole::Student->value, UserRole::Parent->value];

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => $allowRoleSelection
                ? ['required', 'string', Rule::in($selectableRoles)]
                : ['prohibited'],
        ])->validate();

        $role = $allowRoleSelection
            ? UserRole::from((string) $input['role'])
            : UserRole::Student;

        $user = User::create([
            'first_name' => $input['first_name'],
            'last_name' => $input['last_name'],
            'patronymic' => $input['patronymic'] ?? null,
            'phone' => $input['phone'] ?? null,
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => $role,
        ]);

        $user->assignRole($role->value);

        if ($role === UserRole::Student) {
            app(DefaultDictionaryEnrollmentService::class)->enrollStudent($user);
        }

        return $user;
    }
}
