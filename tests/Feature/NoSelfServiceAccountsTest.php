<?php

use App\Models\User;

it('has no self-registration', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Stranger',
        'email' => 'stranger@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    expect(User::where('email', 'stranger@example.com')->exists())->toBeFalse();
});

it('has no email verification routes', function () {
    $this->actingAs(User::factory()->unverified()->create());

    $this->get('/email/verify')->assertNotFound();
    $this->post('/email/verification-notification')->assertNotFound();
});

it('lets an unverified user use the app, because verification is off', function () {
    $this->actingAs(User::factory()->manager()->unverified()->create())
        ->get(route('manage.home'))
        ->assertOk();
});
