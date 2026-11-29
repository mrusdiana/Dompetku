<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Diterjemahkan dari database/schema.sql (PRD bagian 7).
// Nominal DECIMAL agar tidak ada galat pembulatan; nominal > 0 divalidasi di Form Request.
// restrictOnDelete menolak hapus dompet/kategori yang masih dipakai (PRD FR-2, FR-3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->enum('type', ['tunai', 'bank', 'e-wallet']);
            $table->decimal('initial_balance', 15, 2)->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->enum('type', ['pemasukan', 'pengeluaran']);
            $table->timestamps();
            $table->unique(['user_id', 'type', 'name']);
        });

        Schema::create('recurring_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['pemasukan', 'pengeluaran']);
            $table->decimal('amount', 15, 2);
            $table->string('note')->nullable();
            // Hanya bulanan (PRD OQ-9); tanggal 29–31 jatuh ke hari terakhir bulan pendek.
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_due_date');
            $table->unsignedInteger('occurrence')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'next_due_date']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['pemasukan', 'pengeluaran']);
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date');
            $table->string('note')->nullable();
            $table->foreignId('recurring_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->timestamps();
            // Mencegah transaksi ganda jika proses berulang berjalan dua kali (FR-6.5).
            $table->unique(['recurring_rule_id', 'due_date']);
            $table->index(['user_id', 'transaction_date']);
        });

        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->foreignId('to_wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('transfer_date');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'transfer_date']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->char('month', 7)->comment('Format YYYY-MM');
            $table->decimal('limit_amount', 15, 2);
            $table->timestamps();
            $table->unique(['user_id', 'category_id', 'month']);
        });
    }

    public function down(): void
    {
        foreach (['budgets', 'transfers', 'transactions', 'recurring_rules', 'categories', 'wallets'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
