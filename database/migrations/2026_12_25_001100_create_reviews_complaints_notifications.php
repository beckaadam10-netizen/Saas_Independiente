<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('professional_profiles', function (Blueprint $table) {
            $table->timestamp('verification_requested_at')->nullable()->after('verified_at');
            $table->string('verification_note', 255)->nullable()->after('verification_requested_at');
        });

        // Calificaciones en ambos sentidos, una por contratación completada y autor.
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_hiring_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnDelete();
            $table->string('direction', 30); // client_to_professional | professional_to_client
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 1000)->nullable();
            $table->timestamp('hidden_at')->nullable(); // moderación
            $table->string('hidden_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['service_hiring_id', 'reviewer_id']);
            $table->index(['reviewee_id', 'direction']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_hiring_id')->constrained()->cascadeOnDelete();
            $table->foreignId('complainant_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30);
            $table->text('description');
            $table->string('status', 20)->default('open')->index(); // open | resolved | rejected
            $table->text('resolution')->nullable();
            $table->boolean('credits_refunded')->default(false);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['service_hiring_id', 'status']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        if (in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_range CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('reviews');
        Schema::table('professional_profiles', fn (Blueprint $t) => $t->dropColumn(['verification_requested_at', 'verification_note']));
    }
};
