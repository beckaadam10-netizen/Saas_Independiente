<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique(); // ANNUAL_PREMIUM
            $table->string('name', 80);
            $table->decimal('price_bs', 10, 2);
            $table->unsignedSmallInteger('duration_days');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Beneficios configurables. Límites numéricos, banderas y listas (JSON) en `value`.
        Schema::create('premium_benefits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('premium_plan_id')->constrained()->cascadeOnDelete();
            $table->string('code', 60);
            $table->string('label', 120);
            $table->string('type', 10); // int | bool | json
            $table->string('value', 500);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['premium_plan_id', 'code']);
        });

        Schema::create('premium_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('premium_plan_id')->constrained()->restrictOnDelete();
            // Copia del plan al comprar.
            $table->decimal('price_bs', 10, 2);
            $table->unsignedSmallInteger('duration_days');
            $table->string('status', 20)->index(); // pending | active | expired | suspended | cancelled
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable()->index();
            $table->string('suspension_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_subscriptions');
        Schema::dropIfExists('premium_benefits');
        Schema::dropIfExists('premium_plans');
    }
};
