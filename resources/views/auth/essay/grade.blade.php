<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilai Esai - {{ $student->name }} - DIKELAS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] flex h-screen overflow-hidden text-gray-800">

    @include('components.sidebar-guru', ['active' => ''])

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        {{-- Header --}}
        <div class="bg-white border-b border-gray-100 px-8 py-5 flex items-center gap-4 flex-shrink-0">
            <a href="{{ route('essay.show', $essay->id) }}" class="text-gray-400 hover:text-gray-700 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <p class="text-xs text-gray-400">{{ $essay->title }} &rsaquo; Penilaian</p>
                <h1 class="text-xl font-bold text-gray-900">Nilai Tugas: {{ $student->name }}</h1>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto px-8 py-8 max-w-4xl mx-auto w-full">
            @if(session('success'))
            <div class="mb-6 bg-green-50 text-green-700 border border-green-200 rounded-xl p-4 text-sm font-medium">{{ session('success') }}</div>
            @endif

            {{-- Info Siswa & Status --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 mb-6 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <div class="h-12 w-12 rounded-2xl bg-[#007cc3] text-white font-black flex items-center justify-center text-lg">
                        {{ strtoupper(substr($student->name,0,1)) }}
                    </div>
                    <div>
                        <p class="font-bold text-gray-900">{{ $student->name }}</p>
                        <p class="text-sm text-gray-400">{{ $student->email }}</p>
                    </div>
                </div>
                <div class="text-right">
                    @if($submission->status === 'graded')
                    <span class="bg-green-100 text-green-700 text-xs font-bold px-3 py-1 rounded-full">Sudah Dinilai</span>
                    @else
                    <span class="bg-blue-100 text-blue-700 text-xs font-bold px-3 py-1 rounded-full">Menunggu Penilaian</span>
                    @endif
                    @if($submission->submitted_at)
                    <p class="text-xs text-gray-400 mt-1">Dikumpulkan: {{ \Carbon\Carbon::parse($submission->submitted_at)->isoFormat('D MMM YYYY, HH:mm') }}</p>
                    @endif
                </div>
            </div>

            {{-- Jawaban Siswa Per Soal --}}
            <div class="space-y-5 mb-8">
                <h2 class="font-bold text-gray-900">Jawaban Siswa</h2>
                @foreach($essay->questions as $i => $question)
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-blue-50/60 border-b border-blue-100">
                        <div class="flex items-start gap-3">
                            <span class="bg-[#007cc3] text-white text-xs font-bold px-2.5 py-1 rounded-lg flex-shrink-0">Soal {{ $i + 1 }}</span>
                            <p class="text-gray-800 font-medium text-sm leading-relaxed">{{ $question->question_text }}</p>
                        </div>
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Jawaban:</p>
                        <div class="bg-gray-50 rounded-xl p-4 text-sm text-gray-700 min-h-[60px] whitespace-pre-wrap leading-relaxed">
                            {{ $answers[$question->id] ?? '(tidak dijawab)' }}
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Form Penilaian --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="font-bold text-gray-900 mb-5 flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#007cc3]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    Berikan Nilai & Komentar
                </h2>
                <form action="{{ route('essay.grade', [$essay->id, $student->id]) }}" method="POST">
                    @csrf
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nilai <span class="text-gray-400 font-normal">(maks {{ $essay->max_score }})</span></label>
                            <div class="flex items-center gap-4">
                                <input type="number" name="score" min="0" max="{{ $essay->max_score }}" value="{{ $submission->score ?? '' }}" required
                                    class="w-36 px-4 py-3 border border-gray-300 rounded-xl text-2xl font-black text-center focus:ring-2 focus:ring-[#007cc3] outline-none"
                                    placeholder="0">
                                <span class="text-gray-400 font-bold text-lg">/ {{ $essay->max_score }}</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Komentar / Feedback <span class="text-gray-400 font-normal">(opsional)</span></label>
                            <textarea name="comment" rows="4"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#007cc3] outline-none text-sm resize-none"
                                placeholder="Tuliskan komentar atau saran untuk siswa...">{{ $submission->comment ?? '' }}</textarea>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 mt-6">
                        <a href="{{ route('essay.show', $essay->id) }}" class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50 transition">Kembali</a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#007cc3] text-white font-bold text-sm hover:bg-blue-700 transition shadow-md">
                            Simpan Nilai
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
