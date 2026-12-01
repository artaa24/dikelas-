<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLogbook;
use App\Models\Attendance;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * Simpan logbook baru (guru) + sekaligus isi presensi siswa
     */
    public function store(Request $request, int $classroomId)
    {
        $classroom = Classroom::findOrFail($classroomId);

        $request->validate([
            'meeting_title' => 'required|string|max:255',
            'material'      => 'nullable|string',
            'meeting_at'    => 'required|date',
            'start_time'    => 'nullable|string',
            'end_time'      => 'nullable|string',
        ]);

        $logbook = AttendanceLogbook::create([
            'classroom_id'  => $classroomId,
            'teacher_id'    => Auth::id(),
            'meeting_title' => $request->meeting_title,
            'material'      => $request->material,
            'meeting_at'    => $request->meeting_at,
            'start_time'    => $request->start_time ?? '08:00',
            'end_time'      => $request->end_time ?? '10:00',
        ]);

        // Simpan presensi per siswa jika dikirim
        if ($request->has('attendance')) {
            foreach ($request->attendance as $studentId => $status) {
                Attendance::create([
                    'logbook_id' => $logbook->id,
                    'student_id' => $studentId,
                    'status'     => $status,
                    'time_in'    => $request->time_in[$studentId] ?? ($request->start_time ?? '08:00'),
                    'time_out'   => $request->time_out[$studentId] ?? ($request->end_time ?? '10:00'),
                    'note'       => $request->notes[$studentId] ?? null,
                ]);
            }
        }

        return redirect()->route('classrooms.show', $classroomId)
            ->with('success', 'Logbook pertemuan berhasil disimpan!');
    }

    /**
     * Update presensi siswa di logbook tertentu
     */
    public function updateAttendance(Request $request, int $logbookId)
    {
        $logbook = AttendanceLogbook::findOrFail($logbookId);

        if ($request->filled('start_time') || $request->filled('end_time')) {
            $logbook->update([
                'start_time' => $request->start_time ?? $logbook->start_time,
                'end_time'   => $request->end_time ?? $logbook->end_time,
            ]);
        }

        if ($request->has('attendance')) {
            foreach ($request->attendance as $studentId => $status) {
                Attendance::updateOrCreate(
                    ['logbook_id' => $logbookId, 'student_id' => $studentId],
                    [
                        'status'   => $status,
                        'time_in'  => $request->time_in[$studentId] ?? ($request->start_time ?? $logbook->start_time),
                        'time_out' => $request->time_out[$studentId] ?? ($request->end_time ?? $logbook->end_time),
                        'note'     => $request->notes[$studentId] ?? null,
                    ]
                );
            }
        }

        return redirect()->route('classrooms.show', $logbook->classroom_id)
            ->with('success', 'Presensi & Logbook berhasil diperbarui!');
    }

    /**
     * Hapus logbook (cascade hapus presensi juga)
     */
    public function destroy(int $id)
    {
        $logbook = AttendanceLogbook::findOrFail($id);
        $classroomId = $logbook->classroom_id;
        $logbook->delete();

        return redirect()->route('classrooms.show', $classroomId)
            ->with('success', 'Pertemuan berhasil dihapus.');
    }

    /**
     * Export presensi kelas ke PDF
     */
    public function exportPdf(int $classroomId)
    {
        $classroom = Classroom::findOrFail($classroomId);
        $logbooks = AttendanceLogbook::where('classroom_id', $classroomId)->orderBy('meeting_at', 'asc')->get();
        $logbookCount = $logbooks->count();
        $students = $classroom->students()->with('attendances')->get();
        $totalHours = $logbooks->sum(fn($l) => $l->duration_hours);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.attendance-export', compact('classroom', 'logbooks', 'logbookCount', 'students', 'totalHours'))
            ->setPaper('a4', 'landscape');
        
        $fileName = 'Presensi_' . \Illuminate\Support\Str::slug($classroom->name) . '.pdf';
        
        return $pdf->download($fileName);
    }

    /**
     * Export presensi kelas ke Excel (file native .xlsx murni)
     */
    public function exportExcel(int $classroomId)
    {
        $classroom = Classroom::findOrFail($classroomId);
        $logbooks = AttendanceLogbook::where('classroom_id', $classroomId)->orderBy('meeting_at', 'asc')->get();
        $logbookCount = $logbooks->count();
        $students = $classroom->students()->with('attendances')->get();
        $totalHours = $logbooks->sum(fn($l) => $l->duration_hours);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Presensi & Logbook');

        // Header Title
        $sheet->setCellValue('A1', 'LAPORAN PRESENSI & LOGBOOK KELAS');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('007CC3'));
        $sheet->setCellValue('A2', 'DIKELAS - Learning Management System');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('555555'));

        // Info Metadata
        $sheet->setCellValue('A4', 'Nama Kelas:')->setCellValue('B4', $classroom->name . ' (' . $classroom->code . ')');
        $sheet->setCellValue('D4', 'Total Siswa:')->setCellValue('E4', $students->count() . ' Orang');
        $sheet->setCellValue('A5', 'Pengajar:')->setCellValue('B5', $classroom->teacher->name ?? '-');
        $sheet->setCellValue('D5', 'Total Pertemuan:')->setCellValue('E5', $logbookCount . ' Pertemuan');
        $sheet->setCellValue('A6', 'Tanggal Cetak:')->setCellValue('B6', now()->format('d M Y, H:i'));
        $sheet->setCellValue('D6', 'Total Jam Mengajar:')->setCellValue('E6', $totalHours . ' Jam (Untuk Honor Guru)');

        $sheet->getStyle('A4:A6')->getFont()->setBold(true);
        $sheet->getStyle('D4:D6')->getFont()->setBold(true);
        $sheet->getStyle('E6')->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('16A34A'))->setBold(true);

        // Section I: Rekapitulasi Presensi Siswa
        $sheet->setCellValue('A8', 'I. Rekapitulasi Presensi Siswa');
        $sheet->getStyle('A8')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('007CC3'));

        // Table Header
        $row = 10;
        $sheet->setCellValue('A' . $row, 'No');
        $sheet->setCellValue('B' . $row, 'Nama Siswa');
        
        $colIndex = 3; // Column C
        foreach ($logbooks as $index => $logbook) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . $row, 'P' . ($index + 1));
            $colIndex++;
        }

        $hCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex++);
        $iCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex++);
        $sCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex++);
        $aCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex++);
        $pctCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);

        $sheet->setCellValue($hCol . $row, 'H');
        $sheet->setCellValue($iCol . $row, 'I');
        $sheet->setCellValue($sCol . $row, 'S');
        $sheet->setCellValue($aCol . $row, 'A');
        $sheet->setCellValue($pctCol . $row, '% Kehadiran');

        $lastHeaderCol = $pctCol;
        $headerRange = 'A' . $row . ':' . $lastHeaderCol . $row;
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('F1F5F9');
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Data Siswa
        $row++;
        $startDataRow = $row;
        foreach ($students as $sIndex => $student) {
            $sheet->setCellValue('A' . $row, $sIndex + 1);
            $sheet->setCellValue('B' . $row, $student->name);

            $attMap = $student->attendances->keyBy('logbook_id');
            $hadir = 0; $ijin = 0; $sakit = 0; $alpa = 0;

            $colIdx = 3;
            foreach ($logbooks as $logbook) {
                $att = $attMap->get($logbook->id);
                $status = $att ? $att->status : 'alpa';
                if ($status == 'hadir') $hadir++;
                elseif ($status == 'ijin') $ijin++;
                elseif ($status == 'sakit') $sakit++;
                else $alpa++;

                $label = match($status) {
                    'hadir' => 'H',
                    'ijin' => 'I',
                    'sakit' => 'S',
                    'alpa' => 'A',
                    default => '-'
                };

                $cLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                $sheet->setCellValue($cLetter . $row, $label);
                $sheet->getStyle($cLetter . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $colIdx++;
            }

            $cLetterH = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
            $cLetterI = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
            $cLetterS = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
            $cLetterA = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
            $cLetterPct = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);

            $sheet->setCellValue($cLetterH . $row, $hadir);
            $sheet->setCellValue($cLetterI . $row, $ijin);
            $sheet->setCellValue($cLetterS . $row, $sakit);
            $sheet->setCellValue($cLetterA . $row, $alpa);

            $pct = $logbookCount > 0 ? round(($hadir / $logbookCount) * 100) . '%' : '0%';
            $sheet->setCellValue($cLetterPct . $row, $pct);

            $sheet->getStyle($cLetterH . $row . ':' . $cLetterPct . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $row++;
        }
        $endDataRow = max($startDataRow, $row - 1);

        // Borders for Table 1
        $table1Range = 'A10:' . $lastHeaderCol . $endDataRow;
        $sheet->getStyle($table1Range)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Section II: Jurnal Logbook Pertemuan & Honor Guru
        $row += 2;
        $sheet->setCellValue('A' . $row, 'II. Jurnal Logbook Pertemuan & Rekap Honor Mengajar');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('007CC3'));

        $row += 2;
        $logHeaderRow = $row;
        $sheet->setCellValue('A' . $row, 'No');
        $sheet->setCellValue('B' . $row, 'Judul Pertemuan');
        $sheet->setCellValue('C' . $row, 'Tanggal');
        $sheet->setCellValue('D' . $row, 'Jam Masuk');
        $sheet->setCellValue('E' . $row, 'Jam Keluar');
        $sheet->setCellValue('F' . $row, 'Durasi Mengajar (Jam)');
        $sheet->setCellValue('G' . $row, 'Materi Pembelajaran');
        $sheet->setCellValue('H' . $row, 'Ringkasan Kehadiran Siswa');

        $logHeaderRange = 'A' . $logHeaderRow . ':H' . $logHeaderRow;
        $sheet->getStyle($logHeaderRange)->getFont()->setBold(true);
        $sheet->getStyle($logHeaderRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('F1F5F9');
        $sheet->getStyle($logHeaderRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $row++;
        $startLogDataRow = $row;
        foreach ($logbooks as $index => $logbook) {
            $h = $logbook->attendances->where('status', 'hadir')->count();
            $i = $logbook->attendances->where('status', 'ijin')->count();
            $s = $logbook->attendances->where('status', 'sakit')->count();
            $a = $logbook->attendances->where('status', 'alpa')->count();

            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $logbook->meeting_title);
            $sheet->setCellValue('C' . $row, \Carbon\Carbon::parse($logbook->meeting_at)->format('d M Y'));
            $sheet->setCellValue('D' . $row, $logbook->start_time ?? '08:00');
            $sheet->setCellValue('E' . $row, $logbook->end_time ?? '10:00');
            $sheet->setCellValue('F' . $row, $logbook->duration_hours . ' Jam');
            $sheet->setCellValue('G' . $row, $logbook->material ?? '-');
            $sheet->setCellValue('H' . $row, "H: {$h} | I: {$i} | S: {$s} | A: {$a}");

            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $row . ':F' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $row)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('16A34A'));

            $row++;
        }
        $endLogDataRow = max($startLogDataRow, $row - 1);

        // Row Total Durasi Jam Mengajar
        $row++;
        $sheet->setCellValue('A' . $row, 'TOTAL DURASI MENGAJAR GURU (HONORARIUM):');
        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->setCellValue('F' . $row, $totalHours . ' Jam');
        $sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F' . $row)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('DCFCE7');

        // Borders for Table 2
        $table2Range = 'A' . $logHeaderRow . ':H' . $endLogDataRow;
        $sheet->getStyle($table2Range)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Auto-size columns A to H
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Presensi_' . \Illuminate\Support\Str::slug($classroom->name) . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
