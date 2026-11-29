<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecurringTest extends TestCase
{
    use RefreshDatabase;

    private int $bank;

    private int $gaji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-15 10:00:00');
        Sanctum::actingAs(User::create(['name' => 'Rani', 'email' => 'rani@x.test', 'password' => 'rahasia123']));
        $this->bank = $this->postJson('/api/wallets', ['name' => 'Bank', 'type' => 'bank', 'initial_balance' => 0])->json('id');
        $this->gaji = $this->postJson('/api/categories', ['name' => 'Gaji', 'type' => 'pemasukan'])->json('id');
    }

    private function rule(array $data = [])
    {
        return $this->postJson('/api/recurring-rules', $data + ['type' => 'pemasukan', 'amount' => 3000000, 'wallet_id' => $this->bank, 'category_id' => $this->gaji, 'start_date' => '2026-08-31', 'note' => 'Gaji']);
    }

    private function dates(): array
    {
        return DB::table('transactions')->orderBy('transaction_date')->pluck('transaction_date')->all();
    }

    public function test_create_backfills_missed_months_and_clamps_day_31(): void
    {
        $id = $this->rule()->assertCreated()
            ->assertJsonPath('next_due_date', '2026-11-30')
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('wallet', 'Bank')
            ->json('id');

        $this->assertSame(['2026-08-31', '2026-09-30', '2026-10-31'], $this->dates());
        $this->getJson('/api/transactions')->assertJsonPath('data.0.recurring_rule_id', $id);
    }

    public function test_command_is_idempotent_and_returns_to_day_31_after_february(): void
    {
        $this->rule(['start_date' => '2027-01-31']);
        $this->assertSame([], $this->dates());

        $this->travelTo('2027-03-31 08:00:00');
        $this->artisan('recurring:run')->expectsOutput('3 transaksi berulang dibuat.')->assertSuccessful();
        $this->artisan('recurring:run')->expectsOutput('0 transaksi berulang dibuat.');

        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31'], $this->dates());
    }

    public function test_end_date_stops_the_schedule(): void
    {
        $this->rule(['start_date' => '2026-08-10', 'end_date' => '2026-10-10'])
            ->assertJsonPath('is_finished', true);

        $this->travelTo('2027-02-01');
        $this->artisan('recurring:run');
        $this->assertSame(['2026-08-10', '2026-09-10', '2026-10-10'], $this->dates());
    }

    public function test_paused_rule_skips_the_paused_period_when_resumed(): void
    {
        $id = $this->rule(['start_date' => '2026-11-20'])->json('id');
        $this->patchJson("/api/recurring-rules/{$id}/toggle")->assertJsonPath('is_active', false);

        $this->travelTo('2027-01-25');
        $this->artisan('recurring:run');
        $this->assertSame([], $this->dates());

        $this->patchJson("/api/recurring-rules/{$id}/toggle")
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('next_due_date', '2027-02-20');
        $this->assertSame([], $this->dates());
    }

    public function test_update_keeps_existing_transactions_and_start_change_restarts(): void
    {
        $id = $this->rule()->json('id');
        $payload = ['type' => 'pemasukan', 'amount' => 3500000, 'wallet_id' => $this->bank, 'category_id' => $this->gaji, 'start_date' => '2026-08-31'];

        $this->putJson("/api/recurring-rules/{$id}", $payload)->assertOk()->assertJsonPath('amount', 3500000);
        $this->assertSame([3000000], DB::table('transactions')->distinct()->pluck('amount')->map(fn ($a) => (int) $a)->all());

        $this->putJson("/api/recurring-rules/{$id}", ['start_date' => '2026-12-01'] + $payload)->assertJsonPath('next_due_date', '2026-12-01');
        $this->assertCount(3, $this->dates());
    }

    public function test_delete_keeps_transactions_and_blocks_wallet_delete_while_active(): void
    {
        $id = $this->rule()->json('id');
        $this->deleteJson("/api/wallets/{$this->bank}")->assertStatus(409);

        $this->deleteJson("/api/recurring-rules/{$id}")->assertNoContent();
        $this->assertSame(3, DB::table('transactions')->whereNull('recurring_rule_id')->count());
    }

    public function test_due_rules_run_when_user_opens_the_app_without_cron(): void
    {
        $this->rule();
        $this->travelTo('2026-12-31');

        // Tanpa recurring:run, membuka dashboard sudah membuat jatuh tempo 30 Nov dan 31 Des.
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('income', 3000000);
        $this->assertSame(['2026-08-31', '2026-09-30', '2026-10-31', '2026-11-30', '2026-12-31'], $this->dates());
    }

    public function test_validation_and_ownership(): void
    {
        $this->rule(['start_date' => '2026-11-10', 'end_date' => '2026-11-01', 'amount' => 0])
            ->assertStatus(422)
            ->assertJsonPath('errors.end_date', 'Tanggal akhir tidak boleh sebelum tanggal mulai.')
            ->assertJsonPath('errors.amount', 'Nominal harus bilangan bulat lebih dari 0.');
        $this->rule(['start_date' => ''])->assertStatus(422)->assertJsonPath('errors.start_date', 'Tanggal wajib diisi.');
        $this->rule(['type' => 'pengeluaran'])->assertStatus(422)->assertJsonPath('errors.category_id', 'Kategori tidak sesuai dengan tipe transaksi.');

        $id = $this->rule()->json('id');
        Sanctum::actingAs(User::create(['name' => 'Budi', 'email' => 'budi@x.test', 'password' => 'rahasia123']));
        $this->getJson('/api/recurring-rules')->assertExactJson([]);
        $this->patchJson("/api/recurring-rules/{$id}/toggle")->assertNotFound();
        $this->deleteJson("/api/recurring-rules/{$id}")->assertNotFound();
    }
}
