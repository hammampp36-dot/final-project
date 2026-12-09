<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('unverified users are redirected to verification notice on core routes', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->get(route('lands.index'))
        ->assertRedirect(route('verification.notice'));
});

test('unverified users can still access profile page to update email or resend verification', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Alamat email Anda belum diverifikasi.');
});

test('admin email verification and already-verified redirects target admin dashboard', function () {
    $unverifiedAdmin = User::factory()->admin()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $unverifiedAdmin->id, 'hash' => sha1($unverifiedAdmin->email)]
    );

    $this->actingAs($unverifiedAdmin)
        ->get($verificationUrl)
        ->assertRedirect(route('admin.dashboard', absolute: false).'?verified=1');

    $verifiedAdmin = $unverifiedAdmin->fresh();
    expect($verifiedAdmin->hasVerifiedEmail())->toBeTrue();

    $this->actingAs($verifiedAdmin)
        ->get(route('verification.notice'))
        ->assertRedirect(route('admin.dashboard', absolute: false));

    $this->actingAs($verifiedAdmin)
        ->post(route('verification.send'))
        ->assertRedirect(route('admin.dashboard', absolute: false));
});
