<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::create(['name' => 'Rani', 'email' => 'rani@x.test', 'password' => 'rahasia123']);
        Sanctum::actingAs($this->user);
    }

    private function wallet(array $data = []): array
    {
        return $this->postJson('/api/wallets', $data + ['name' => 'Tunai', 'type' => 'tunai', 'initial_balance' => 100000])->assertCreated()->json();
    }

    private function category(string $name = 'Makan', string $type = 'pengeluaran'): array
    {
        return $this->postJson('/api/categories', ['name' => $name, 'type' => $type])->assertCreated()->json();
    }

    private function addTransaction(int $wallet, int $category, string $type, int $amount, string $date): void
    {
        DB::table('transactions')->insert(['user_id' => $this->user->id, 'wallet_id' => $wallet, 'category_id' => $category, 'type' => $type, 'amount' => $amount, 'transaction_date' => $date]);
    }

    public function test_wallet_crud_returns_integer_amounts_and_balance(): void
    {
        $w = $this->wallet();
        $this->assertSame(['id' => $w['id'], 'name' => 'Tunai', 'type' => 'tunai', 'initial_balance' => 100000, 'balance' => 100000], $w);

        $this->putJson("/api/wallets/{$w['id']}", ['name' => 'Dompet Tunai', 'type' => 'tunai', 'initial_balance' => 50000])
            ->assertOk()->assertJsonPath('name', 'Dompet Tunai')->assertJsonPath('balance', 50000);

        $this->getJson('/api/wallets')->assertOk()->assertJsonCount(1);
        $this->deleteJson("/api/wallets/{$w['id']}")->assertNoContent();
        $this->getJson('/api/wallets')->assertJsonCount(0);
    }

    public function test_wallet_validation(): void
    {
        $this->wallet();

        $this->postJson('/api/wallets', ['name' => ' tunai ', 'type' => 'kripto', 'initial_balance' => 1.5])
            ->assertStatus(422)
            ->assertJsonPath('errors.type', 'Pilih jenis dompet.')
            ->assertJsonPath('errors.initial_balance', 'Saldo awal harus bilangan bulat.');

        $this->postJson('/api/wallets', ['name' => 'Tunai', 'type' => 'tunai', 'initial_balance' => 0])
            ->assertStatus(422)->assertJsonPath('errors.name', 'Nama dompet sudah dipakai.');
    }

    public function test_balance_counts_transactions_and_transfers_but_not_future_dates(): void
    {
        $tunai = $this->wallet()['id'];
        $bank = $this->wallet(['name' => 'Bank', 'type' => 'bank', 'initial_balance' => 0])['id'];
        $makan = $this->category()['id'];
        $gaji = $this->category('Gaji', 'pemasukan')['id'];
        $today = now()->toDateString();

        $this->addTransaction($tunai, $makan, 'pengeluaran', 150000, $today);
        $this->addTransaction($bank, $gaji, 'pemasukan', 500000, $today);
        $this->addTransaction($bank, $gaji, 'pemasukan', 999999, now()->addDay()->toDateString());
        DB::table('transfers')->insert(['user_id' => $this->user->id, 'from_wallet_id' => $tunai, 'to_wallet_id' => $bank, 'amount' => 20000, 'transfer_date' => $today]);

        $balances = collect($this->getJson('/api/wallets')->json())->pluck('balance', 'name')->all();
        // Tunai: 100.000 − 150.000 − 20.000 = −70.000 (boleh negatif). Bank: 500.000 + 20.000; transaksi besok belum dihitung.
        $this->assertSame(['Bank' => 520000, 'Tunai' => -70000], $balances);
    }

    public function test_wallet_in_use_cannot_be_deleted(): void
    {
        $w = $this->wallet()['id'];
        $this->addTransaction($w, $this->category()['id'], 'pengeluaran', 1000, now()->toDateString());

        $this->deleteJson("/api/wallets/{$w}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Dompet tidak bisa dihapus karena sudah punya transaksi, transfer, atau jadwal berulang.');
    }

    public function test_category_crud_and_unique_per_type(): void
    {
        $c = $this->category();
        $this->assertEquals(['id' => $c['id'], 'name' => 'Makan', 'type' => 'pengeluaran'], $c);

        $this->postJson('/api/categories', ['name' => 'Makan', 'type' => 'pengeluaran'])
            ->assertStatus(422)->assertJsonPath('errors.name', 'Nama kategori sudah dipakai.');
        // Nama sama di tipe lain boleh.
        $this->category('Makan', 'pemasukan');

        $this->putJson("/api/categories/{$c['id']}", ['name' => 'Makanan', 'type' => 'pengeluaran'])->assertOk()->assertJsonPath('name', 'Makanan');
        $this->deleteJson("/api/categories/{$c['id']}")->assertNoContent();
    }

    public function test_category_in_use_cannot_be_deleted_or_change_type(): void
    {
        $c = $this->category()['id'];
        $this->addTransaction($this->wallet()['id'], $c, 'pengeluaran', 1000, now()->toDateString());

        $this->putJson("/api/categories/{$c}", ['name' => 'Makan', 'type' => 'pemasukan'])
            ->assertStatus(422)->assertJsonPath('errors.type', 'Tipe tidak bisa diubah karena kategori sudah dipakai.');
        $this->deleteJson("/api/categories/{$c}")->assertStatus(409);
    }

    public function test_cannot_see_or_touch_another_users_data(): void
    {
        $w = $this->wallet()['id'];
        $c = $this->category()['id'];

        Sanctum::actingAs(User::create(['name' => 'Budi', 'email' => 'budi@x.test', 'password' => 'rahasia123']));

        $this->getJson('/api/wallets')->assertJsonCount(0);
        $this->getJson('/api/categories')->assertJsonCount(0);
        $this->putJson("/api/wallets/{$w}", ['name' => 'Curian', 'type' => 'tunai', 'initial_balance' => 0])->assertNotFound();
        $this->deleteJson("/api/wallets/{$w}")->assertNotFound();
        $this->putJson("/api/categories/{$c}", ['name' => 'Curian', 'type' => 'pengeluaran'])->assertNotFound();
        $this->deleteJson("/api/categories/{$c}")->assertNotFound()->assertJsonPath('message', 'Data tidak ditemukan.');
        // Nama sama milik pengguna lain tidak bentrok.
        $this->postJson('/api/wallets', ['name' => 'Tunai', 'type' => 'tunai', 'initial_balance' => 0])->assertCreated();
    }
}
