<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('icon', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('room_type_facility', function (Blueprint $table): void {
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->primary(['room_type_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_type_facility');
        Schema::dropIfExists('facilities');
    }
};
