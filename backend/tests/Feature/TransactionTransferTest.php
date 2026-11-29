<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private int $tunai;

    private int $bank;

    private int $makan;

    private int $gaji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::create(['name' => 'Rani', 'email' => 'rani@x.test', 'password' => 'rahasia123']);
        Sanctum::actingAs($this->user);
        $this->tunai = $this->postJson('/api/wallets', ['name' => 'Tunai', 'type' => 'tunai', 'initial_balance' => 100000])->json('id');
        $this->bank = $this->postJson('/api/wallets', ['name' => 'Bank', 'type' => 'bank', 'initial_balance' => 0])->json('id');
        $this->makan = $this->postJson('/api/categories', ['name' => 'Makan', 'type' => 'pengeluaran'])->json('id');
        $this->gaji = $this->postJson('/api/categories', ['name' => 'Gaji', 'type' => 'pemasukan'])->json('id');
    }

    private function tx(array $data = [])
    {
        return $this->postJson('/api/transactions', $data + ['type' => 'pengeluaran', 'amount' => 25000, 'transaction_date' => '2026-11-05', 'wallet_id' => $this->tunai, 'category_id' => $this->makan, 'note' => '  Nasi goreng ']);
    }

    public function test_create_transaction_returns_contract_shape(): void
    {
        $res = $this->tx()->assertCreated();
        $res->assertExactJson([
            'data' => [
                'id' => $res->json('data.id'), 'type' => 'pengeluaran', 'amount' => 25000, 'transaction_date' => '2026-11-05', 'note' => 'Nasi goreng',
                'wallet_id' => $this->tunai, 'category_id' => $this->makan, 'wallet' => 'Tunai', 'category' => 'Makan', 'recurring_rule_id' => null,
            ],
            'warning' => null,
        ]);
    }

    public function test_transaction_validation(): void
    {
        $this->tx(['amount' => 0, 'transaction_date' => '05/11/2026'])
            ->assertStatus(422)
            ->assertJsonPath('errors.amount', 'Nominal harus bilangan bulat lebih dari 0.')
            ->assertJsonPath('errors.transaction_date', 'Format tanggal tidak valid.');

        $this->tx(['amount' => 1500.5])->assertStatus(422)->assertJsonPath('errors.amount', 'Nominal harus bilangan bulat lebih dari 0.');
        $this->tx(['category_id' => $this->gaji])->assertStatus(422)->assertJsonPath('errors.category_id', 'Kategori tidak sesuai dengan tipe transaksi.');
    }

    public function test_cannot_use_another_users_wallet_or_category(): void
    {
        Sanctum::actingAs(User::create(['name' => 'Budi', 'email' => 'budi@x.test', 'password' => 'rahasia123']));

        $this->tx()->assertStatus(422)
            ->assertJsonPath('errors.wallet_id', 'Pilih dompet.')
            ->assertJsonPath('errors.category_id', 'Pilih kategori.');
    }

    public function test_negative_balance_saves_with_warning(): void
    {
        $this->tx(['amount' => 150000])->assertCreated()->assertJsonPath('warning', 'Saldo Tunai sekarang negatif.');
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_list_filters_sorts_and_paginates(): void
    {
        for ($d = 1; $d <= 12; $d++) {
            $this->tx(['transaction_date' => sprintf('2026-11-%02d', $d)]);
        }
        $this->tx(['transaction_date' => '2026-10-31']);
        $this->tx(['type' => 'pemasukan', 'category_id' => $this->gaji, 'wallet_id' => $this->bank, 'transaction_date' => '2026-11-20']);

        $page1 = $this->getJson('/api/transactions?month=2026-11')->assertOk()->json();
        $this->assertSame([13, 2, 1], [$page1['total'], $page1['last_page'], $page1['page']]);
        $this->assertCount(10, $page1['data']);
        $this->assertSame('2026-11-20', $page1['data'][0]['transaction_date']);

        $this->getJson('/api/transactions?month=2026-11&page=2')->assertJsonCount(3, 'data');
        $this->getJson('/api/transactions?month=2026-11&wallet_id='.$this->bank)->assertJsonPath('total', 1);
        $this->getJson('/api/transactions?category_id='.$this->makan)->assertJsonPath('total', 13);
        $this->getJson('/api/transactions?month=11-2026')->assertStatus(422);
    }

    public function test_update_and_delete_transaction(): void
    {
        $id = $this->tx()->json('data.id');

        $this->putJson("/api/transactions/{$id}", ['type' => 'pemasukan', 'amount' => 500000, 'transaction_date' => '2026-11-06', 'wallet_id' => $this->bank, 'category_id' => $this->gaji])
            ->assertOk()->assertJsonPath('data.wallet', 'Bank')->assertJsonPath('data.note', null);

        $this->deleteJson("/api/transactions/{$id}")->assertNoContent();
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_another_users_transaction_is_not_found(): void
    {
        $id = $this->tx()->json('data.id');
        Sanctum::actingAs(User::create(['name' => 'Budi', 'email' => 'budi@x.test', 'password' => 'rahasia123']));

        $this->getJson('/api/transactions')->assertJsonPath('total', 0);
        $this->deleteJson("/api/transactions/{$id}")->assertNotFound();
    }

    public function test_transfer_crud_and_balances(): void
    {
        $res = $this->postJson('/api/transfers', ['from_wallet_id' => $this->tunai, 'to_wallet_id' => $this->bank, 'amount' => 30000, 'transfer_date' => '2026-11-02', 'note' => 'Setor'])
            ->assertCreated()->assertJsonPath('data.from', 'Tunai')->assertJsonPath('data.to', 'Bank')->assertJsonPath('warning', null);

        $balances = collect($this->getJson('/api/wallets')->json())->pluck('balance', 'name')->all();
        $this->assertSame(['Bank' => 30000, 'Tunai' => 70000], $balances);

        $id = $res->json('data.id');
        $this->putJson("/api/transfers/{$id}", ['from_wallet_id' => $this->tunai, 'to_wallet_id' => $this->bank, 'amount' => 200000, 'transfer_date' => '2026-11-02'])
            ->assertOk()->assertJsonPath('warning', 'Saldo Tunai sekarang negatif.');

        $this->getJson('/api/transfers')->assertJsonCount(1)->assertJsonPath('0.amount', 200000);
        $this->deleteJson("/api/transfers/{$id}")->assertNoContent();
    }

    public function test_transfer_validation(): void
    {
        $this->postJson('/api/transfers', ['from_wallet_id' => $this->tunai, 'to_wallet_id' => $this->tunai, 'amount' => -5, 'transfer_date' => ''])
            ->assertStatus(422)
            ->assertJsonPath('errors.to_wallet_id', 'Dompet tujuan harus berbeda dari dompet asal.')
            ->assertJsonPath('errors.amount', 'Nominal harus bilangan bulat lebih dari 0.')
            ->assertJsonPath('errors.transfer_date', 'Tanggal wajib diisi.');

        $this->postJson('/api/transfers', ['from_wallet_id' => 999, 'to_wallet_id' => $this->bank, 'amount' => 1, 'transfer_date' => '2026-11-02'])
            ->assertStatus(422)->assertJsonPath('errors.from_wallet_id', 'Pilih dompet asal.');
    }
}
