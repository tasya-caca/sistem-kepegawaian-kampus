<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kepegawaian & Kehadiran Unika</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1F082E; }
        .head { background: #29093C; color: #FFFFFF; padding: 12px 16px; border-bottom: 4px solid #FFCD00; margin-bottom: 14px; }
        .head h2 { margin: 0; color: #FDE047; font-size: 14px; }
        .head p { margin: 3px 0 0; font-size: 10px; color: #EFE4F7; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #FAF7FC; border: 1px solid #E2CCF0; padding: 6px; text-align: left; font-size: 9px; text-transform: uppercase; color: #43125F; }
        td { border: 1px solid #E5E7EB; padding: 5px 6px; }
        .center { text-align: center; }
    </style>
</head>
<body>
    <div class="head">
        <h2>UNIVERSITAS KATOLIK SOEGIJAPRANATA SEMARANG</h2>
        <p>Laporan Rekapitulasi Pegawai &amp; Kehadiran &middot; Unit: {{ $unitNama }} &middot; Periode: {{ \Carbon\Carbon::create()->month($bulan)->translatedFormat('F') }} {{ $tahun }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIP</th>
                <th>Nama Pegawai</th>
                <th>Unit Kerja</th>
                <th>Jabatan</th>
                <th class="center">Hadir</th>
                <th class="center">Telat</th>
                <th class="center">Izin</th>
                <th class="center">Sakit</th>
                <th class="center">Alpa</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rekap as $idx => $r)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ $r['pegawai']->nip }}</td>
                    <td>{{ $r['pegawai']->nama_bergelar }}</td>
                    <td>{{ $r['pegawai']->unitKerja?->nama }}</td>
                    <td>{{ $r['pegawai']->ringkasan_jabatan }}</td>
                    <td class="center">{{ $r['hadir'] }}</td>
                    <td class="center">{{ $r['terlambat'] }}</td>
                    <td class="center">{{ $r['izin'] }}</td>
                    <td class="center">{{ $r['sakit'] }}</td>
                    <td class="center">{{ $r['alpa'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
