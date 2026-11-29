<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BudgetReportTest extends TestCase
{
    use RefreshDatabase;

    private int $tunai;

    private int $bank;

    private int $makan;

    private int $hiburan;

    private int $gaji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-15 10:00:00');
        Sanctum::actingAs(User::create(['name' => 'Rani', 'email' => 'rani@x.test', 'password' => 'rahasia123']));
        $this->tunai = $this->postJson('/api/wallets', ['name' => 'Tunai', 'type' => 'tunai', 'initial_balance' => 100000])->json('id');
        $this->bank = $this->postJson('/api/wallets', ['name' => 'Bank', 'type' => 'bank', 'initial_balance' => 1000000])->json('id');
        $this->makan = $this->postJson('/api/categories', ['name' => 'Makan', 'type' => 'pengeluaran'])->json('id');
        $this->hiburan = $this->postJson('/api/categories', ['name' => 'Hiburan', 'type' => 'pengeluaran'])->json('id');
        $this->gaji = $this->postJson('/api/categories', ['name' => 'Gaji', 'type' => 'pemasukan'])->json('id');
    }

    private function spend(int $category, int $amount, string $date, ?int $wallet = null): void
    {
        $this->postJson('/api/transactions', ['type' => 'pengeluaran', 'amount' => $amount, 'transaction_date' => $date, 'wallet_id' => $wallet ?? $this->tunai, 'category_id' => $category])->assertCreated();
    }

    private function earn(int $amount, string $date): void
    {
        $this->postJson('/api/transactions', ['type' => 'pemasukan', 'amount' => $amount, 'transaction_date' => $date, 'wallet_id' => $this->bank, 'category_id' => $this->gaji])->assertCreated();
    }

    public function test_budget_upsert_creates_then_updates(): void
    {
        $first = $this->putJson('/api/budgets', ['category_id' => $this->makan, 'month' => '2026-11', 'limit_amount' => 500000])->assertCreated()->json();
        $second = $this->putJson('/api/budgets', ['category_id' => $this->makan, 'month' => '2026-11', 'limit_amount' => 300000])->assertOk()->json();

        $this->assertSame($first['id'], $second['id']);
        $this->assertSame(300000, $second['limit_amount']);
        $this->assertDatabaseCount('budgets', 1);
    }

    public function test_budget_validation(): void
    {
        $this->putJson('/api/budgets', ['category_id' => $this->gaji, 'month' => '11-2026', 'limit_amount' => 0])
            ->assertStatus(422)
            ->assertJsonPath('errors.category_id', 'Pilih kategori pengeluaran.')
            ->assertJsonPath('errors.month', 'Pilih bulan.')
            ->assertJsonPath('errors.limit_amount', 'Batas harus bilangan bulat lebih dari 0.');

        $this->getJson('/api/budgets')->assertStatus(422)->assertJsonPath('errors.month', 'Pilih bulan.');
    }

    public function test_budget_spent_counts_only_its_category_month_and_past_dates(): void
    {
        $this->spend($this->makan, 300000, '2026-11-01');
        $this->spend($this->makan, 250000, '2026-11-14', $this->bank);   // dompet lain tetap dihitung
        $this->spend($this->makan, 99000, '2026-11-20');                 // masa depan, belum dihitung
        $this->spend($this->makan, 77000, '2026-10-31');                 // bulan lain
        $this->spend($this->hiburan, 50000, '2026-11-02');               // kategori lain
        $id = $this->putJson('/api/budgets', ['category_id' => $this->makan, 'month' => '2026-11', 'limit_amount' => 500000])->json('id');

        $this->getJson('/api/budgets?month=2026-11')->assertOk()->assertExactJson([[
            'id' => $id, 'category_id' => $this->makan, 'category' => 'Makan', 'month' => '2026-11',
            'limit_amount' => 500000, 'spent' => 550000, 'remaining' => -50000, 'ratio' => 1.1,
        ]]);
    }

    public function test_budget_delete_and_ownership(): void
    {
        $id = $this->putJson('/api/budgets', ['category_id' => $this->makan, 'month' => '2026-11', 'limit_amount' => 1])->json('id');

        Sanctum::actingAs(User::create(['name' => 'Budi', 'email' => 'budi@x.test', 'password' => 'rahasia123']));
        $this->getJson('/api/budgets?month=2026-11')->assertExactJson([]);
        $this->deleteJson("/api/budgets/{$id}")->assertNotFound();
        $this->putJson('/api/budgets', ['category_id' => $this->makan, 'month' => '2026-11', 'limit_amount' => 1])->assertStatus(422);
    }

    public function test_dashboard_summarises_current_month(): void
    {
        $this->earn(2000000, '2026-11-01');
        $this->spend($this->makan, 150000, '2026-11-10');
        $this->spend($this->makan, 999999, '2026-11-30');   // masa depan
        $this->spend($this->hiburan, 40000, '2026-10-05');  // bulan lalu: masuk saldo, tidak masuk ringkasan bulan ini
        $this->postJson('/api/transfers', ['from_wallet_id' => $this->bank, 'to_wallet_id' => $this->tunai, 'amount' => 50000, 'transfer_date' => '2026-11-03']);
        $this->putJson('/api/budgets', ['category_id' => $this->makan, 'month' => '2026-11', 'limit_amount' => 200000]);

        $d = $this->getJson('/api/dashboard')->assertOk()->json();

        $this->assertSame(['2026-11', 2000000, 150000, 1850000], [$d['month'], $d['income'], $d['expense'], $d['net']]);
        // 1.100.000 awal + 2.000.000 − 150.000 − 40.000; transfer tidak mengubah total.
        $this->assertSame(2910000, $d['total_balance']);
        $this->assertCount(2, $d['wallets']);
        $this->assertSame(150000, $d['budgets'][0]['spent']);
        $this->assertSame(['2026-11-10', '2026-11-01', '2026-10-05'], array_column($d['recent'], 'transaction_date'));
    }

    public function test_report_totals_categories_and_trend(): void
    {
        $this->earn(2000000, '2026-11-01');
        $this->earn(1500000, '2026-09-25');
        $this->spend($this->makan, 100000, '2026-11-02');
        $this->spend($this->hiburan, 300000, '2026-11-03');
        $this->spend($this->makan, 50000, '2026-11-04');
        $this->postJson('/api/transfers', ['from_wallet_id' => $this->bank, 'to_wallet_id' => $this->tunai, 'amount' => 70000, 'transfer_date' => '2026-11-05']);

        $r = $this->getJson('/api/reports?month=2026-11')->assertOk()->json();

        $this->assertSame([2000000, 450000, 1550000], [$r['income'], $r['expense'], $r['net']]);
        $this->assertSame([['category' => 'Hiburan', 'amount' => 300000], ['category' => 'Makan', 'amount' => 150000]], $r['by_category']);
        $this->assertSame(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11'], array_column($r['trend'], 'month'));
        $this->assertSame([0, 0, 0, 1500000, 0, 2000000], array_column($r['trend'], 'income'));
    }

    public function test_report_handles_year_boundary_future_month_and_validation(): void
    {
        $r = $this->getJson('/api/reports?month=2027-02')->assertOk()->json();
        $this->assertSame(['2026-09', '2026-10', '2026-11', '2026-12', '2027-01', '2027-02'], array_column($r['trend'], 'month'));
        $this->assertSame([0, 0, 0, []], [$r['income'], $r['expense'], $r['net'], $r['by_category']]);

        $this->getJson('/api/reports')->assertStatus(422);
    }
}
