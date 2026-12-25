<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            // Plazo para que el profesional elegido confirme o rechace.
            $table->timestamp('confirmation_due_at')->nullable()->after('expires_at')->index();
        });

        Schema::create('service_hirings', function (Blueprint $table) {
            $table->id();
            // Una contratación por solicitud y por oferta: impide un segundo cobro.
            $table->foreignId('service_request_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('service_offer_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('professional_profile_id')->constrained()->restrictOnDelete();
            // Precio acordado (referencial: lo paga el cliente directo al profesional).
            $table->decimal('agreed_amount', 10, 2);
            $table->unsignedInteger('credits_charged');
            $table->foreignId('wallet_transaction_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->timestamp('confirmed_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['professional_profile_id', 'status']);
            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_hirings');
        Schema::table('service_requests', fn (Blueprint $t) => $t->dropColumn('confirmation_due_at'));
    }
};
