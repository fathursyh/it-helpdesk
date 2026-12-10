<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-toast-notifications', false)
        ->assertSee("Welcome back, {$user->name}!")
        ->assertSee('You have logged in successfully.');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('data-toast-notifications', false);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();

    $this->followingRedirects()
        ->get(route('home'))
        ->assertOk()
        ->assertSee('data-toast-notifications', false)
        ->assertSee('Signed out')
        ->assertSee('You have been logged out successfully.');

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('data-toast-notifications', false);
});

test('json login and logout responses do not flash session toasts', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJson(['two_factor' => false])
        ->assertSessionMissing('toasts');

    $this->actingAs($user)
        ->postJson(route('logout'))
        ->assertNoContent()
        ->assertSessionMissing('toasts');
});
