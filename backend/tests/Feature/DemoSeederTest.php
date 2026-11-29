<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_demo_data_once_and_demo_account_can_log_in(): void
    {
        $this->travelTo('2026-11-15');
        $this->seed();
        $this->seed();

        $user = User::where('email', 'demo@dompetku.test')->firstOrFail();
        $this->assertSame(3, $user->wallets()->count());
        // 13 transaksi manual + gaji (Agu–Nov) + langganan (Agu–Nov) = 21.
        $this->assertSame(21, $user->transactions()->count());

        $token = $this->postJson('/api/login', ['email' => 'demo@dompetku.test', 'password' => 'demo12345'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/dashboard')->assertOk()->assertJsonCount(3, 'budgets');
    }
}
