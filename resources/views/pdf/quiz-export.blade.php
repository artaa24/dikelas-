<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Soal Kuis - {{ $quiz->title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #007cc3;
            padding-bottom: 10px;
        }
        .header h1 {
            color: #007cc3;
            margin: 0 0 5px 0;
            font-size: 24px;
        }
        .header p {
            margin: 0;
            color: #555;
            font-size: 14px;
        }
        .info {
            margin-bottom: 20px;
        }
        .info table {
            width: 100%;
        }
        .info td {
            padding: 3px 0;
        }
        .info td.label {
            font-weight: bold;
            width: 120px;
        }
        .question-block {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .question-content {
            margin-bottom: 10px;
            font-weight: bold;
        }
        .options {
            list-style-type: none;
            padding-left: 20px;
            margin: 0;
        }
        .option {
            margin-bottom: 5px;
        }
        .option.correct {
            font-weight: bold;
            color: #065f46;
        }
        .meta {
            font-size: 12px;
            color: #777;
            margin-top: 5px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Soal Kuis: {{ $quiz->title }}</h1>
        <p>DIKELAS - Learning Management System</p>
    </div>

    <div class="info">
        <table>
            <tr>
                <td class="label">Kelas</td>
                <td>: {{ $quiz->classroom->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Deskripsi</td>
                <td>: {{ $quiz->description ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Durasi</td>
                <td>: {{ $quiz->duration_minutes }} Menit</td>
            </tr>
            <tr>
                <td class="label">Total Poin</td>
                <td>: {{ $quiz->questions->sum('points') }}</td>
            </tr>
        </table>
    </div>

    @forelse($quiz->questions as $index => $question)
        <div class="question-block">
            <div class="question-content">
                {{ $index + 1 }}. {!! nl2br(e($question->content)) !!}
            </div>
            <ul class="options">
                @foreach($question->options as $option)
                    <li class="option {{ $option->is_correct ? 'correct' : '' }}">
                        {{ $option->label }}. {!! nl2br(e($option->content)) !!}
                        @if($option->is_correct)
                            <span style="color: #065f46;">(Jawaban Benar)</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="meta">
                Poin: {{ $question->points }}
            </div>
        </div>
    @empty
        <p style="text-align: center; color: #777;">Belum ada soal pada kuis ini.</p>
    @endforelse
</body>
</html>
