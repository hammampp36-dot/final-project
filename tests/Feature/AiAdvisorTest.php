<?php

use App\Livewire\AiAdvisor;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

test('guest cannot access ai advisor and verified farmer can view farm context page', function () {
    $this->get(route('ai-advisor.index'))
        ->assertRedirect(route('login'));

    $farmer = User::factory()->user()->create();
    Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Cabai Utara',
        'area_size' => '1200',
        'location' => 'Blok A',
        'qr_code_text' => 'AGRI-TEST-AI-001',
    ]);

    $this->actingAs($farmer)
        ->get(route('ai-advisor.index'))
        ->assertOk()
        ->assertSee('Konsultan AI Agronomi Agrismart')
        ->assertSee('Lahan Cabai Utara');
});

test('ai advisor sends farmer database context to gemini and renders recommendation', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('services.gemini.model', 'gemini-3.5-flash-lite');

    Http::preventStrayRequests();
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => '1. Segera selesaikan pemupukan susulan di Lahan Padi Selatan yang terlambat.'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $farmer = User::factory()->user()->create();
    $crop = Crop::create([
        'name' => 'Padi Ciherang',
        'category' => 'Pangan',
        'estimated_harvest_days' => 110,
        'seeds_per_hectare' => 30,
        'seed_unit' => 'Kg',
        'expected_yield_kg_per_hectare' => 6500,
        'yield_unit' => 'Kg Gabah',
        'estimated_price_per_kg' => 6500,
    ]);
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Padi Selatan',
        'area_size' => '2500',
        'location' => 'Desa Sukamaju',
        'qr_code_text' => 'AGRI-TEST-AI-002',
    ]);
    Schedule::create([
        'user_id' => $farmer->id,
        'land_id' => $land->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Pemupukan NPK Susulan',
        'scheduled_date' => today()->subDays(2)->format('Y-m-d'),
        'status' => 'pending',
    ]);

    Livewire::actingAs($farmer)
        ->test(AiAdvisor::class)
        ->set('selectedLandId', $land->id)
        ->call('analyzeFarm')
        ->assertSee('Segera selesaikan pemupukan susulan di Lahan Padi Selatan')
        ->assertSee('Google Gemini');

    Http::assertSent(function (Request $request): bool {
        $payload = $request->data();
        $promptText = (string) data_get($payload, 'contents.0.parts.0.text', '');

        return $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && str_contains($promptText, 'Lahan Padi Selatan')
            && str_contains($promptText, 'Pemupukan NPK Susulan')
            && str_contains($promptText, '[TERLAMBAT]');
    });
});

test('ai advisor prevents cross-tenant land selection from leaking another farmers land', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('services.gemini.model', 'gemini-3.5-flash-lite');

    Http::preventStrayRequests();
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Rekomendasi khusus kebun Anda siap dijalankan.']]]],
            ],
        ], 200),
    ]);

    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();

    Land::create([
        'user_id' => $farmerA->id,
        'name' => 'Lahan Milik Petani A',
        'area_size' => '800',
        'location' => 'Timur',
        'qr_code_text' => 'AGRI-TEST-AI-003',
    ]);
    $secretLandB = Land::create([
        'user_id' => $farmerB->id,
        'name' => 'Lahan Rahasia Petani B',
        'area_size' => '5000',
        'location' => 'Barat',
        'qr_code_text' => 'AGRI-TEST-AI-004',
    ]);

    Livewire::actingAs($farmerA)
        ->test(AiAdvisor::class)
        ->set('selectedLandId', $secretLandB->id)
        ->call('analyzeFarm')
        ->assertSet('selectedLandId', null)
        ->assertSee('Rekomendasi khusus kebun Anda siap dijalankan.');

    Http::assertSent(function (Request $request): bool {
        $promptText = (string) data_get($request->data(), 'contents.0.parts.0.text', '');

        return str_contains($promptText, 'Lahan Milik Petani A')
            && ! str_contains($promptText, 'Lahan Rahasia Petani B');
    });
});

test('ai advisor validates custom question before calling gemini', function () {
    Http::preventStrayRequests();
    Http::fake();

    $farmer = User::factory()->user()->create();

    Livewire::actingAs($farmer)
        ->test(AiAdvisor::class)
        ->set('question', 'Hai')
        ->call('sendMessage')
        ->assertHasErrors(['question' => 'min']);

    Http::assertNothingSent();
});

test('ai advisor falls back gracefully when gemini api fails or is unavailable', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('services.gemini.model', 'gemini-3.5-flash-lite');

    Http::preventStrayRequests();
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'Service unavailable'], 503),
    ]);

    $farmer = User::factory()->user()->create();
    Land::create([
        'user_id' => $farmer->id,
        'name' => 'Kebun Tomat Barat',
        'area_size' => '600',
        'location' => 'Lembah',
        'qr_code_text' => 'AGRI-TEST-AI-005',
    ]);

    Livewire::actingAs($farmer)
        ->test(AiAdvisor::class)
        ->set('question', 'Bagaimana cara meningkatkan hasil tomat saya?')
        ->call('sendMessage')
        ->assertSee('Ringkasan Rekomendasi Kebun Agrismart')
        ->assertSee('Analisis Lokal');
});

test('ai advisor enforces per-user rate limit without calling external api', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    Http::preventStrayRequests();
    Http::fake();

    $farmer = User::factory()->user()->create();
    $key = 'ai-advisor:'.$farmer->id;

    for ($i = 0; $i < 15; $i++) {
        RateLimiter::hit($key, 60);
    }

    Livewire::actingAs($farmer)
        ->test(AiAdvisor::class)
        ->call('analyzeFarm')
        ->assertSee('Terlalu banyak permintaan konsultasi AI');

    Http::assertNothingSent();
    RateLimiter::clear($key);
});
