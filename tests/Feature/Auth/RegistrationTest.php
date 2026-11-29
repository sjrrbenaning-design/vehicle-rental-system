<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users register as inactive staff pending administrator activation', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect($user->role)->toBe(User::ROLE_STAFF)
        ->and($user->status)->toBe(User::STATUS_INACTIVE);
});
