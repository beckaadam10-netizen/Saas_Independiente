<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una billetera por profesional. El saldo es un entero de créditos, nunca negativo.
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('balance')->default(0);
            $table->timestamps();
        });

        // Libro de créditos: solo inserción. Cada fila guarda el saldo antes y después.
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->string('type', 40)->index();
            $table->integer('amount'); // + acredita, − debita
            $table->unsignedInteger('balance_before');
            $table->unsignedInteger('balance_after');
            $table->string('reason', 255);
            $table->string('reference_type', 120)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('status', 20)->default('completed');
            $table->string('idempotency_key', 120)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['wallet_id', 'id']);
            $table->index(['reference_type', 'reference_id']);
        });

        // Tarifas en créditos con vigencia: cambiar un precio crea una versión nueva.
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->index();
            $table->string('name', 120);
            $table->unsignedInteger('credits');
            $table->timestamp('valid_from');
            $table->timestamp('valid_to')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['code', 'valid_from']);
        });

        // Devoluciones: como máximo una por cobro, con su movimiento compensatorio.
        Schema::create('credit_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_transaction_id')->unique()->constrained('wallet_transactions')->restrictOnDelete();
            $table->foreignId('refund_transaction_id')->unique()->constrained('wallet_transactions')->restrictOnDelete();
            $table->string('reason', 255);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Defensa adicional en MySQL 8 / MariaDB 10.2+: coherencia de cada línea del libro.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT wt_balance_math CHECK (CAST(balance_before AS SIGNED) + amount = CAST(balance_after AS SIGNED))');
            DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT wt_amount_nonzero CHECK (amount <> 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_refunds');
        Schema::dropIfExists('pricing_rules');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
