<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->ulid('id')->primary();
                $table->string('key')->unique();
                $table->jsonb('value')->nullable();
                $table->string('group')->default('general')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_calendars')) {
            Schema::create('school_calendars', function (Blueprint $table) {
                $table->ulid('id')->primary();
                $table->foreignUlid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
                $table->string('title'); // Contoh: Libur Idul Fitri / Classmeeting Semester Ganjil
                $table->enum('type', ['holiday', 'non_teaching'])->index();
                $table->date('start_date')->index();
                $table->date('end_date')->index();
                $table->jsonb('classroom_ids')->nullable(); // Kosong/null = berlaku untuk semua kelas
                $table->boolean('require_gate_attendance')->default(false); // Classmeeting tetap wajib absen gerbang, Libur = false
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_calendars');
        Schema::dropIfExists('settings');
    }
};