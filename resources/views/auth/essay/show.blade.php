<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $essay->title }} - DIKELAS</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] flex h-screen overflow-hidden text-gray-800">

    @if(auth()->user()->isAdmin())
        @include('components.sidebar-admin', ['active' => ''])
    @elseif(auth()->user()->isTeacher())
        @include('components.sidebar-guru', ['active' => ''])
    @else
        @include('components.sidebar-student', ['active' => ''])
    @endif

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        {{-- Header --}}
        <div class="bg-white border-b border-gray-100 px-8 py-5 flex items-center justify-between flex-shrink-0">
            <div class="flex items-center gap-4">
                <a href="{{ route('classrooms.show', $classroom->id) }}" class="text-gray-400 hover:text-gray-700 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                </a>
                <div>
                    <p class="text-xs text-gray-400 font-medium">{{ $classroom->name }} &rsaquo; Tugas Esai</p>
                    <h1 class="text-xl font-bold text-gray-900">{{ $essay->title }}</h1>
                </div>
            </div>
            <div class="flex items-center gap-3">
                @if($essay->deadline_at)
                <span class="text-sm {{ now()->gt($essay->deadline_at) ? 'text-red-500' : 'text-gray-500' }} font-medium">
                    Tenggat: {{ \Carbon\Carbon::parse($essay->deadline_at)->isoFormat('D MMM YYYY, HH:mm') }}
                </span>
                @endif
                <span class="bg-blue-100 text-[#007cc3] text-xs font-bold px-3 py-1 rounded-full">Maks: {{ $essay->max_score }}</span>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto px-8 py-8">
            @if(session('success'))
            <div class="mb-6 bg-green-50 text-green-700 border border-green-200 rounded-xl p-4 text-sm font-medium">{{ session('success') }}</div>
            @endif
            @if(session('error'))
            <div class="mb-6 bg-red-50 text-red-600 border border-red-200 rounded-xl p-4 text-sm font-medium">{{ session('error') }}</div>
            @endif

            @if($essay->description)
            <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5 mb-6">
                <p class="text-sm font-semibold text-[#007cc3] mb-1">Instruksi</p>
                <p class="text-sm text-gray-700">{{ $essay->description }}</p>
            </div>
            @endif

            {{-- ============================================================ --}}
            {{-- VIEW: GURU --}}
            {{-- ============================================================ --}}
            @if($isTeacher)

            {{-- Daftar Soal --}}
            <div class="mb-8">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-gray-900">Daftar Soal</h2>
                    <button onclick="document.getElementById('addQuestionForm').classList.toggle('hidden')" class="bg-[#007cc3] text-white font-bold text-sm py-2 px-4 rounded-xl hover:bg-blue-700 transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Soal
                    </button>
                </div>

                {{-- Form Tambah Soal --}}
                <div id="addQuestionForm" class="hidden mb-4 bg-blue-50 border border-blue-100 rounded-2xl p-5">
                    <form action="{{ route('essay.questions.add', $essay->id) }}" method="POST">
                        @csrf
                        <label class="block text-sm font-medium text-gray-700 mb-2">Teks Soal Baru</label>
                        <textarea name="question_text" rows="3" required class="w-full px-4 py-2 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-[#007cc3] text-sm" placeholder="Tuliskan soal esai..."></textarea>
                        <div class="flex justify-end gap-2 mt-3">
                            <button type="button" onclick="document.getElementById('addQuestionForm').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-100">Batal</button>
                            <button type="submit" class="px-5 py-2 text-sm rounded-xl bg-[#007cc3] text-white font-bold hover:bg-blue-700 transition">Tambah Soal</button>
                        </div>
                    </form>
                </div>

                <div class="space-y-4">
                    @forelse($essay->questions as $i => $question)
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start gap-3 flex-1">
                                <span class="bg-[#007cc3] text-white text-xs font-bold px-2.5 py-1 rounded-lg flex-shrink-0">Soal {{ $i + 1 }}</span>
                                <p class="text-gray-800 text-sm leading-relaxed">{{ $question->question_text }}</p>
                            </div>
                            <form action="{{ route('essay.questions.delete', $question->id) }}" method="POST" onsubmit="return confirm('Hapus soal ini?')" class="ml-3">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-gray-300 hover:text-red-500 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                    @empty
                    <div class="bg-white rounded-2xl border border-dashed border-gray-200 p-10 text-center">
                        <p class="text-gray-400 text-sm">Belum ada soal. Klik "Tambah Soal" untuk mulai.</p>
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- Daftar Jawaban Siswa --}}
            <div>
                <h2 class="text-lg font-bold text-gray-900 mb-4">Jawaban Siswa ({{ $essay->submissions->count() }})</h2>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-xs border-b border-gray-100">
                            <tr>
                                <th class="px-5 py-3 text-left">Siswa</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-center">Nilai</th>
                                <th class="px-5 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($classroom->students as $student)
                            @php
                                $sub = $essay->submissions->firstWhere('student_id', $student->id);
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-8 w-8 rounded-full bg-[#007cc3] text-white font-bold flex items-center justify-center text-xs">{{ strtoupper(substr($student->name,0,1)) }}</div>
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $student->name }}</p>
                                            <p class="text-xs text-gray-400">{{ $student->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    @if(!$sub)
                                    <span class="bg-gray-100 text-gray-500 text-xs font-bold px-2.5 py-1 rounded-full">Belum Mengerjakan</span>
                                    @elseif($sub->status === 'draft')
                                    <span class="bg-yellow-100 text-yellow-700 text-xs font-bold px-2.5 py-1 rounded-full">Draft</span>
                                    @elseif($sub->status === 'submitted')
                                    <span class="bg-blue-100 text-blue-700 text-xs font-bold px-2.5 py-1 rounded-full">Dikumpulkan</span>
                                    @else
                                    <span class="bg-green-100 text-green-700 text-xs font-bold px-2.5 py-1 rounded-full">Sudah Dinilai</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-center font-bold {{ $sub && $sub->score !== null ? 'text-green-600' : 'text-gray-300' }}">
                                    {{ $sub && $sub->score !== null ? $sub->score . ' / ' . $essay->max_score : '-' }}
                                </td>
                                <td class="px-5 py-3 text-center">
                                    @if($sub && in_array($sub->status, ['submitted', 'graded']))
                                    <a href="{{ route('essay.grade.view', [$essay->id, $student->id]) }}" class="bg-[#007cc3] text-white text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-blue-700 transition">
                                        {{ $sub->status === 'graded' ? 'Edit Nilai' : 'Nilai' }}
                                    </a>
                                    @else
                                    <span class="text-gray-300 text-xs">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="py-8 text-center text-gray-400">Belum ada siswa terdaftar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @endif {{-- END TEACHER --}}

            {{-- ============================================================ --}}
            {{-- VIEW: SISWA --}}
            {{-- ============================================================ --}}
            @if($isStudent)
            @php $isSubmitted = $mySubmission && in_array($mySubmission->status, ['submitted','graded']); @endphp

            {{-- Status submission --}}
            @if($mySubmission && $mySubmission->status === 'graded')
            <div class="mb-6 bg-green-50 border border-green-200 rounded-2xl p-5">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="font-bold text-green-800 text-lg">Tugas Sudah Dinilai</p>
                        <p class="text-green-700 text-sm mt-1">Guru telah memberikan nilai untuk tugas esai kamu.</p>
                        @if($mySubmission->comment)
                        <div class="mt-3 bg-white rounded-xl p-4 border border-green-100">
                            <p class="text-xs font-semibold text-gray-500 mb-1">Komentar Guru:</p>
                            <p class="text-sm text-gray-700">{{ $mySubmission->comment }}</p>
                        </div>
                        @endif
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-black text-green-700">{{ $mySubmission->score }}</p>
                        <p class="text-xs text-gray-400">dari {{ $essay->max_score }}</p>
                    </div>
                </div>
            </div>
            @elseif($mySubmission && $mySubmission->status === 'submitted')
            <div class="mb-6 bg-blue-50 border border-blue-200 rounded-2xl p-4">
                <p class="font-bold text-blue-800">Tugas Sudah Dikumpulkan</p>
                <p class="text-blue-600 text-sm">Menunggu penilaian dari guru. Kamu tidak dapat mengubah jawaban lagi.</p>
            </div>
            @endif

            {{-- Soal & Jawaban --}}
            <div class="space-y-6">
                @forelse($essay->questions as $i => $question)
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-blue-50/60 border-b border-blue-100">
                        <div class="flex items-start gap-3">
                            <span class="bg-[#007cc3] text-white text-xs font-bold px-2.5 py-1 rounded-lg flex-shrink-0">Soal {{ $i + 1 }}</span>
                            <p class="text-gray-800 font-medium text-sm leading-relaxed">{{ $question->question_text }}</p>
                        </div>
                    </div>
                    <div class="p-5">
                        <label class="block text-xs font-semibold text-gray-500 mb-2 uppercase tracking-wide">Jawaban Kamu</label>
                        @if($isSubmitted)
                        <div class="bg-gray-50 rounded-xl p-4 text-sm text-gray-700 min-h-[80px] whitespace-pre-wrap">{{ $myAnswers[$question->id] ?? '(tidak dijawab)' }}</div>
                        @else
                        <textarea
                            id="answer-{{ $question->id }}"
                            class="w-full border border-gray-200 rounded-xl p-4 text-sm focus:outline-none focus:ring-2 focus:ring-[#007cc3] resize-none transition min-h-[100px]"
                            rows="4"
                            placeholder="Tuliskan jawabanmu di sini..."
                            onblur="autoSave({{ $question->id }}, this.value)"
                        >{{ $myAnswers[$question->id] ?? '' }}</textarea>
                        <p class="text-xs text-gray-400 mt-1 text-right" id="status-{{ $question->id }}">Belum tersimpan</p>
                        @endif
                    </div>
                </div>
                @empty
                <div class="bg-white rounded-2xl border border-dashed border-gray-200 p-10 text-center">
                    <p class="text-gray-400 text-sm">Guru belum menambahkan soal.</p>
                </div>
                @endforelse
            </div>

            @if(!$isSubmitted && $essay->questions->count() > 0)
            <div class="mt-8 flex justify-end">
                <form action="{{ route('essay.submit', $essay->id) }}" method="POST" onsubmit="return confirm('Kumpulkan tugas esai? Kamu tidak bisa mengubah jawaban setelah dikumpulkan.')">
                    @csrf
                    <button type="submit" class="bg-[#007cc3] text-white font-bold py-3 px-8 rounded-xl hover:bg-blue-700 transition shadow-md">
                        Kumpulkan Tugas
                    </button>
                </form>
            </div>
            @endif

            @endif {{-- END STUDENT --}}
        </div>
    </main>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function autoSave(questionId, value) {
            const statusEl = document.getElementById('status-' + questionId);
            if (statusEl) statusEl.textContent = 'Menyimpan...';

            fetch(`/essay-questions/${questionId}/answer`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ answer_text: value })
            })
            .then(res => res.json())
            .then(data => {
                if (statusEl) statusEl.textContent = 'Tersimpan';
                setTimeout(() => { if (statusEl) statusEl.textContent = ''; }, 2000);
            })
            .catch(() => {
                if (statusEl) statusEl.textContent = 'Gagal simpan';
            });
        }
    </script>
</body>
</html>
