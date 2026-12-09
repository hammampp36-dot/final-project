<?php

use App\Livewire\FarmCalculator;
use App\Livewire\FarmerSearch;
use App\Livewire\HarvestManager;
use App\Livewire\ScheduleManager;
use App\Livewire\TransactionManager;
use App\Models\Crop;
use App\Models\Harvest;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ScheduleDueReminder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// =========================================================================
// MF-07: Admin suspend/activate farmer, edit profile, inactive login block
// =========================================================================

test('mf-07 admin can suspend, reactivate, and edit farmer profile while suspended users cannot log in or browse', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $farmer = User::factory()->user()->create([
        'name' => 'Petani Awal',
        'email' => 'petani.awal@example.com',
        'is_active' => true,
    ]);

    // Admin suspends farmer via route
    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $farmer))
        ->assertRedirect();

    expect($farmer->fresh()->isActive())->toBeFalse();

    // Suspended farmer cannot log in and existing session state is invalidated
    auth()->logout();
    $this->withSession(['stale_login_marker' => true])
        ->post('/login', [
            'email' => $farmer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(session()->has('stale_login_marker'))->toBeFalse();
    expect(session('errors')->first('email'))->toContain('dinonaktifkan');

    // Suspended authenticated session is immediately logged out by EnsureUserIsActive middleware
    $this->actingAs($farmer->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));
    $this->assertGuest();

    // Admin reactivates farmer via Livewire FarmerSearch
    Livewire::actingAs($admin)
        ->test(FarmerSearch::class)
        ->call('toggleActive', $farmer->id);

    expect($farmer->fresh()->isActive())->toBeTrue();

    // Admin edits farmer profile
    $this->actingAs($admin)
        ->put(route('admin.users.update', $farmer), [
            'name' => 'Petani Diperbarui',
            'email' => 'petani.baru@example.com',
        ])
        ->assertRedirect(route('admin.users.show', $farmer));

    $farmer->refresh();
    expect($farmer->name)->toBe('Petani Diperbarui');
    expect($farmer->email)->toBe('petani.baru@example.com');
    expect($farmer->email_verified_at)->toBeNull();

    // Reactivated farmer can now log in again
    auth()->logout();
    $this->post('/login', [
        'email' => 'petani.baru@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($farmer);

    // Negative: admin cannot view, suspend, or edit another admin (403)
    $this->actingAs($admin)
        ->get(route('admin.users.show', $otherAdmin))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $otherAdmin))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $otherAdmin), [
            'name' => 'Hacked Admin',
            'email' => 'hacked@example.com',
        ])
        ->assertForbidden();

    // Negative: verified farmer cannot suspend or edit another farmer (403)
    $farmer->forceFill(['email_verified_at' => now()])->save();
    $this->actingAs($farmer)
        ->patch(route('admin.users.toggle-active', $farmer))
        ->assertForbidden();
});

// =========================================================================
// MF-06: Dashboard due-today/overdue banner & scheduled reminder command
// =========================================================================

test('mf-06 dashboard displays due-today and overdue alert banner and reminder command notifies active farmers only', function () {
    Notification::fake();

    $activeFarmer = User::factory()->user()->create(['is_active' => true]);
    $futureOnlyFarmer = User::factory()->user()->create(['is_active' => true]);
    $suspendedFarmer = User::factory()->user()->suspended()->create();

    Schedule::create([
        'user_id' => $activeFarmer->id,
        'activity_name' => 'Pemupukan Susulan Overdue',
        'scheduled_date' => now()->subDays(2)->format('Y-m-d'),
        'status' => 'pending',
    ]);
    Schedule::create([
        'user_id' => $activeFarmer->id,
        'activity_name' => 'Penyiraman Hari Ini',
        'scheduled_date' => now()->format('Y-m-d'),
        'status' => 'pending',
    ]);
    Schedule::create([
        'user_id' => $futureOnlyFarmer->id,
        'activity_name' => 'Panen Minggu Depan',
        'scheduled_date' => now()->addDays(7)->format('Y-m-d'),
        'status' => 'pending',
    ]);
    Schedule::create([
        'user_id' => $suspendedFarmer->id,
        'activity_name' => 'Jadwal Petani Ditangguhkan',
        'scheduled_date' => now()->format('Y-m-d'),
        'status' => 'pending',
    ]);

    // Active farmer sees due/overdue banner on dashboard
    $this->actingAs($activeFarmer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Pengingat Agenda Perawatan Lahan')
        ->assertSee('Tinjau Terlambat (1)')
        ->assertSee('Jadwal Hari Ini (1)');

    // Farmer with only future schedules sees no alert banner
    $this->actingAs($futureOnlyFarmer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Pengingat Agenda Perawatan Lahan');

    // Run scheduled artisan command
    $this->artisan('agrismart:send-schedule-reminders')
        ->assertSuccessful();

    Notification::assertSentTo($activeFarmer, ScheduleDueReminder::class, function (ScheduleDueReminder $notification) {
        return $notification->dueTodaySchedules->count() === 1
            && $notification->overdueSchedules->count() === 1;
    });
    Notification::assertNotSentTo($futureOnlyFarmer, ScheduleDueReminder::class);
    Notification::assertNotSentTo($suspendedFarmer, ScheduleDueReminder::class);
});

// =========================================================================
// MF-05: Finance date range / month filter & income-vs-expense chart
// =========================================================================

test('mf-05 finance page filters by month and date range and renders income vs expense chart', function () {
    $farmer = User::factory()->user()->create();

    Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 2000000,
        'transaction_date' => '2026-10-15',
        'description' => 'Panen Oktober',
    ]);
    Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'expense',
        'category' => 'Pembelian Pupuk & Obat',
        'amount' => 500000,
        'transaction_date' => '2026-11-10',
        'description' => 'Pupuk November',
    ]);

    // Filter by month 2026-10 shows only October income
    Livewire::actingAs($farmer)
        ->test(TransactionManager::class)
        ->set('filterMonth', '2026-10')
        ->assertSee('Panen Oktober')
        ->assertDontSee('Pupuk November')
        ->assertSee('Grafik Pemasukan vs Pengeluaran')
        ->assertViewHas('totalIncome', 2000000.0)
        ->assertViewHas('totalExpense', 0.0);

    // Filter by date range 2026-11-01 to 2026-11-30 shows only November expense
    Livewire::actingAs($farmer)
        ->test(TransactionManager::class)
        ->set('dateFrom', '2026-11-01')
        ->set('dateTo', '2026-11-30')
        ->assertSee('Pupuk November')
        ->assertDontSee('Panen Oktober')
        ->assertViewHas('totalIncome', 0.0)
        ->assertViewHas('totalExpense', 500000.0);
});

// =========================================================================
// MF-10: Shortcut to create transaction from calculator & harvest schedule
// =========================================================================

test('mf-10 calculator and harvest schedules provide transaction shortcuts that pre-fill transaction manager safely', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $crop = Crop::create([
        'name' => 'Tomat Shortcut Kas',
        'category' => 'Sayuran Buah',
        'estimated_harvest_days' => 75,
        'seeds_per_hectare' => 20000,
        'seed_unit' => 'Batang',
        'expected_yield_kg_per_hectare' => 25000,
        'yield_unit' => 'Kg Buah',
        'estimated_price_per_kg' => 10000,
    ]);

    Schedule::create([
        'user_id' => $farmer->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Estimasi Panen Raya Tomat Shortcut Kas (Hari ke-75)',
        'scheduled_date' => now()->format('Y-m-d'),
        'status' => 'pending',
    ]);

    Livewire::actingAs($farmer)
        ->test(FarmCalculator::class, ['cropId' => $crop->id, 'area' => 1000])
        ->assertSee('+ Catat Estimasi ke Buku Kas');

    Livewire::actingAs($farmer)
        ->test(ScheduleManager::class)
        ->assertSee('+ Catat Kas Panen');

    // Valid pre-fill query opens and populates TransactionManager
    Livewire::actingAs($farmer)
        ->withQueryParams([
            'create' => 1,
            'type' => 'income',
            'category' => 'Penjualan Hasil Panen',
            'amount' => '25000000',
            'description' => 'Estimasi panen Tomat',
        ])
        ->test(TransactionManager::class)
        ->assertSet('showForm', true)
        ->assertSet('type', 'income')
        ->assertSet('category', 'Penjualan Hasil Panen')
        ->assertSet('amount', 25000000.0)
        ->assertSet('description', 'Estimasi panen Tomat');

    // Negative: invalid category & negative amount are ignored; admin never opens create form
    Livewire::actingAs($farmer)
        ->withQueryParams([
            'create' => 1,
            'type' => 'income',
            'category' => 'Kategori Tidak Valid',
            'amount' => '-500',
        ])
        ->test(TransactionManager::class)
        ->assertSet('category', config('agrismart.transaction_categories.income.0'))
        ->assertSet('amount', null);

    Livewire::actingAs($admin)
        ->withQueryParams(['create' => 1])
        ->test(TransactionManager::class, ['isAdmin' => true])
        ->assertSet('showForm', false);
});

// =========================================================================
// MF-08: Record actual harvest yield per land/cycle
// =========================================================================

test('mf-08 farmer can record, edit, and delete actual harvest yields with ownership guards', function () {
    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $crop = Crop::create([
        'name' => 'Cabai Merah Panen',
        'category' => 'Sayuran Buah',
        'estimated_harvest_days' => 90,
    ]);
    $landA = Land::create([
        'user_id' => $farmerA->id,
        'name' => 'Blok Panen A',
        'area_size' => 1000,
        'location' => 'Lembang',
        'qr_code_text' => 'http://localhost/lands/501',
    ]);
    $landB = Land::create([
        'user_id' => $farmerB->id,
        'name' => 'Blok Panen B',
        'area_size' => 800,
        'location' => 'Garut',
        'qr_code_text' => 'http://localhost/lands/502',
    ]);

    // Farmer A records actual harvest yield
    Livewire::actingAs($farmerA)
        ->test(HarvestManager::class)
        ->set('land_id', $landA->id)
        ->set('crop_id', $crop->id)
        ->set('harvest_date', '2026-12-01')
        ->set('actual_yield_kg', 450.5)
        ->set('yield_unit', 'Kg Buah')
        ->set('selling_price_per_kg', 20000)
        ->set('notes', 'Panen siklus 1 Grade A')
        ->call('saveHarvest')
        ->assertHasNoErrors();

    $harvest = Harvest::first();
    expect($harvest)->not->toBeNull();
    expect((float) $harvest->actual_yield_kg)->toBe(450.5);
    expect((float) $harvest->total_revenue)->toBe(9010000.0);

    // Farmer A edits own harvest yield
    Livewire::actingAs($farmerA)
        ->test(HarvestManager::class)
        ->call('editHarvest', $harvest->id)
        ->set('actual_yield_kg', 500)
        ->call('saveHarvest')
        ->assertHasNoErrors();

    expect((float) $harvest->fresh()->actual_yield_kg)->toBe(500.0);
    expect((float) $harvest->fresh()->total_revenue)->toBe(10000000.0);

    // Negative: invalid yield and foreign land rejected
    Livewire::actingAs($farmerA)
        ->test(HarvestManager::class)
        ->set('land_id', $landB->id)
        ->set('actual_yield_kg', 0)
        ->call('saveHarvest')
        ->assertHasErrors(['land_id', 'actual_yield_kg']);

    // Negative IDOR: Farmer B cannot edit or delete Farmer A's harvest
    Livewire::actingAs($farmerB)
        ->test(HarvestManager::class)
        ->call('editHarvest', $harvest->id)
        ->assertForbidden();

    Livewire::actingAs($farmerB)
        ->test(HarvestManager::class)
        ->call('deleteHarvest', $harvest->id)
        ->assertForbidden();

    // Admin can view global harvest supervision
    $this->actingAs($admin)
        ->get(route('admin.harvests.index'))
        ->assertOk()
        ->assertSee('Cabai Merah Panen')
        ->assertSee('Blok Panen A');

    // Farmer A deletes own harvest (soft deleted)
    Livewire::actingAs($farmerA)
        ->test(HarvestManager::class)
        ->call('deleteHarvest', $harvest->id);

    $this->assertSoftDeleted('harvests', ['id' => $harvest->id]);
});

// =========================================================================
// MF-09: Formatted Excel (.xlsx) and PDF finance exports
// =========================================================================

test('mf-09 farmer and admin can export formatted excel and pdf finance reports with formula safety and role guards', function () {
    $farmer = User::factory()->user()->create(['name' => 'Petani Ekspor']);
    $admin = User::factory()->admin()->create();

    Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 1500000,
        'transaction_date' => '2026-11-20',
        'description' => '=HYPERLINK("http://evil","x")',
    ]);

    // Farmer Excel (.xlsx) export
    $excelResponse = $this->actingAs($farmer)
        ->get(route('transactions.export.excel', ['month' => '2026-11']))
        ->assertOk();

    expect($excelResponse->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $xlsxBytes = $excelResponse->getContent();
    expect(substr($xlsxBytes, 0, 2))->toBe('PK');

    // Verify .xlsx archive contains valid worksheet with escaped formula cell
    $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
    file_put_contents($tmp, $xlsxBytes);
    $zip = new ZipArchive;
    expect($zip->open($tmp))->toBeTrue();
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    @unlink($tmp);

    expect($sheetXml)->toContain('Penjualan Hasil Panen');
    expect($sheetXml)->toContain('&apos;=HYPERLINK');

    // Farmer PDF export
    $pdfResponse = $this->actingAs($farmer)
        ->get(route('transactions.export.pdf', ['month' => '2026-11']))
        ->assertOk();

    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');
    $pdfBytes = $pdfResponse->getContent();
    expect(substr($pdfBytes, 0, 8))->toBe('%PDF-1.4');
    expect($pdfBytes)->toContain('%%EOF');
    expect($pdfBytes)->toContain('Penjualan Hasil Panen');

    // Admin global Excel & PDF exports
    $adminExcel = $this->actingAs($admin)
        ->get(route('admin.transactions.export.excel'))
        ->assertOk();
    expect(substr($adminExcel->getContent(), 0, 2))->toBe('PK');

    $adminPdf = $this->actingAs($admin)
        ->get(route('admin.transactions.export.pdf'))
        ->assertOk();
    expect(substr($adminPdf->getContent(), 0, 8))->toBe('%PDF-1.4');
    expect($adminPdf->getContent())->toContain('Petani Ekspor');

    // Negative: farmer forbidden from admin exports
    $this->actingAs($farmer)->get(route('admin.transactions.export.excel'))->assertForbidden();
    $this->actingAs($farmer)->get(route('admin.transactions.export.pdf'))->assertForbidden();
});
