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
        // TUGAS ESAI: Header tugas esai (dibuat guru)
        // =====================================================
        Schema::create('essay_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained('classrooms')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('max_score')->default(100);
            $table->timestamp('deadline_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('classroom_id', 'idx_essay_classroom');
        });

        // =====================================================
        // TUGAS ESAI: Kolom soal (1 row = 1 soal)
        // =====================================================
        Schema::create('essay_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('essay_assignment_id')->constrained('essay_assignments')->onDelete('cascade');
            $table->text('question_text');         // Isi soal
            $table->unsignedInteger('order')->default(1); // Urutan soal
            $table->timestamps();

            $table->index('essay_assignment_id', 'idx_eq_assignment');
        });

        // =====================================================
        // TUGAS ESAI: Jawaban siswa per soal
        // =====================================================
        Schema::create('essay_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('essay_question_id')->constrained('essay_questions')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->longText('answer_text')->nullable(); // Jawaban siswa
            $table->timestamps();

            $table->unique(['essay_question_id', 'student_id'], 'unique_essay_answer');
            $table->index('student_id', 'idx_ea_student');
        });

        // =====================================================
        // TUGAS ESAI: Submission + Penilaian guru per siswa
        // =====================================================
        Schema::create('essay_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('essay_assignment_id')->constrained('essay_assignments')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['draft', 'submitted', 'graded'])->default('draft');
            $table->decimal('score', 5, 2)->nullable();      // Nilai yang diberikan guru
            $table->text('comment')->nullable();              // Komentar/feedback guru
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['essay_assignment_id', 'student_id'], 'unique_essay_submission');
            $table->index('status', 'idx_es_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('essay_submissions');
        Schema::dropIfExists('essay_answers');
        Schema::dropIfExists('essay_questions');
        Schema::dropIfExists('essay_assignments');
    }
};
