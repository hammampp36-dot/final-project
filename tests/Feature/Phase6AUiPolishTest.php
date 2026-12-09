<?php

use App\Livewire\CropManager;
use App\Livewire\LandManager;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Livewire;

test('lands scan search form stacks vertically on small screens and has accessible back link', function () {
    $farmer = User::factory()->create();

    $response = $this->actingAs($farmer)->get(route('lands.scan'));

    $response->assertOk()
        ->assertSee('flex flex-col sm:flex-row gap-2', false)
        ->assertSee('aria-label="Kembali ke Daftar Lahan"', false)
        ->assertSee('<span aria-hidden="true">📷</span>', false);
});

test('navigation uses lg breakpoint, consistent desktop/mobile menu order, and emerald theme for farmers', function () {
    $farmer = User::factory()->create();

    $farmerHtml = $this->actingAs($farmer)->get(route('dashboard'))->assertOk()->getContent();

    expect($farmerHtml)->toContain('lg:hidden')
        ->toContain('aria-label="Buka menu navigasi"')
        ->toContain('border-emerald-500')
        ->not->toContain('border-indigo-400');

    // Verify identical menu order on desktop and mobile: Jadwal Tanam appears before Kalkulator Tani
    $desktopStart = strpos($farmerHtml, '<!-- Navigation Links -->');
    $mobileStart = strpos($farmerHtml, '<!-- Responsive Mobile Navigation Menu -->');
    $desktopSection = substr($farmerHtml, $desktopStart, $mobileStart - $desktopStart);
    $mobileSection = substr($farmerHtml, $mobileStart);

    expect(strpos($desktopSection, 'Jadwal Tanam'))->toBeLessThan(strpos($desktopSection, 'Kalkulator Tani'));
    expect(strpos($mobileSection, 'Jadwal Tanam'))->toBeLessThan(strpos($mobileSection, 'Kalkulator Tani'));

    // Admin navbar also collapses below lg: (768px safe) and uses indigo accent
    $admin = User::factory()->admin()->create();
    $adminHtml = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($adminHtml)->toContain('hidden lg:space-x-3')
        ->toContain('lg:hidden')
        ->toContain('border-indigo-500');
});

test('admin dashboard card grid and land show header wrap cleanly for small viewports', function () {
    $admin = User::factory()->admin()->create();
    $farmer = User::factory()->create();
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Blok Timur Super Panjang Untuk Pengujian Responsif',
        'area_size' => 1500,
        'location' => 'Desa Sukamaju',
        'qr_code_text' => 'http://localhost/lands/1',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5', false);

    $this->actingAs($farmer)
        ->get(route('lands.show', $land))
        ->assertOk()
        ->assertSee('flex flex-col sm:flex-row sm:items-center justify-between gap-4', false)
        ->assertSee('flex flex-wrap items-center gap-2', false)
        ->assertSee('aria-label="Kembali ke Daftar Lahan"', false);
});

test('application locale is indonesian with carbon isoFormat and indonesian auth, profile, and validation copy', function () {
    expect(app()->getLocale())->toBe('id');
    expect(Carbon::parse('2026-08-17')->isoFormat('dddd, D MMMM Y'))->toBe('Senin, 17 Agustus 2026');

    $farmer = User::factory()->create();
    $unverified = User::factory()->unverified()->create();

    $crop = Crop::create([
        'name' => 'Tomat Lokal Uji',
        'category' => 'Sayuran Buah',
        'estimated_harvest_days' => 60,
    ]);
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Blok Lokal Uji',
        'area_size' => 1000,
        'location' => 'Desa Lembang',
        'qr_code_text' => 'http://localhost/lands/2',
    ]);

    Schedule::create([
        'user_id' => $farmer->id,
        'land_id' => $land->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Pemupukan Susulan',
        'scheduled_date' => '2026-08-17',
        'status' => 'pending',
    ]);

    Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'income',
        'category' => 'Penjualan Panen',
        'amount' => 500000,
        'transaction_date' => '2026-08-17',
    ]);

    // Dashboard renders Indonesian month names via isoFormat
    $this->actingAs($farmer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('17 Agt 2026')
        ->assertSee('17 Agt');

    // Profile, verify-email, forgot-password, reset-password are in Indonesian
    $this->actingAs($farmer)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Informasi Profil')
        ->assertSee('Perbarui Kata Sandi')
        ->assertSee('Hapus Akun')
        ->assertDontSee('Update Password')
        ->assertDontSee('Delete Account');

    $this->actingAs($unverified)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Kirim Ulang Email Verifikasi')
        ->assertDontSee('Resend Verification Email');

    // Negative validation test returns Indonesian validation error from lang/id/validation.php
    $this->actingAs($farmer)
        ->post(route('lands.store'), [
            'name' => '',
            'area_size' => 'bukan-angka',
            'location' => '',
        ])
        ->assertSessionHasErrors(['name', 'area_size', 'location']);

    expect(session('errors')->first('name'))->toContain('wajib diisi');
    expect(session('errors')->first('area_size'))->toContain('harus berupa angka');

    // Switch back to guest for forgot-password, reset-password, and failed login checks
    auth()->logout();

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Kirim Tautan Atur Ulang Sandi')
        ->assertDontSee('Email Password Reset Link');

    $this->get(route('password.reset', ['token' => 'test-token', 'email' => 'farmer@example.com']))
        ->assertOk()
        ->assertSee('Atur Ulang Kata Sandi')
        ->assertDontSee('Reset Password');

    // Negative login test returns Indonesian auth.failed message
    $this->post(route('login'), [
        'email' => $farmer->email,
        'password' => 'salah-sandi',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('tidak sesuai');
});

test('modals and icon-only buttons include dialog semantics, aria-labels, escape handling, focus trap, and focus rings', function () {
    $farmer = User::factory()->create();
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Aksesibilitas',
        'area_size' => 1200,
        'location' => 'Desa Mekarjaya',
        'qr_code_text' => 'http://localhost/lands/3',
    ]);
    $crop = Crop::create([
        'name' => 'Cabai Rawit A11y',
        'category' => 'Sayuran Buah',
        'estimated_harvest_days' => 75,
        'planting_guide' => 'Siram rutin pagi dan sore.',
    ]);

    Schedule::create([
        'user_id' => $farmer->id,
        'land_id' => $land->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Penyiraman Pagi',
        'scheduled_date' => now()->addDay(),
        'status' => 'pending',
    ]);

    // Dashboard icon-only checkbox has aria-label
    $this->actingAs($farmer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('aria-label="Tandai selesai: Penyiraman Pagi"', false);

    // Profile delete-account modal has role="dialog", aria-modal="true", Esc, focus trap & restore
    $this->actingAs($farmer)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('x-on:keydown.escape.window', false)
        ->assertSee('previousFocus', false);

    // LandManager QR modal accessibility
    Livewire::actingAs($farmer)
        ->test(LandManager::class)
        ->call('showQr', $land->id)
        ->assertSeeHtml('role="dialog"')
        ->assertSeeHtml('aria-modal="true"')
        ->assertSeeHtml('aria-label="Tutup modal QR Code"')
        ->assertSeeHtml('x-on:keydown.escape.window="close()"')
        ->assertSeeHtml('previousFocus');

    // CropManager Guide modal accessibility
    Livewire::actingAs($farmer)
        ->test(CropManager::class)
        ->call('viewGuide', $crop->id)
        ->assertSeeHtml('role="dialog"')
        ->assertSeeHtml('aria-modal="true"')
        ->assertSeeHtml('aria-label="Tutup modal panduan"')
        ->assertSeeHtml('x-on:keydown.escape.window="close()"')
        ->assertSeeHtml('previousFocus');

    // Built CSS contains visible focus-visible ring rule
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
    expect($css)->toContain('focus-visible');
});

test('public pages have semantic main landmark, single h1 without skipped heading levels, seo description, and accessible emerald buttons', function () {
    foreach (['home', 'login', 'register', 'password.request'] as $routeName) {
        $html = $this->get(route($routeName))->assertOk()->getContent();

        expect($html)
            ->toContain('<main')
            ->toContain('<meta name="description"')
            ->not->toContain('bg-emerald-600 hover:bg-emerald-700 text-white')
            ->not->toContain('text-white bg-emerald-600');

        expect(substr_count($html, '<h1'))->toBe(1);
    }

    $homeHtml = $this->get(route('home'))->assertOk()->getContent();
    expect($homeHtml)
        ->toContain('<h2')
        ->not->toContain('<h3');

    expect(User::ROLE_USER)->toBe('user');
    expect(User::ROLE_ADMIN)->toBe('admin');
});
