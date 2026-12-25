<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->decimal('price_bs', 10, 2);
            $table->unsignedInteger('credits');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Pago con comprobante a revisar. Compartido por recargas (F8) y Premium (F9).
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('payable_type', 120);
            $table->unsignedBigInteger('payable_id');
            $table->decimal('amount_bs', 10, 2);
            $table->string('method', 30); // qr | bank_transfer
            $table->string('reference', 80);
            // Referencia normalizada (sin espacios ni guiones, mayúsculas): impide reusar el mismo pago.
            $table->string('reference_key', 80);
            $table->string('proof_path'); // disco privado
            $table->string('status', 20)->index(); // pending | approved | rejected | cancelled
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['method', 'reference_key'], 'payment_reference_unique');
            $table->unique(['payable_type', 'payable_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('recharges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('credit_package_id')->nullable()->constrained()->nullOnDelete();
            // Copia del paquete al momento de comprar: cambios posteriores no la alteran.
            $table->string('package_name', 80);
            $table->decimal('price_bs', 10, 2);
            $table->unsignedInteger('credits');
            $table->string('status', 20)->index(); // pending | approved | rejected | cancelled
            $table->foreignId('wallet_transaction_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recharges');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('credit_packages');
    }
};
