<?php

use App\Enums\Division;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'division' => Division::Operations->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('registration enforces configured allowed email domains', function () {
    config()->set('helpdesk.allowed_email_domains', ['company.com']);

    $this->post(route('register.store'), [
        'name' => 'Outside User',
        'email' => 'outsider@gmail.com',
        'division' => Division::Operations->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->post(route('register.store'), [
        'name' => 'Company User',
        'email' => 'employee@company.com',
        'division' => Division::Operations->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});
