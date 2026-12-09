<?php

use App\Models\Land;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('web responses include expected security headers and omit x-powered-by', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()')
        ->assertHeaderMissing('X-Powered-By');

    $csp = (string) $response->headers->get('Content-Security-Policy');

    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("'unsafe-inline'")
        ->toContain("'unsafe-eval'")
        ->toContain("img-src 'self' data: blob:")
        ->toContain('https://fonts.bunny.net')
        ->not->toContain('5173')
        ->not->toContain('5174');
});

test('Strict-Transport-Security header is sent only on secure production requests and omitted locally', function () {
    $originalEnv = app()->environment();

    try {
        app()->detectEnvironment(fn () => 'production');

        $this->get('https://finall-project-asli.test/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $this->get('http://finall-project-asli.test/')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');

        app()->detectEnvironment(fn () => 'local');

        $this->get('https://finall-project-asli.test/')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    } finally {
        app()->detectEnvironment(fn () => $originalEnv);
    }
});

test('local environment CSP permits local Vite dev origins while non-local remains strict', function () {
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn () => 'local');

    try {
        $response = $this->get('/');
        $csp = (string) $response->headers->get('Content-Security-Policy');

        expect($csp)
            ->toContain('http://localhost:5173')
            ->toContain('http://127.0.0.1:5173')
            ->toContain('http://localhost:5174')
            ->toContain('ws://localhost:5173')
            ->not->toContain('[::1]');
    } finally {
        app()->detectEnvironment(fn () => $originalEnv);
    }
});

test('lands show view renders valid qr svg and blocks non-svg injection', function () {
    $farmer = User::factory()->user()->create();
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Uji QR Aman',
        'area_size' => 1200,
        'location' => 'Bandung',
        'qr_code_text' => 'https://agrismart.test/lands/1',
    ]);

    $this->actingAs($farmer)
        ->get(route('lands.show', $land))
        ->assertOk()
        ->assertSee('data:image/svg+xml;base64,', false);

    $unsafeHtml = view('lands.show', [
        'land' => $land,
        'qrCodeSvg' => '<script>alert(1)</script><svg onclick="evil()"><rect width="10" height="10"/></svg>',
    ])->render();

    expect($unsafeHtml)
        ->not->toContain('<script>')
        ->not->toContain('alert(1)')
        ->not->toContain('onclick="evil()"')
        ->toContain('QR Code tidak valid.');
});

test('explicit admin crop and land routes preserve exact names, paths, and middleware', function () {
    $expectedRoutes = [
        'admin.crops.create' => 'admin/crops/create',
        'admin.crops.store' => 'admin/crops',
        'admin.crops.edit' => 'admin/crops/{crop}/edit',
        'admin.crops.update' => 'admin/crops/{crop}',
        'admin.crops.destroy' => 'admin/crops/{crop}',
        'admin.lands.destroy' => 'admin/lands/{land}',
    ];

    foreach ($expectedRoutes as $name => $uri) {
        $route = Route::getRoutes()->getByName($name);

        expect($route)->not->toBeNull();
        expect($route->uri())->toBe($uri);
        expect($route->gatherMiddleware())->toContain('auth', 'verified', 'role:admin');
    }

    $updateMethods = Route::getRoutes()->getByName('admin.crops.update')->methods();
    expect($updateMethods)->toContain('PUT', 'PATCH');
});
