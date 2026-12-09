<?php

use App\Models\Crop;
use App\Models\User;
use Illuminate\Support\Facades\File;

test('vite manifest and production assets exist with compiled tailwind v3 utilities and no duplicate alpine', function () {
    $manifestPath = public_path('build/manifest.json');

    expect(File::exists($manifestPath))->toBeTrue();
    expect(File::exists(public_path('hot')))->toBeFalse();

    $manifest = json_decode(File::get($manifestPath), true);
    expect($manifest)->toHaveKeys(['resources/css/app.css', 'resources/js/app.js']);

    $cssPath = public_path('build/'.$manifest['resources/css/app.css']['file']);
    $jsPath = public_path('build/'.$manifest['resources/js/app.js']['file']);

    expect(File::exists($cssPath))->toBeTrue();
    expect(File::exists($jsPath))->toBeTrue();

    $css = File::get($cssPath);
    expect($css)->toContain('.shadow-sm');
    expect($css)->toContain('.backdrop-blur-sm');
    expect($css)->toContain('.text-\[11px\]');
    expect($css)->toContain('.py-0\.5');
    expect($css)->toContain('has-\[\:checked\]\:border-emerald-600');

    $js = File::get($jsPath);
    expect($js)->not->toContain('Alpine.start');
    expect($js)->not->toContain('window.Alpine');

    $appJs = File::get(resource_path('js/app.js'));
    expect($appJs)->not->toContain('import Alpine');
    expect($appJs)->not->toMatch('/^\s*Alpine\.start\(/m');
});

test('no blade templates contain uncompiled tailwind v4 or invalid utility classes', function () {
    $pattern = '/\b(shadow-2?xs|backdrop-blur-xs|text-2xs|py-0\.2)\b|has-checked:/';
    $offenders = [];

    foreach (File::allFiles(resource_path('views')) as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        if (preg_match($pattern, File::get($file->getPathname()))) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});

test('dashboard renders navigation dropdown and hamburger with livewire bundled alpine', function () {
    $farmer = User::factory()->user()->create();

    $this->actingAs($farmer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('x-data="{ open: false }"', false)
        ->assertSee(config('app.debug') ? 'livewire.js' : 'livewire.min.js', false);
});

test('profile page renders delete-account modal with livewire bundled alpine', function () {
    $farmer = User::factory()->user()->create();

    $this->actingAs($farmer)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('confirm-user-deletion', false)
        ->assertSee('open-modal', false)
        ->assertSee(config('app.debug') ? 'livewire.js' : 'livewire.min.js', false);
});

test('transaction livewire page renders reactive category selector with livewire bundled alpine', function () {
    $farmer = User::factory()->user()->create();

    $this->actingAs($farmer)
        ->get(route('transactions.index', ['create' => 1]))
        ->assertOk()
        ->assertSee('wire:model.live="type"', false)
        ->assertSee('Pembelian Pupuk &amp; Obat', false)
        ->assertSee(config('app.debug') ? 'livewire.js' : 'livewire.min.js', false);
});

test('schedule livewire page renders tailwind v3 has-[:checked] radio crop cards', function () {
    $farmer = User::factory()->user()->create();
    Crop::firstOrCreate(
        ['name' => 'Cabai Merah'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 90, 'planting_guide' => 'Siram rutin']
    );

    $this->actingAs($farmer)
        ->get(route('schedules.index', ['create' => 1]))
        ->assertOk()
        ->assertSee('has-[:checked]:border-emerald-600', false)
        ->assertSee(config('app.debug') ? 'livewire.js' : 'livewire.min.js', false);
});
