<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BalanceWithdrawal;
use App\Models\BalanceEntry;
use App\Models\CollectorSale;
use App\Models\WasteCategory;
use App\Models\WasteTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BankSampahTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_user_and_redirects_to_user_dashboard(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Nasabah Baru',
            'email' => 'nasabah@example.test',
            'phone' => '08123456789',
            'rt' => 'RT 31',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'nasabah@example.test')->firstOrFail();

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Pendaftaran berhasil. Silakan masuk setelah admin menyetujui akun Anda.');
        $this->assertGuest();
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertSame(User::ACCOUNT_PENDING, $user->account_status);
        $this->assertSame('RT 31', $user->rt);

        $this->post(route('login.store'), [
            'email' => 'nasabah@example.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_submit_a_deposit_for_review(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create([
            'name' => 'Plastik',
            'price_per_kg' => 2500,
            'is_active' => true,
        ]);

        $response = $this->actingAs($customer)->post(route('transactions.store'), [
            'items' => [[
                'waste_category_id' => $category->id,
                'weight_kg' => 2.5,
            ]],
            'notes' => 'Botol bersih',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('waste_transactions', [
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 2.5,
            'price_per_kg' => 2500,
            'status' => 'pending',
        ]);
        $this->assertNotEmpty(WasteTransaction::firstOrFail()->deposit_group_id);
        $this->assertSame('0.00', (string) $customer->fresh()->balance);
    }

    public function test_customer_can_upload_a_private_waste_photo_for_admin_review(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = WasteCategory::create(['name' => 'Plastik', 'price_per_kg' => 2500]);

        $this->actingAs($customer)->post(route('transactions.store'), [
            'items' => [[
                'waste_category_id' => $category->id,
                'weight_kg' => 2.5,
                'image' => UploadedFile::fake()->image('plastik.jpg'),
            ]],
        ])->assertRedirect(route('dashboard'));

        $transaction = WasteTransaction::firstOrFail();
        $this->assertNotEmpty($transaction->photo_path);
        Storage::disk('local')->assertExists($transaction->photo_path);

        $this->actingAs($admin)
            ->get(route('transactions.photo', $transaction))
            ->assertOk();
        $this->actingAs($customer)
            ->get(route('transactions.photo', $transaction))
            ->assertOk();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_USER]))
            ->get(route('transactions.photo', $transaction))
            ->assertForbidden();
    }

    public function test_customer_can_submit_multiple_waste_categories_in_one_deposit(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $plastic = WasteCategory::create(['name' => 'Plastik', 'price_per_kg' => 2500]);
        $paper = WasteCategory::create(['name' => 'Kertas', 'price_per_kg' => 1800]);

        $this->actingAs($customer)->post(route('transactions.store'), [
            'items' => [
                ['waste_category_id' => $plastic->id, 'weight_kg' => 2.5],
                ['waste_category_id' => $paper->id, 'weight_kg' => 3],
            ],
            'notes' => 'Setoran campuran',
        ])->assertRedirect(route('dashboard'));

        $transactions = WasteTransaction::where('user_id', $customer->id)->orderBy('id')->get();
        $this->assertCount(2, $transactions);
        $this->assertSame($transactions[0]->deposit_group_id, $transactions[1]->deposit_group_id);
        $this->assertSame('pending', $transactions[0]->status);
        $this->assertSame('pending', $transactions[1]->status);
        $this->assertSame('Setoran campuran', $transactions[0]->notes);
        $this->assertSame('Setoran campuran', $transactions[1]->notes);
        $this->assertSame('0.00', (string) $customer->fresh()->balance);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Plastik')
            ->assertSee('Kertas')
            ->assertSee('TOTAL BERAT')
            ->assertSee('5,5 kg');

        $this->get(route('transactions.receipt', $transactions[0]))
            ->assertOk()
            ->assertSee('Plastik')
            ->assertSee('Kertas')
            ->assertSee('Total berat')
            ->assertSee('11.650');
    }

    public function test_multi_category_deposit_requires_unique_active_categories(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create(['name' => 'Plastik', 'price_per_kg' => 2500]);
        $inactiveCategory = WasteCategory::create([
            'name' => 'Kertas tidak aktif',
            'price_per_kg' => 1800,
            'is_active' => false,
        ]);

        $this->actingAs($customer)->post(route('transactions.store'), [
            'items' => [
                ['waste_category_id' => $category->id, 'weight_kg' => 2],
                ['waste_category_id' => $category->id, 'weight_kg' => 3],
            ],
        ])->assertSessionHasErrors('items.1.waste_category_id');
        $this->assertDatabaseCount('waste_transactions', 0);

        $this->post(route('transactions.store'), [
            'items' => [
                ['waste_category_id' => $category->id, 'weight_kg' => 2],
                ['waste_category_id' => $inactiveCategory->id, 'weight_kg' => 3],
            ],
        ])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('waste_transactions', 0);
    }

    public function test_admin_approval_credits_customer_once_and_cannot_be_repeated(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create(['name' => 'Kertas', 'price_per_kg' => 1800]);
        $transaction = WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 2.5,
            'price_per_kg' => 1800,
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.transactions.update', [
            $transaction,
            'approved',
        ]));

        $response->assertRedirect(route('dashboard'));
        $this->assertSame('4500.00', (string) $customer->fresh()->balance);
        $this->assertSame('approved', $transaction->fresh()->status);
        $this->assertDatabaseHas('balance_entries', [
            'user_id' => $customer->id,
            'entry_type' => BalanceEntry::TYPE_DEPOSIT,
            'amount' => 4500,
            'balance_after' => 4500,
            'reference_type' => 'WasteTransaction',
            'reference_id' => $transaction->id,
        ]);

        $this->patch(route('admin.transactions.update', [$transaction, 'approved']))
            ->assertStatus(409);
        $this->assertSame('4500.00', (string) $customer->fresh()->balance);
    }

    public function test_admin_must_provide_a_reason_when_rejecting_a_deposit_and_customer_can_see_it(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create(['name' => 'Plastik', 'price_per_kg' => 2500]);
        $transaction = WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 2,
            'price_per_kg' => 2500,
        ]);
        $reasonField = 'rejection_reason_'.$transaction->id;

        $this->actingAs($admin)
            ->patch(route('admin.transactions.update', [$transaction, 'rejected']), [$reasonField => ''])
            ->assertSessionHasErrors($reasonField);
        $this->assertSame('pending', $transaction->fresh()->status);

        $this->patch(route('admin.transactions.update', [$transaction, 'rejected']), [
            $reasonField => 'Sampah masih tercampur dengan bahan lain.',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('waste_transactions', [
            'id' => $transaction->id,
            'status' => 'rejected',
            'rejection_reason' => 'Sampah masih tercampur dengan bahan lain.',
        ]);
        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sampah masih tercampur dengan bahan lain.');
    }

    public function test_user_cannot_access_admin_actions(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create(['name' => 'Kardus', 'price_per_kg' => 2200]);
        $transaction = WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 1,
            'price_per_kg' => 2200,
        ]);

        $this->actingAs($customer)->get(route('dashboard'))->assertOk()->assertDontSee('PANEL PENGELOLA');
        $this->actingAs($customer)->patch(route('admin.transactions.update', [$transaction, 'approved']))
            ->assertForbidden();
    }

    public function test_admin_sees_admin_dashboard_and_cannot_submit_user_deposits(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = WasteCategory::create(['name' => 'Logam', 'price_per_kg' => 7000]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PANEL PENGELOLA')
            ->assertSee('Total nasabah')
            ->assertSee('Keluar');

        $this->actingAs($admin)->get(route('transactions.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('transactions.store'), [
            'items' => [[
                'waste_category_id' => $category->id,
                'weight_kg' => 1,
            ]],
        ])->assertForbidden();
    }

    public function test_admin_dashboard_shows_savings_totals_grouped_by_rt(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        User::factory()->create([
            'role' => User::ROLE_USER,
            'rt' => 'RT 31',
            'balance' => 12000,
        ]);
        User::factory()->create([
            'role' => User::ROLE_USER,
            'rt' => 'RT 31',
            'balance' => 3000,
        ]);
        User::factory()->create([
            'role' => User::ROLE_USER,
            'rt' => 'RT 57',
            'balance' => 7000,
        ]);
        User::factory()->create([
            'role' => User::ROLE_USER,
            'balance' => 500,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total saldo per RT')
            ->assertSee('RT 31')
            ->assertSee('Rp 15.000')
            ->assertSee('RT 57')
            ->assertSee('Rp 7.000')
            ->assertSee('RT belum ditentukan')
            ->assertSee('Rp 500');
    }

    public function test_admin_dashboard_shows_approved_waste_weight_by_category(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $plastic = WasteCategory::create([
            'name' => 'Plastik',
            'unit' => 'kg',
            'price_per_kg' => 2500,
        ]);
        $paper = WasteCategory::create([
            'name' => 'Kertas',
            'unit' => 'kg',
            'price_per_kg' => 1800,
        ]);
        $customer = User::factory()->create(['role' => User::ROLE_USER]);

        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $plastic->id,
            'weight_kg' => 2.5,
            'price_per_kg' => 2500,
            'status' => 'approved',
        ]);
        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $plastic->id,
            'weight_kg' => 1.25,
            'price_per_kg' => 2500,
            'status' => 'approved',
        ]);
        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $paper->id,
            'weight_kg' => 10,
            'price_per_kg' => 1800,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Grafik berat setoran per bulan')
            ->assertSee('3,75')
            ->assertSee('Total berat per jenis sampah')
            ->assertSee('Plastik')
            ->assertSee('3,75')
            ->assertSee('Kertas')
            ->assertSee('0,00');
    }

    public function test_customer_can_only_view_their_own_deposit_receipt(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $otherCustomer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create(['name' => 'Botol kaca', 'price_per_kg' => 1500]);
        $transaction = WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 3,
            'price_per_kg' => 1500,
            'status' => 'approved',
            'notes' => 'Kaca bersih',
        ]);

        $this->actingAs($customer)
            ->get(route('transactions.receipt', $transaction))
            ->assertOk()
            ->assertSee('Bukti setoran sampah')
            ->assertSee($customer->name)
            ->assertSee('Kaca bersih')
            ->assertSee('Rp 4.500');

        $this->actingAs($otherCustomer)
            ->get(route('transactions.receipt', $transaction))
            ->assertForbidden();
    }

    public function test_admin_can_filter_and_export_approved_deposit_report(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'rt' => 'RT 31']);
        $category = WasteCategory::create(['name' => 'Plastik', 'price_per_kg' => 2000]);
        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 2.5,
            'price_per_kg' => 2000,
            'status' => 'approved',
        ]);
        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 8,
            'price_per_kg' => 2000,
            'status' => 'pending',
        ]);

        $filters = [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'rt' => 'RT 31',
            'waste_category_id' => $category->id,
        ];

        $this->actingAs($admin)
            ->get(route('admin.deposit-reports.index', $filters))
            ->assertOk()
            ->assertSee('Laporan setoran')
            ->assertSee('2,50')
            ->assertDontSee('8,00');

        $this->get(route('admin.deposit-reports.export', $filters))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertStreamedContent("RT,\"Jenis sampah\",\"Total berat (kg)\",\"Jumlah setoran\",\"Nilai setoran (Rp)\"\n\"RT 31\",Plastik,2.5,1,5000\n");
    }

    public function test_collector_sale_reduces_available_stock_and_cannot_exceed_it(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create(['name' => 'Kardus', 'price_per_kg' => 1000]);
        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 5,
            'price_per_kg' => 1000,
            'status' => 'approved',
        ]);
        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 50,
            'price_per_kg' => 1000,
            'status' => 'pending',
        ]);

        $payload = [
            'waste_category_id' => $category->id,
            'buyer_name' => 'Pengepul Kampung',
            'weight_kg' => 3.5,
            'price_per_kg' => 1200,
            'sale_date' => now()->toDateString(),
        ];

        $this->actingAs($admin)
            ->get(route('admin.sales.index'))
            ->assertOk()
            ->assertSee('Stok tersedia')
            ->assertSee('5,00');

        $this->post(route('admin.sales.store'), $payload)
            ->assertRedirect(route('admin.sales.index'));
        $this->assertDatabaseHas('collector_sales', [
            'waste_category_id' => $category->id,
            'weight_kg' => 3.5,
            'recorded_by' => $admin->id,
        ]);

        $this->from(route('admin.sales.index'))
            ->post(route('admin.sales.store'), [...$payload, 'weight_kg' => 2])
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHasErrors('weight_kg');

        $this->assertSame(1, CollectorSale::count());
    }

    public function test_admin_can_approve_pending_customer_who_can_then_login(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create([
        'role' => User::ROLE_USER,
        'account_status' => User::ACCOUNT_PENDING,
        ]);

        $this->actingAs($admin)->get(route('admin.customers.index'))
        ->assertOk()
        ->assertSee($customer->email)
        ->assertSee('Setujui');

        $this->actingAs($admin)->patch(route('admin.customers.update', [
        $customer,
        User::ACCOUNT_APPROVED,
        ]))->assertRedirect(route('admin.customers.index'));

        $this->assertSame(User::ACCOUNT_APPROVED, $customer->fresh()->account_status);
        $this->post(route('logout'));

        $this->post(route('login.store'), [
        'email' => $customer->email,
        'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_can_reject_pending_customer_and_rejected_customer_cannot_login(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create([
        'role' => User::ROLE_USER,
        'account_status' => User::ACCOUNT_PENDING,
        ]);

        $this->actingAs($admin)->patch(route('admin.customers.update', [
        $customer,
        User::ACCOUNT_REJECTED,
        ]))->assertRedirect(route('admin.customers.index'));

        $this->assertSame(User::ACCOUNT_REJECTED, $customer->fresh()->account_status);
        $this->post(route('logout'));

        $this->post(route('login.store'), [
        'email' => $customer->email,
        'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_cannot_manage_customer_accounts(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($customer)->get(route('admin.customers.index'))->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_customer_accounts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);

        $this->get(route('admin.customers.create'))->assertOk()->assertSee('Tambah nasabah');

        $this->post(route('admin.customers.store'), [
            'name' => 'Nasabah CRUD',
            'email' => 'crud@example.test',
            'phone' => '08123456789',
            'rt' => 'RT 31',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'account_status' => User::ACCOUNT_PENDING,
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('admin.customers.index'));

        $customer = User::where('email', 'crud@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_USER, $customer->role);
        $this->assertSame(User::ACCOUNT_PENDING, $customer->account_status);
        $this->assertSame('RT 31', $customer->rt);

        $this->get(route('admin.customers.edit', $customer))->assertOk()->assertSee('Nasabah CRUD');

        $this->put(route('admin.customers.update-details', $customer), [
            'name' => 'Nasabah Diperbarui',
            'email' => 'updated@example.test',
            'phone' => '08987654321',
            'rt' => 'RT 35',
            'password' => '',
            'password_confirmation' => '',
            'account_status' => User::ACCOUNT_APPROVED,
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('admin.customers.index'));

        $this->assertSame('Nasabah Diperbarui', $customer->fresh()->name);
        $this->assertSame('updated@example.test', $customer->fresh()->email);
        $this->assertSame(User::ROLE_USER, $customer->fresh()->role);
        $this->assertSame(User::ACCOUNT_APPROVED, $customer->fresh()->account_status);
        $this->assertSame('RT 35', $customer->fresh()->rt);

        $this->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect(route('admin.customers.index'));
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }

    public function test_registration_requires_a_valid_rt(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Nasabah Tanpa RT',
            'email' => 'tanpa-rt@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('rt');

        $this->post(route('register.store'), [
            'name' => 'Nasabah RT Tidak Valid',
            'email' => 'rt-tidak-valid@example.test',
            'rt' => 'RT 99',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('rt');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_can_assign_rt_to_an_existing_customer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create([
            'role' => User::ROLE_USER,
            'rt' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.edit', $customer))
            ->assertOk()
            ->assertSee('Belum ditentukan')
            ->assertSee('RT tempat tinggal');

        $this->put(route('admin.customers.update-details', $customer), [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'rt' => 'RT 57',
            'password' => '',
            'password_confirmation' => '',
            'account_status' => User::ACCOUNT_APPROVED,
        ])->assertRedirect(route('admin.customers.index'));

        $this->assertSame('RT 57', $customer->fresh()->rt);
    }

    public function test_customer_with_deposit_history_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $category = WasteCategory::create(['name' => 'Kaca', 'price_per_kg' => 1000]);
        WasteTransaction::create([
            'user_id' => $customer->id,
            'waste_category_id' => $category->id,
            'weight_kg' => 1,
            'price_per_kg' => 1000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect()
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('users', ['id' => $customer->id]);
        $this->assertDatabaseHas('waste_transactions', ['user_id' => $customer->id]);
    }

    public function test_customer_with_withdrawal_history_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 0,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_REJECTED,
            'idempotency_key' => 'withdrawal-protected-idempotency',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect()
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('users', ['id' => $customer->id]);
    }

    public function test_user_can_request_withdrawal_and_balance_is_reserved_with_fee(): void
    {
        config([
            'bank-sampah.withdrawal.minimum' => 10000,
            'bank-sampah.withdrawal.fee' => 2500,
        ]);
        $customer = User::factory()->create([
            'role' => User::ROLE_USER,
            'balance' => 50000,
        ]);

        $this->actingAs($customer)
            ->get(route('withdrawals.index'))
            ->assertOk()
            ->assertSee('<select class="plain-input" name="beneficiary_bank" required>', false)
            ->assertSee('<option value="bca"', false)
            ->assertSee('<option value="bni"', false)
            ->assertSee('<option value="mandiri"', false)
            ->assertDontSee('<option value="bri"', false);

        $this->actingAs($customer)->post(route('withdrawals.store'), [
            'amount' => 10000,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'beneficiary_email' => 'nasabah@example.test',
        ])->assertRedirect(route('withdrawals.index'));

        $withdrawal = BalanceWithdrawal::firstOrFail();
        $this->assertSame(10000, $withdrawal->amount);
        $this->assertSame(2500, $withdrawal->fee);
        $this->assertSame(BalanceWithdrawal::STATUS_PENDING, $withdrawal->status);
        $this->assertSame('37500.00', (string) $customer->fresh()->balance);
        $this->assertDatabaseHas('balance_entries', [
            'user_id' => $customer->id,
            'entry_type' => BalanceEntry::TYPE_WITHDRAWAL,
            'amount' => 12500,
            'balance_after' => 37500,
            'reference_type' => 'BalanceWithdrawal',
            'reference_id' => $withdrawal->id,
        ]);
    }

    public function test_withdrawal_rejects_banks_outside_the_available_options(): void
    {
        config([
            'bank-sampah.withdrawal.minimum' => 10000,
            'bank-sampah.withdrawal.fee' => 0,
        ]);
        $customer = User::factory()->create([
            'role' => User::ROLE_USER,
            'balance' => 50000,
        ]);

        $this->actingAs($customer)->post(route('withdrawals.store'), [
            'amount' => 10000,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bri',
            'beneficiary_account' => '1234567890',
        ])->assertSessionHasErrors('beneficiary_bank');

        $this->assertDatabaseCount('balance_withdrawals', 0);
    }

    public function test_withdrawal_requires_configured_fee_and_sufficient_balance(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_USER,
            'balance' => 12000,
        ]);
        $payload = [
            'amount' => 10000,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
        ];

        config([
            'bank-sampah.withdrawal.minimum' => 10000,
            'bank-sampah.withdrawal.fee' => null,
        ]);
        $this->actingAs($customer)->post(route('withdrawals.store'), $payload)
            ->assertSessionHasErrors('fee');
        $this->assertSame('12000.00', (string) $customer->fresh()->balance);

        config(['bank-sampah.withdrawal.fee' => 3000]);
        $this->post(route('withdrawals.store'), $payload)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('balance_withdrawals', 0);
        $this->assertSame('12000.00', (string) $customer->fresh()->balance);
    }

    public function test_admin_approval_creates_xendit_payout_with_idempotency_key(): void
    {
        config([
            'services.xendit.secret_key' => 'xnd_development_test-key',
            'services.xendit.base_url' => 'https://api.xendit.co',
        ]);
        Http::fake([
            'https://api.xendit.co/v2/payouts' => Http::response([
                'id' => 'xendit-payout-123',
                'status' => 'ACCEPTED',
            ], 201),
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'balance' => 37500]);
        $withdrawal = $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 2500,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_PENDING,
            'idempotency_key' => 'withdrawal-test-idempotency-key',
        ]);

        $this->actingAs($admin)->patch(route('admin.withdrawals.approve', $withdrawal))
            ->assertRedirect(route('admin.withdrawals.index'));

        $this->assertSame(BalanceWithdrawal::STATUS_QUEUED, $withdrawal->fresh()->status);
        $this->assertSame('xendit-payout-123', $withdrawal->fresh()->payout_reference);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.xendit.co/v2/payouts'
            && $request->hasHeader('Idempotency-key', 'withdrawal-test-idempotency-key')
            && $request['reference_id'] === 'withdrawal-test-idempotency-key'
            && $request['channel_code'] === 'ID_BCA'
            && $request['channel_properties']['account_number'] === '1234567890'
            && $request['amount'] === 10000
            && $request->hasHeader('Authorization'));
    }

    public function test_public_xendit_key_is_rejected_before_request(): void
    {
        config([
            'services.xendit.secret_key' => 'xnd_public_development_test-key',
            'services.xendit.base_url' => 'https://api.xendit.co',
        ]);

        Http::preventStrayRequests();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'balance' => 37500]);
        $withdrawal = $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 2500,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_PENDING,
            'idempotency_key' => 'withdrawal-public-key-test',
        ]);

        $this->actingAs($admin)->patch(route('admin.withdrawals.approve', $withdrawal))
            ->assertSessionHasErrors('payout');

        $this->assertSame(BalanceWithdrawal::STATUS_FAILED, $withdrawal->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_definitive_xendit_failure_refunds_reserved_balance_once(): void
    {
        config([
            'services.xendit.secret_key' => 'xnd_development_test-key',
            'services.xendit.base_url' => 'https://api.xendit.co',
        ]);
        Http::fake([
            'https://api.xendit.co/v2/payouts' => Http::response([
                'error_message' => 'Invalid bank account',
            ], 422),
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'balance' => 37500]);
        $withdrawal = $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 2500,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_PENDING,
            'idempotency_key' => 'withdrawal-failed-idempotency-key',
        ]);

        $this->actingAs($admin)->patch(route('admin.withdrawals.approve', $withdrawal))
            ->assertSessionHasErrors('payout');

        $this->assertSame(BalanceWithdrawal::STATUS_FAILED, $withdrawal->fresh()->status);
        $this->assertSame('50000.00', (string) $customer->fresh()->balance);
    }

    public function test_ambiguous_xendit_response_keeps_funds_reserved_and_retry_uses_same_key(): void
    {
        config([
            'services.xendit.secret_key' => 'xnd_development_test-key',
            'services.xendit.base_url' => 'https://api.xendit.co',
        ]);
        Http::fake([
            'https://api.xendit.co/v2/payouts' => Http::sequence()
                ->push(['error_message' => 'Gateway timeout'], 503)
                ->push([
                    'id' => 'xendit-retry-payout',
                    'status' => 'ACCEPTED',
                ], 201),
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'balance' => 37500]);
        $withdrawal = $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 2500,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_PENDING,
            'idempotency_key' => 'stable-retry-idempotency-key',
        ]);

        $this->actingAs($admin)->patch(route('admin.withdrawals.approve', $withdrawal))
            ->assertSessionHasErrors('payout');
        $this->assertSame(BalanceWithdrawal::STATUS_PROCESSING, $withdrawal->fresh()->status);
        $this->assertSame('37500.00', (string) $customer->fresh()->balance);

        $this->patch(route('admin.withdrawals.approve', $withdrawal))
            ->assertRedirect(route('admin.withdrawals.index'));
        $this->assertSame(BalanceWithdrawal::STATUS_QUEUED, $withdrawal->fresh()->status);
        $this->assertSame('37500.00', (string) $customer->fresh()->balance);

        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool => $request->hasHeader(
            'Idempotency-key',
            'stable-retry-idempotency-key'
        ));
    }

    public function test_admin_rejection_refunds_balance_and_non_admin_cannot_manage_withdrawals(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'balance' => 37500]);
        $withdrawal = $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 2500,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_PENDING,
            'idempotency_key' => 'withdrawal-rejected-idempotency-key',
        ]);

        $this->actingAs($customer)->get(route('admin.withdrawals.index'))->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.withdrawals.reject', $withdrawal))
            ->assertRedirect(route('admin.withdrawals.index'));
        $this->assertSame(BalanceWithdrawal::STATUS_REJECTED, $withdrawal->fresh()->status);
        $this->assertSame('50000.00', (string) $customer->fresh()->balance);
        $this->assertDatabaseHas('balance_entries', [
            'user_id' => $customer->id,
            'entry_type' => BalanceEntry::TYPE_REFUND,
            'amount' => 12500,
            'balance_after' => 50000,
            'reference_type' => 'BalanceWithdrawal',
            'reference_id' => $withdrawal->id,
        ]);
    }

    public function test_admin_reconciliation_refunds_a_failed_payout_only_once(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'balance' => 37500]);
        $withdrawal = $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 2500,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_QUEUED,
            'idempotency_key' => 'withdrawal-reconcile-idempotency',
            'payout_reference' => 'xendit-reconcile-ref',
        ]);

        $this->actingAs($admin)->patch(route('admin.withdrawals.reconcile', [
            $withdrawal,
            BalanceWithdrawal::STATUS_FAILED,
        ]))->assertRedirect(route('admin.withdrawals.index'));

        $this->assertSame('50000.00', (string) $customer->fresh()->balance);
        $this->assertSame(BalanceWithdrawal::STATUS_FAILED, $withdrawal->fresh()->status);
        $this->assertSame(1, BalanceEntry::where('reference_type', 'BalanceWithdrawal')
            ->where('reference_id', $withdrawal->id)
            ->where('entry_type', BalanceEntry::TYPE_REFUND)
            ->count());

        $this->patch(route('admin.withdrawals.reconcile', [
            $withdrawal,
            BalanceWithdrawal::STATUS_FAILED,
        ]))->assertStatus(409);

        $this->assertSame('50000.00', (string) $customer->fresh()->balance);
    }

    public function test_seeder_creates_admin_only_from_explicit_credentials(): void
    {
        config(['bank-sampah.admin' => [
            'name' => 'Sampah Admin',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password-123',
        ]]);

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check('a-strong-password-123', $admin->password));
    }

    public function test_seeder_uses_default_admin_name_when_name_is_not_configured(): void
    {
        config(['bank-sampah.admin' => [
            'name' => '',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password-123',
        ]]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'name' => 'Administrator',
            'email' => 'admin@example.test',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_seeder_can_run_repeatedly_without_overwriting_existing_users(): void
    {
        config(['bank-sampah.admin' => [
            'name' => '',
            'email' => '',
            'password' => '',
        ]]);
        $existingUser = User::factory()->create([
            'name' => 'Pengguna Saya',
            'email' => 'test@example.com',
            'role' => User::ROLE_USER,
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Pengguna Saya', $existingUser->fresh()->name);
        $this->assertDatabaseCount('waste_categories', 5);
    }

    public function test_dashboard_rejects_an_unsupported_role(): void
    {
        $user = User::factory()->create(['role' => 'unknown']);

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
    }

    public function test_admin_and_customer_can_logout_and_the_session_is_ended(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_USER] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->post(route('logout'))
                ->assertRedirect(route('login'))
                ->assertSessionHas('status', 'Anda berhasil keluar dari akun.');

            $this->assertGuest();
            $this->get(route('dashboard'))->assertRedirect(route('login'));
        }
    }

    public function test_rejected_customer_session_is_ended_on_the_next_request(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_USER,
            'account_status' => User::ACCOUNT_APPROVED,
        ]);

        $this->actingAs($customer)->get(route('dashboard'))->assertOk();

        $customer->update(['account_status' => User::ACCOUNT_REJECTED]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_xendit_webhook_rejects_invalid_token_and_processes_failed_payout_once(): void
    {
        config(['services.xendit.callback_token' => 'test-callback-token']);
        $customer = User::factory()->create(['role' => User::ROLE_USER, 'balance' => 37500]);
        $withdrawal = $customer->balanceWithdrawals()->create([
            'amount' => 10000,
            'fee' => 2500,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'status' => BalanceWithdrawal::STATUS_QUEUED,
            'idempotency_key' => 'webhook-idempotency-key',
            'payout_reference' => 'xendit-webhook-ref',
        ]);

        $this->withHeader('x-callback-token', 'invalid')
            ->postJson(route('webhooks.xendit'), [
                'id' => 'xendit-webhook-ref',
                'status' => 'FAILED',
            ])
            ->assertUnauthorized();

        $payload = [
            'id' => 'xendit-webhook-ref',
            'reference_id' => 'webhook-idempotency-key',
            'status' => 'FAILED',
        ];

        $this->withHeader('x-callback-token', 'test-callback-token')
            ->postJson(route('webhooks.xendit'), $payload)
            ->assertOk();

        $this->withHeader('x-callback-token', 'test-callback-token')
            ->postJson(route('webhooks.xendit'), $payload)
            ->assertOk();

        $this->assertSame(BalanceWithdrawal::STATUS_FAILED, $withdrawal->fresh()->status);
        $this->assertSame('50000.00', (string) $customer->fresh()->balance);
        $this->assertSame(1, BalanceEntry::where('reference_type', 'BalanceWithdrawal')
            ->where('reference_id', $withdrawal->id)
            ->where('entry_type', BalanceEntry::TYPE_REFUND)
            ->count());
    }

    public function test_customer_can_create_and_cancel_deposit_schedule(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($customer)
            ->post(route('deposit-schedules.store'), [
                'scheduled_date' => now()->addDay()->toDateString(),
                'scheduled_time' => '09:30',
                'notes' => 'Bawa botol dan kardus',
            ])
            ->assertRedirect();

        $schedule = \App\Models\DepositSchedule::firstOrFail();
        $this->assertSame('09:30', $schedule->scheduled_time);

        $this->patch(route('deposit-schedules.cancel', $schedule))
            ->assertRedirect();
        $this->assertSame('cancelled', $schedule->fresh()->status);
    }

    public function test_withdrawal_pin_must_match_when_configured(): void
    {
        config([
            'bank-sampah.withdrawal.minimum' => 10000,
            'bank-sampah.withdrawal.fee' => 2500,
        ]);
        $customer = User::factory()->create([
            'role' => User::ROLE_USER,
            'balance' => 50000,
            'withdrawal_pin' => Hash::make('123456'),
        ]);

        $payload = [
            'amount' => 10000,
            'beneficiary_name' => 'Nasabah Test',
            'beneficiary_bank' => 'bca',
            'beneficiary_account' => '1234567890',
            'withdrawal_pin' => '654321',
        ];

        $this->actingAs($customer)
            ->post(route('withdrawals.store'), $payload)
            ->assertSessionHasErrors('withdrawal_pin');

        $this->assertDatabaseCount('balance_withdrawals', 0);
    }

    public function test_withdrawal_pin_settings_are_only_available_to_customers(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('account.security'))
            ->assertOk()
            ->assertSee('Kembali ke dashboard')
            ->assertSee('Kategori sampah')
            ->assertSee('Penjualan stok')
            ->assertDontSee('PIN penarikan');

        $this->patch(route('account.pin.update'), [
            'withdrawal_pin' => '123456',
            'withdrawal_pin_confirmation' => '123456',
        ])->assertForbidden();

        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($customer)
            ->get(route('account.security'))
            ->assertOk()
            ->assertSee('PIN penarikan')
            ->assertSee('Setor sampah')
            ->assertSee('Jadwal setoran');
    }

    public function test_customer_balance_history_is_paginated(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);

        foreach (range(1, 11) as $number) {
            $timestamp = now()->subMinutes($number);
            $entry = $customer->balanceEntries()->create([
                'entry_type' => BalanceEntry::TYPE_DEPOSIT,
                'amount' => 100,
                'balance_after' => 100,
                'description' => 'Riwayat tes '.$number,
            ]);
            $entry->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->save();
        }

        $this->actingAs($customer)
            ->get(route('balance.entries.index'))
            ->assertOk()
            ->assertSee('page=2')
            ->assertSee('<td>Riwayat tes 1</td>', false)
            ->assertDontSee('<td>Riwayat tes 11</td>', false);

        $this->get(route('balance.entries.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('<td>Riwayat tes 11</td>', false)
            ->assertDontSee('<td>Riwayat tes 1</td>', false);
    }

    public function test_dashboard_history_sections_are_paginated_for_admin_and_customer(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_USER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = WasteCategory::create([
            'name' => 'Plastik pagination',
            'price_per_kg' => 1000,
            'is_active' => true,
        ]);

        foreach (range(1, 11) as $number) {
            $timestamp = now()->subMinutes($number);
            $transaction = $customer->wasteTransactions()->create([
                'waste_category_id' => $category->id,
                'deposit_group_id' => (string) \Illuminate\Support\Str::uuid(),
                'weight_kg' => 1,
                'price_per_kg' => 1000,
            ]);
            $transaction->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->save();
        }

        foreach (range(1, 7) as $number) {
            $timestamp = now()->subMinutes($number);
            $withdrawal = $customer->balanceWithdrawals()->create([
                'amount' => 10000,
                'fee' => 0,
                'beneficiary_name' => $customer->name,
                'beneficiary_bank' => 'bca',
                'beneficiary_account' => '1234567890',
                'status' => BalanceWithdrawal::STATUS_PENDING,
                'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            ]);
            $withdrawal->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->save();
        }

        $customerFirstPage = $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('deposits_page=2')
            ->assertSee('withdrawals_page=2');
        $this->assertCount(5, $customerFirstPage->viewData('depositGroups'));
        $this->assertCount(5, $customerFirstPage->viewData('withdrawals'));

        $customerSecondPage = $this->get(route('dashboard', [
            'deposits_page' => 3,
            'withdrawals_page' => 2,
        ]))->assertOk();
        $this->assertCount(1, $customerSecondPage->viewData('depositGroups'));
        $this->assertCount(2, $customerSecondPage->viewData('withdrawals'));

        $adminFirstPage = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('transactions_page=2')
            ->assertSee('withdrawals_page=2');
        $this->assertCount(10, $adminFirstPage->viewData('transactions'));
        $this->assertCount(6, $adminFirstPage->viewData('withdrawals'));

        $adminSecondPage = $this->get(route('dashboard', [
            'transactions_page' => 2,
            'withdrawals_page' => 2,
        ]))->assertOk();
        $this->assertCount(1, $adminSecondPage->viewData('transactions'));
        $this->assertCount(1, $adminSecondPage->viewData('withdrawals'));
    }

    public function test_admin_actions_create_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create([
            'role' => User::ROLE_USER,
            'account_status' => User::ACCOUNT_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.customers.update', [$customer, User::ACCOUNT_APPROVED]))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'account.status_changed',
            'entity_type' => 'User',
            'entity_id' => $customer->id,
        ]);

        $this->get(route('admin.audit.index'))
            ->assertOk()
            ->assertSee('account.status_changed');
    }
}
