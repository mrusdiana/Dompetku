<?php

namespace Database\Seeders;

use App\Models\RecurringRule;
use App\Models\User;
use App\Services\RecurringRunner;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

// Data demo untuk screenshot dan video. Tanggal relatif terhadap hari ini.
// Akun demo hanya untuk lokal: demo@dompetku.test / demo12345.
class DemoSeeder extends Seeder
{
    public function run(RecurringRunner $runner): void
    {
        $user = User::updateOrCreate(['email' => 'demo@dompetku.test'], ['name' => 'Rani', 'password' => 'demo12345']);
        if ($user->wallets()->exists()) {
            $this->command?->warn('Data demo sudah ada; seeder dilewati.');

            return;
        }

        $w = collect([['Tunai', 'tunai', 300000], ['BCA', 'bank', 2500000], ['GoPay', 'e-wallet', 600000]])
            ->mapWithKeys(fn ($r) => [$r[0] => $user->wallets()->create(['name' => $r[0], 'type' => $r[1], 'initial_balance' => $r[2]])->id]);
        $c = collect([['Makan', 'pengeluaran'], ['Transportasi', 'pengeluaran'], ['Kuliah', 'pengeluaran'], ['Hiburan', 'pengeluaran'], ['Langganan', 'pengeluaran'], ['Gaji', 'pemasukan'], ['Kiriman', 'pemasukan']])
            ->mapWithKeys(fn ($r) => [$r[0] => $user->categories()->create(['name' => $r[0], 'type' => $r[1]])->id]);

        $today = CarbonImmutable::today();
        $day = fn (int $back) => $today->subDays($back)->toDateString();
        $transactions = [
            ['pengeluaran', 45000, 0, 'GoPay', 'Makan', 'Makan siang'],
            ['pengeluaran', 25000, 1, 'Tunai', 'Transportasi', 'Ojek ke kampus'],
            ['pengeluaran', 750000, 2, 'BCA', 'Kuliah', 'Buku semester'],
            ['pengeluaran', 120000, 3, 'GoPay', 'Hiburan', 'Nonton'],
            ['pengeluaran', 60000, 4, 'Tunai', 'Makan', null],
            ['pemasukan', 500000, 5, 'BCA', 'Kiriman', 'Kiriman orang tua'],
            ['pengeluaran', 380000, 6, 'BCA', 'Makan', 'Belanja bulanan'],
            ['pengeluaran', 35000, 9, 'Tunai', 'Transportasi', null],
            ['pengeluaran', 95000, 35, 'GoPay', 'Makan', null],
            ['pengeluaran', 150000, 38, 'BCA', 'Hiburan', 'Konser'],
            ['pemasukan', 400000, 40, 'BCA', 'Kiriman', null],
            ['pengeluaran', 600000, 65, 'BCA', 'Kuliah', 'UKT cicilan'],
            ['pengeluaran', 210000, 70, 'GoPay', 'Makan', null],
        ];
        foreach ($transactions as [$type, $amount, $back, $wallet, $category, $note]) {
            $user->transactions()->create(['type' => $type, 'amount' => $amount, 'transaction_date' => $day($back), 'wallet_id' => $w[$wallet], 'category_id' => $c[$category], 'note' => $note]);
        }
        $user->transfers()->create(['from_wallet_id' => $w['BCA'], 'to_wallet_id' => $w['GoPay'], 'amount' => 200000, 'transfer_date' => $day(2), 'note' => 'Top up']);

        foreach ([['Makan', 800000], ['Hiburan', 150000], ['Kuliah', 1000000]] as [$category, $limit]) {
            $user->budgets()->create(['category_id' => $c[$category], 'month' => $today->format('Y-m'), 'limit_amount' => $limit]);
        }

        // Jadwal gaji mulai 3 bulan lalu: runner langsung membuat transaksi yang sudah jatuh tempo.
        foreach ([['pemasukan', 1800000, 'BCA', 'Gaji', 'Gaji part-time', 1], ['pengeluaran', 55000, 'GoPay', 'Langganan', 'Langganan musik', 15]] as [$type, $amount, $wallet, $category, $note, $dom]) {
            $start = $today->subMonthsNoOverflow(3)->startOfMonth()->addDays($dom - 1);
            $rule = $user->recurringRules()->make(['type' => $type, 'amount' => $amount, 'wallet_id' => $w[$wallet], 'category_id' => $c[$category], 'note' => $note, 'start_date' => $start]);
            $rule->forceFill(['is_active' => true, 'occurrence' => 0, 'next_due_date' => $start])->save();
        }
        $created = $runner->run($user->id);

        $this->command?->info("Data demo dibuat ({$created} transaksi berulang). Masuk dengan demo@dompetku.test / demo12345.");
    }
}
