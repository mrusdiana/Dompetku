<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiBasicsTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_endpoint_without_token_returns_contract_401(): void
    {
        $this->getJson('/api/me')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Sesi berakhir, silakan masuk lagi.']);
    }

    public function test_unknown_endpoint_returns_contract_404(): void
    {
        $this->getJson('/api/tidak-ada')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data tidak ditemukan.']);
    }

    public function test_validation_errors_use_one_message_per_field(): void
    {
        Route::post('/api/_validasi', fn () => request()->validate(['amount' => 'required|integer']));

        $this->postJson('/api/_validasi', [])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Periksa kembali isian formulir.')
            ->assertJsonPath('errors.amount', fn ($v) => is_string($v));
    }

    public function test_wallet_in_use_cannot_be_deleted_at_database_level(): void
    {
        $now = now();
        $user = DB::table('users')->insertGetId(['name' => 'A', 'email' => 'a@x.test', 'password' => 'x', 'created_at' => $now]);
        $wallet = DB::table('wallets')->insertGetId(['user_id' => $user, 'name' => 'Tunai', 'type' => 'tunai']);
        $category = DB::table('categories')->insertGetId(['user_id' => $user, 'name' => 'Makan', 'type' => 'pengeluaran']);
        DB::table('transactions')->insert(['user_id' => $user, 'wallet_id' => $wallet, 'category_id' => $category, 'type' => 'pengeluaran', 'amount' => 1000, 'transaction_date' => '2026-11-10']);

        $this->expectException(QueryException::class);
        DB::table('wallets')->where('id', $wallet)->delete();
    }
}
