<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. MASTER AKADEMIK & KEJURUAN
        Schema::create('academic_years', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 20); // e.g., 2026/2027
            $table->enum('semester', ['ganjil', 'genap']);
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 20)->unique();
            $table->string('name'); // Program Keahlian
            $table->timestamps();
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('program_id')->constrained('programs')->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name'); // Konsentrasi Keahlian
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->enum('type', ['kelas', 'bengkel', 'labor', 'masjid', 'lainnya'])->index();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->unsignedInteger('radius_meters')->default(50);
            $table->timestamps();
        });

        // 2. GURU, SISWA & KELAS
        Schema::create('teachers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nuptk', 30)->nullable()->unique();
            $table->string('full_name');
            $table->string('phone', 20)->nullable()->index();
            $table->jsonb('additional_tasks')->nullable(); // Tugas Tambahan (TTU)
            $table->timestamps();
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignUlid('major_id')->constrained('majors')->restrictOnDelete();
            $table->foreignUlid('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->unsignedTinyInteger('grade_level'); // 10, 11, 12, 13
            $table->string('name', 50); // e.g., XI RPL 1
            $table->timestamps();
            $table->index(['academic_year_id', 'major_id']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->foreignUlid('major_id')->constrained('majors')->restrictOnDelete();
            $table->string('nis', 25)->unique();
            $table->string('nisn', 25)->unique();
            $table->string('nik', 20)->nullable()->unique();
            $table->string('full_name')->index();
            $table->enum('gender', ['L', 'P']);
            $table->string('parent_name')->nullable();
            $table->string('parent_phone', 20)->nullable()->index(); // Untuk WA/Telegram Ortu
            $table->enum('status', ['aktif', 'pkl', 'lulus', 'mutasi', 'keluar'])->default('aktif')->index();
            $table->jsonb('face_descriptor')->nullable(); // Konsolidasi student_face_descriptors
            $table->jsonb('alumni_profile')->nullable();  // Konsolidasi alumnis & alumni_profiles
            $table->timestamps();
        });

        // 3. MAPEL & JADWAL
        Schema::create('subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->string('code', 25)->unique();
            $table->string('name');
            $table->enum('category', ['umum', 'kejuruan', 'projek_p5', 'muatan_lokal']);
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUlid('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignUlid('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->foreignUlid('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Senin .. 7=Minggu
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->index(['classroom_id', 'day_of_week']);
            $table->index(['teacher_id', 'day_of_week']);
        });

        // 4. PRESENSI MULTI-KANAL, IBADAH & IZIN (KONSOLIDASI)
        Schema::create('daily_attendances', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->date('date')->index();
            $table->enum('type', ['sekolah', 'ibadah', 'mbg'])->default('sekolah');
            $table->enum('status', ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'])->index();
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->string('photo_path')->nullable();
            $table->float('face_match_score')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'date', 'type']);
        });

        Schema::create('student_leaves', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('leave_category', ['harian', 'keluar_gerbang']); // Gabungan izin_siswas & gate_passes
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. PKL (PRAKERIN) & JURNAL HARIAN
        Schema::create('industries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->index();
            $table->text('address');
            $table->string('contact_person')->nullable();
            $table->string('phone', 20)->nullable();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->unsignedInteger('radius_meters')->default(100);
            $table->timestamps();
        });

        Schema::create('internships', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUlid('industry_id')->constrained('industries')->restrictOnDelete();
            $table->foreignUlid('supervisor_id')->constrained('teachers')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif')->index();
            $table->jsonb('tp_scores')->nullable();
            $table->timestamps();
        });

        Schema::create('internship_journals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('internship_id')->constrained('internships')->cascadeOnDelete();
            $table->date('date')->index();
            $table->text('activity_description');
            $table->string('photo_path')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->timestamps();
        });

        // 6. CBT UJIAN ONLINE
        Schema::create('exams', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignUlid('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->string('title');
            $table->string('token', 10)->unique();
            $table->unsignedInteger('duration_minutes');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->boolean('randomize_questions')->default(true);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->enum('type', ['pg', 'pg_kompleks', 'esai'])->default('pg');
            $table->text('question_text');
            $table->jsonb('options'); // [{key: 'A', text: '...', is_correct: true}]
            $table->decimal('weight', 5, 2)->default(1.00);
            $table->timestamps();
        });

        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->jsonb('answers')->nullable(); // Auto-save jawaban JSONB
            $table->unsignedTinyInteger('violation_count')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'student_id']);
        });

        // 7. SARPRAS / BENGKEL & BIMBINGAN KONSELING (BK)
        Schema::create('inventories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('room_id')->constrained('rooms')->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name')->index();
            $table->enum('category', ['alat_praktik', 'bahan_habis_pakai', 'aset_ruang']);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(2);
            $table->string('funding_source', 50)->nullable(); // BOS, DAK, APBD
            $table->timestamps();
        });

        Schema::create('inventory_loans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_id')->constrained('inventories')->restrictOnDelete();
            $table->foreignUlid('borrower_id')->constrained('users')->restrictOnDelete();
            $table->foreignUlid('schedule_id')->nullable()->constrained('schedules')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->dateTime('borrowed_at');
            $table->dateTime('expected_return_at');
            $table->dateTime('returned_at')->nullable();
            $table->enum('status', ['dipinjam', 'dikembalikan', 'rusak_hilang'])->default('dipinjam')->index();
            $table->timestamps();
        });

        Schema::create('student_violations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUlid('reported_by')->constrained('users')->restrictOnDelete();
            $table->date('incident_date')->index();
            $table->string('category');
            $table->text('description');
            $table->unsignedSmallInteger('points');
            $table->text('counseling_action')->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->timestamps();
        });

        // 8. NOTIFIKASI GATEWAY & PENGUMUMAN (ULID FIXED)
        Schema::create('announcements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('classroom_id')->nullable()->constrained('classrooms')->cascadeOnDelete();
            $table->foreignUlid('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('content');
            $table->boolean('broadcast_wa')->default(false);
            $table->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->enum('channel', ['whatsapp', 'telegram'])->index();
            $table->string('recipient', 50)->index();
            $table->text('message');
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued')->index();
            $table->jsonb('gateway_response')->nullable();
            $table->timestamps();
        });

        // PostgreSQL GIN Index untuk kueri JSONB super cepat
        DB::statement('CREATE INDEX idx_questions_options_gin ON questions USING GIN (options);');
        DB::statement('CREATE INDEX idx_exam_sessions_answers_gin ON exam_sessions USING GIN (answers);');
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('student_violations');
        Schema::dropIfExists('inventory_loans');
        Schema::dropIfExists('inventories');
        Schema::dropIfExists('exam_sessions');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('internship_journals');
        Schema::dropIfExists('internships');
        Schema::dropIfExists('industries');
        Schema::dropIfExists('student_leaves');
        Schema::dropIfExists('daily_attendances');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('students');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('academic_years');
    }
};