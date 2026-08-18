<?php

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = AdminUser::create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => bcrypt('secret-password'),
        'role' => 'owner',
    ]);
});

test('dev-only boost routes are blocked in production', function () {
    config()->set('app.env', 'production');

    $this->get('_boost/browser-logs')->assertNotFound();
});

test('admin login is throttled after repeated failed attempts', function () {
    foreach (range(1, 5) as $_) {
        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);
    }

    $response = $this->post('/admin/login', [
        'email' => 'admin@example.com',
        'password' => 'secret-password',
    ]);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Too many login attempts');
});

test('successful admin login resets the throttle counter', function () {
    $this->post('/admin/login', [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ]);

    $response = $this->post('/admin/login', [
        'email' => 'admin@example.com',
        'password' => 'secret-password',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    expect(RateLimiter::attempts('admin-login:admin@example.com|127.0.0.1'))->toBe(0);
});
