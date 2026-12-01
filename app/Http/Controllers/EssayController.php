<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\EssayAssignment;
use App\Models\EssayQuestion;
use App\Models\EssayAnswer;
use App\Models\EssaySubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EssayController extends Controller
{
    /**
     * Guru: Buat tugas esai baru
     */
    public function store(Request $request, int $classroomId)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'deadline_at' => 'nullable|date',
            'max_score'   => 'required|integer|min:1',
        ]);

        $essay = EssayAssignment::create([
            'classroom_id' => $classroomId,
            'teacher_id'   => Auth::id(),
            'title'        => $request->title,
            'description'  => $request->description,
            'max_score'    => $request->max_score,
            'deadline_at'  => $request->deadline_at,
        ]);

        return redirect()->route('essay.show', $essay->id)
            ->with('success', 'Tugas esai berhasil dibuat! Tambahkan soal sekarang.');
    }

    /**
     * Tampilkan halaman tugas esai (guru & siswa)
     */
    public function show(int $id)
    {
        $essay = EssayAssignment::with(['questions.answers', 'submissions', 'classroom', 'teacher'])
            ->findOrFail($id);

        $classroom  = $essay->classroom;
        $user       = Auth::user();
        $isTeacher  = $user->role->name === 'teacher';
        $isStudent  = $user->role->name === 'student';

        // Untuk siswa: ambil submission-nya dan jawaban per soal
        $mySubmission = null;
        $myAnswers    = [];
        if ($isStudent) {
            $mySubmission = EssaySubmission::where('essay_assignment_id', $id)
                ->where('student_id', $user->id)
                ->first();

            foreach ($essay->questions as $question) {
                $answer = EssayAnswer::where('essay_question_id', $question->id)
                    ->where('student_id', $user->id)
                    ->first();
                $myAnswers[$question->id] = $answer?->answer_text ?? '';
            }
        }

        return view('auth.essay.show', compact('essay', 'classroom', 'isTeacher', 'isStudent', 'mySubmission', 'myAnswers'));
    }

    /**
     * Guru: Tambah soal baru ke tugas esai
     */
    public function addQuestion(Request $request, int $essayId)
    {
        $request->validate([
            'question_text' => 'required|string',
        ]);

        $essay    = EssayAssignment::findOrFail($essayId);
        $maxOrder = $essay->questions()->max('order') ?? 0;

        EssayQuestion::create([
            'essay_assignment_id' => $essayId,
            'question_text'       => $request->question_text,
            'order'               => $maxOrder + 1,
        ]);

        return redirect()->route('essay.show', $essayId)
            ->with('success', 'Soal baru berhasil ditambahkan!');
    }

    /**
     * Guru: Hapus soal
     */
    public function deleteQuestion(int $questionId)
    {
        $question = EssayQuestion::findOrFail($questionId);
        $essayId  = $question->essay_assignment_id;
        $question->delete();

        return redirect()->route('essay.show', $essayId)
            ->with('success', 'Soal berhasil dihapus.');
    }

    /**
     * Siswa: Simpan / auto-save jawaban (AJAX atau form)
     */
    public function saveAnswer(Request $request, int $questionId)
    {
        $request->validate([
            'answer_text' => 'nullable|string',
        ]);

        $question = EssayQuestion::findOrFail($questionId);
        $studentId = Auth::id();

        // Pastikan submission ada (status draft)
        EssaySubmission::firstOrCreate(
            [
                'essay_assignment_id' => $question->essay_assignment_id,
                'student_id'          => $studentId,
            ],
            ['status' => 'draft']
        );

        EssayAnswer::updateOrCreate(
            ['essay_question_id' => $questionId, 'student_id' => $studentId],
            ['answer_text' => $request->answer_text ?? '']
        );

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Jawaban tersimpan.');
    }

    /**
     * Siswa: Submit tugas esai (final)
     */
    public function submit(Request $request, int $essayId)
    {
        $studentId = Auth::id();

        EssaySubmission::updateOrCreate(
            ['essay_assignment_id' => $essayId, 'student_id' => $studentId],
            ['status' => 'submitted', 'submitted_at' => now()]
        );

        return redirect()->route('essay.show', $essayId)
            ->with('success', 'Tugas esai berhasil dikumpulkan!');
    }

    /**
     * Guru: Tampilkan semua jawaban satu siswa untuk dinilai
     */
    public function gradeView(int $essayId, int $studentId)
    {
        $essay      = EssayAssignment::with(['questions', 'classroom'])->findOrFail($essayId);
        $student    = \App\Models\User::findOrFail($studentId);
        $submission = EssaySubmission::where('essay_assignment_id', $essayId)
            ->where('student_id', $studentId)
            ->firstOrFail();

        $answers = [];
        foreach ($essay->questions as $question) {
            $answer = EssayAnswer::where('essay_question_id', $question->id)
                ->where('student_id', $studentId)
                ->first();
            $answers[$question->id] = $answer?->answer_text ?? '(belum dijawab)';
        }

        return view('auth.essay.grade', compact('essay', 'student', 'submission', 'answers'));
    }

    /**
     * Guru: Simpan nilai & komentar untuk siswa
     */
    public function grade(Request $request, int $essayId, int $studentId)
    {
        $request->validate([
            'score'   => 'required|numeric|min:0',
            'comment' => 'nullable|string',
        ]);

        $essay = EssayAssignment::findOrFail($essayId);

        EssaySubmission::updateOrCreate(
            ['essay_assignment_id' => $essayId, 'student_id' => $studentId],
            [
                'score'      => min($request->score, $essay->max_score),
                'comment'    => $request->comment,
                'status'     => 'graded',
                'graded_at'  => now(),
            ]
        );

        return redirect()->route('essay.show', $essayId)
            ->with('success', 'Nilai berhasil disimpan!');
    }

    /**
     * Guru: Hapus tugas esai
     */
    public function destroy(int $id)
    {
        $essay = EssayAssignment::findOrFail($id);
        $classroomId = $essay->classroom_id;
        $essay->delete();

        return redirect()->route('classrooms.show', $classroomId)
            ->with('success', 'Tugas esai berhasil dihapus.');
    }
}
