<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubicación guardada del cliente (punto de partida de búsquedas y solicitudes).
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('location_lat', 10, 7)->nullable()->after('phone');
            $table->decimal('location_lng', 10, 7)->nullable()->after('location_lat');
            $table->string('location_label', 120)->nullable()->after('location_lng');
        });

        // Zona de atención: círculo (centro + radio) donde el profesional trabaja.
        Schema::create('service_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('radius_km');
            $table->timestamps();

            $table->index(['lat', 'lng']);
        });

        // Horario semanal (weekday: 1 = lunes … 7 = domingo, ISO-8601).
        Schema::create('professional_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();

            $table->index(['professional_profile_id', 'weekday'], 'prof_avail_weekday_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_availabilities');
        Schema::dropIfExists('service_areas');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['location_lat', 'location_lng', 'location_label']));
    }
};
