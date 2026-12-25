<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->text('description');
            // Presupuesto propuesto por el cliente (Bs). Metaline no cobra ni administra este dinero.
            $table->decimal('budget', 10, 2);
            $table->date('needed_on')->nullable();
            // Ubicación exacta: PRIVADA. A los profesionales solo se les muestra aproximada.
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('address_label', 160)->nullable();
            $table->unsignedSmallInteger('radius_km');
            $table->string('status', 40)->index();
            $table->foreignId('selected_offer_id')->nullable(); // FK agregada abajo
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['category_id', 'status']);
        });

        Schema::create('service_request_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->string('path'); // disco privado
            $table->timestamps();
        });

        Schema::create('service_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('message', 1000)->nullable();
            $table->string('status', 20)->index();
            $table->timestamps();

            // Una oferta por profesional por solicitud (se edita o retira, no se duplica).
            $table->unique(['service_request_id', 'professional_profile_id'], 'offer_request_pro_unique');
        });

        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreign('selected_offer_id')->references('id')->on('service_offers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', fn (Blueprint $t) => $t->dropForeign(['selected_offer_id']));
        Schema::dropIfExists('service_offers');
        Schema::dropIfExists('service_request_attachments');
        Schema::dropIfExists('service_requests');
    }
};
