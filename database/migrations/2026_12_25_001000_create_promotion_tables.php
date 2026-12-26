<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo de promociones. El precio en créditos vive en pricing_rules (mismo `code`).
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('type', 20); // featured | specialty | cv
            $table->unsignedSmallInteger('duration_hours');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Promoción comprada o activada por un profesional.
        Schema::create('promotion_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('promotion_id')->constrained()->restrictOnDelete();
            $table->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            // DATETIME: MariaDB/MySQL sin explicit_defaults_for_timestamp no admite dos TIMESTAMP NOT NULL sin default.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->index();
            $table->unsignedInteger('credits_charged')->default(0);
            $table->boolean('included_by_premium')->default(false);
            $table->foreignId('wallet_transaction_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active')->index(); // active | expired
            $table->timestamps();

            $table->index(['professional_profile_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_campaigns');
        Schema::dropIfExists('promotions');
    }
};
