<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AppSettings;
use Inertia\Testing\AssertableInertia as Assert;

test('registration role selection is enabled by default', function (): void {
    expect(app(AppSettings::class)->allowRegistrationRoleSelection())->toBeTrue();
});

test('admin can view and update registration role selection setting', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Settings')
            ->where('settings.registration_allow_role_selection', true));

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'registration_allow_role_selection' => false,
        ])
        ->assertRedirect(route('admin.settings.edit'));

    expect(app(AppSettings::class)->allowRegistrationRoleSelection())->toBeFalse();
});

test('non-admin cannot access app settings', function (): void {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->get(route('admin.settings.edit'))
        ->assertForbidden();
});

test('register screen exposes role selection when enabled', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('allowRoleSelection', true)
            ->where('roles', [UserRole::Student->value, UserRole::Parent->value]));
});

test('register screen hides role selection when disabled', function (): void {
    app(AppSettings::class)->setAllowRegistrationRoleSelection(false);

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('allowRoleSelection', false)
            ->where('roles', []));
});

test('new users can register as parent when role selection is enabled', function (): void {
    $response = $this->post(route('register.store'), [
        'first_name' => 'Анна',
        'last_name' => 'Родитель',
        'email' => 'parent@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => UserRole::Parent->value,
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'parent@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Parent)
        ->and($user->hasRole(UserRole::Parent->value))->toBeTrue();
});

test('registration rejects admin role even when selection is enabled', function (): void {
    $this->post(route('register.store'), [
        'first_name' => 'Хакер',
        'last_name' => 'Админ',
        'email' => 'hacker@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => UserRole::Admin->value,
    ])->assertSessionHasErrors('role');

    $this->assertGuest();
});

test('registration ignores role and creates student when selection is disabled', function (): void {
    app(AppSettings::class)->setAllowRegistrationRoleSelection(false);

    $this->post(route('register.store'), [
        'first_name' => 'Иван',
        'last_name' => 'Студент',
        'email' => 'student@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => UserRole::Parent->value,
    ])->assertSessionHasErrors('role');

    $this->post(route('register.store'), [
        'first_name' => 'Иван',
        'last_name' => 'Студент',
        'email' => 'student@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'student@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Student)
        ->and($user->hasRole(UserRole::Student->value))->toBeTrue();
});
