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
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
        ->assertHeaderMissing('X-Powered-By');

    $csp = (string) $response->headers->get('Content-Security-Policy');

    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("'unsafe-inline'")
        ->toContain("'unsafe-eval'")
        ->toContain("img-src 'self' data: blob:")
        ->toContain('https://fonts.bunny.net');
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
