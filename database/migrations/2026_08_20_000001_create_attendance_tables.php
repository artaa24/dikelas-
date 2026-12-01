<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // =====================================================
        // PRESENSI: Logbook pertemuan (diisi guru)
        // =====================================================
        Schema::create('attendance_logbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained('classrooms')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
            $table->string('meeting_title')->default('Pertemuan'); // Judul pertemuan
            $table->text('material')->nullable();                   // Materi yang dibahas
            $table->timestamp('meeting_at');                        // Tanggal & waktu
            $table->timestamps();

            $table->index('classroom_id', 'idx_logbook_classroom');
            $table->index('meeting_at', 'idx_logbook_meeting_at');
        });

        // =====================================================
        // PRESENSI: Data kehadiran per siswa per logbook
        // =====================================================
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logbook_id')->constrained('attendance_logbooks')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['hadir', 'ijin', 'sakit', 'alpa'])->default('alpa');
            $table->text('note')->nullable(); // Catatan opsional (misal: surat dokter)
            $table->timestamps();

            $table->unique(['logbook_id', 'student_id'], 'unique_attendance');
            $table->index('student_id', 'idx_attendance_student');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_logbooks');
    }
};
