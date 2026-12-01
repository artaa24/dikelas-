<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Presensi & Logbook - {{ $classroom->name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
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
            font-size: 18px;
            text-transform: uppercase;
        }
        .header p {
            margin: 0;
            color: #555;
            font-size: 11px;
        }
        .info {
            margin-bottom: 20px;
        }
        .info table {
            width: 100%;
        }
        .info td {
            padding: 3px 0;
            font-size: 11px;
        }
        .info td.label {
            font-weight: bold;
            width: 130px;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #007cc3;
            margin-top: 20px;
            margin-bottom: 8px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 4px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 10px;
        }
        table.data th, table.data td {
            border: 1px solid #ccc;
            padding: 6px;
            text-align: left;
        }
        table.data th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #1e293b;
            text-align: center;
        }
        table.data td.center {
            text-align: center;
        }
        .footer-note {
            margin-top: 15px;
            font-size: 10px;
            color: #666;
            background-color: #f8fafc;
            padding: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Presensi & Logbook Kelas</h1>
        <p>DIKELAS - Learning Management System</p>
    </div>

    <div class="info">
        <table>
            <tr>
                <td class="label">Nama Kelas</td>
                <td>: {{ $classroom->name }} ({{ $classroom->code }})</td>
                <td class="label">Total Siswa</td>
                <td>: {{ $students->count() }} Orang</td>
            </tr>
            <tr>
                <td class="label">Pengajar / Guru</td>
                <td>: {{ $classroom->teacher->name ?? '-' }}</td>
                <td class="label">Total Pertemuan</td>
                <td>: {{ $logbooks->count() }} Pertemuan</td>
            </tr>
            <tr>
                <td class="label">Tanggal Cetak</td>
                <td>: {{ now()->format('d M Y, H:i') }}</td>
                <td class="label">Total Jam Mengajar</td>
                <td style="font-weight: bold; color: #16a34a;">: {{ $totalHours ?? 0 }} Jam (Untuk Honor Guru)</td>
            </tr>
        </table>
    </div>

    <div class="section-title">I. Rekapitulasi Presensi Siswa</div>
    <table class="data">
        <thead>
            <tr>
                <th rowspan="2" width="4%">No</th>
                <th rowspan="2" width="22%">Nama Siswa</th>
                @if($logbookCount > 0)
                    <th colspan="{{ $logbookCount }}" style="text-align: center;">Pertemuan Ke-</th>
                @endif
                <th colspan="4" style="text-align: center;">Total Status</th>
                <th rowspan="2" width="7%">% Kehadiran</th>
            </tr>
            <tr>
                @foreach($logbooks as $index => $logbook)
                    <th title="{{ $logbook->meeting_title }}">{{ $index + 1 }}</th>
                @endforeach
                <th width="4%">H</th>
                <th width="4%">I</th>
                <th width="4%">S</th>
                <th width="4%">A</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $index => $student)
                @php
                    $attMap = $student->attendances->keyBy('logbook_id');
                    $hadir = 0; $ijin = 0; $sakit = 0; $alpa = 0;
                @endphp
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $student->name }}</td>
                    
                    @foreach($logbooks as $logbook)
                        @php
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
                        @endphp
                        <td class="center">{{ $label }}</td>
                    @endforeach
                    
                    <td class="center" style="font-weight: bold; color: #16a34a;">{{ $hadir }}</td>
                    <td class="center" style="font-weight: bold; color: #ca8a04;">{{ $ijin }}</td>
                    <td class="center" style="font-weight: bold; color: #2563eb;">{{ $sakit }}</td>
                    <td class="center" style="font-weight: bold; color: #dc2626;">{{ $alpa }}</td>
                    @php
                        $pct = $logbookCount > 0 ? round(($hadir / $logbookCount) * 100) : 0;
                    @endphp
                    <td class="center" style="font-weight: bold; color: {{ $pct >= 75 ? '#16a34a' : '#dc2626' }};">{{ $pct }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 7 + $logbookCount }}" class="center">Tidak ada data siswa terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="footer-note">
        <strong>Keterangan Singkatan Status:</strong> 
        <span style="color:#16a34a; font-weight:bold; margin-left:8px;">H</span> = Hadir &nbsp;|&nbsp;
        <span style="color:#ca8a04; font-weight:bold;">I</span> = Ijin &nbsp;|&nbsp;
        <span style="color:#2563eb; font-weight:bold;">S</span> = Sakit &nbsp;|&nbsp;
        <span style="color:#dc2626; font-weight:bold;">A</span> = Alpa (Tidak Hadir)
    </div>

    <div class="section-title">II. Jurnal Logbook Pertemuan & Rekap Honor Mengajar</div>
    <table class="data">
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="18%">Judul Pertemuan</th>
                <th width="12%">Tanggal</th>
                <th width="9%">Jam Masuk</th>
                <th width="9%">Jam Keluar</th>
                <th width="12%">Durasi Mengajar</th>
                <th width="20%">Materi Pembelajaran</th>
                <th width="16%">Ringkasan Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logbooks as $index => $logbook)
                @php
                    $h = $logbook->attendances->where('status', 'hadir')->count();
                    $i = $logbook->attendances->where('status', 'ijin')->count();
                    $s = $logbook->attendances->where('status', 'sakit')->count();
                    $a = $logbook->attendances->where('status', 'alpa')->count();
                @endphp
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td style="font-weight: bold;">{{ $logbook->meeting_title }}</td>
                    <td class="center">{{ \Carbon\Carbon::parse($logbook->meeting_at)->format('d M Y') }}</td>
                    <td class="center">{{ $logbook->start_time ?? '08:00' }}</td>
                    <td class="center">{{ $logbook->end_time ?? '10:00' }}</td>
                    <td class="center" style="font-weight: bold; color: #16a34a;">{{ $logbook->duration_hours }} Jam</td>
                    <td>{{ $logbook->material ?? '-' }}</td>
                    <td class="center">
                        <span style="color:#16a34a; font-weight:bold;">H: {{ $h }}</span> | 
                        <span style="color:#ca8a04; font-weight:bold;">I: {{ $i }}</span> | 
                        <span style="color:#2563eb; font-weight:bold;">S: {{ $s }}</span> | 
                        <span style="color:#dc2626; font-weight:bold;">A: {{ $a }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center">Belum ada jurnal logbook pertemuan recorded.</td>
                </tr>
            @endforelse
        </tbody>
        @if($logbooks->count() > 0)
        <tfoot>
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="5" style="text-align: right; padding: 6px 10px;">TOTAL DURASI MENGAJAR GURU (HONORARIUM):</td>
                <td class="center" style="color: #16a34a; font-size: 11px;">{{ $totalHours ?? 0 }} Jam</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
        @endif
    </table>
</body>
</html>
