<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Parámetros configurables por administración (clave/valor tipado).
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('type', 20)->default('string'); // string|int|decimal|bool|json
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('professional_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline', 120)->nullable();
            $table->text('bio')->nullable();
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->string('photo_path')->nullable();
            $table->string('city', 80)->nullable();
            $table->boolean('is_available')->default(false);
            // Solo administración: la verificación no se vende.
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // Experiencia laboral y formación (type: work|education).
        Schema::create('professional_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('title', 150);
            $table->string('organization', 150)->nullable();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('professional_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('issuer', 150)->nullable();
            $table->date('issued_on')->nullable();
            $table->string('file_path')->nullable(); // disco privado
            $table->timestamp('verified_at')->nullable(); // solo administración
            $table->timestamps();
        });

        Schema::create('professional_portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('image_path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_portfolios');
        Schema::dropIfExists('professional_certifications');
        Schema::dropIfExists('professional_experiences');
        Schema::dropIfExists('professional_profiles');
        Schema::dropIfExists('platform_settings');
    }
};
