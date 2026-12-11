<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji {{ $slip->nip_snapshot }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1F082E; margin: 0; padding: 24px; }
        .header { border-bottom: 4px solid #FFCD00; padding-bottom: 12px; margin-bottom: 18px; }
        .header-top { background: #29093C; color: #FFFFFF; padding: 14px 18px; border-radius: 6px; }
        .univ { font-size: 15px; font-weight: bold; color: #FDE047; margin: 0; }
        .sub { font-size: 10px; color: #EFE4F7; margin-top: 3px; }
        .title-box { text-align: center; margin: 16px 0; }
        .title-box h2 { margin: 0; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: #29093C; }
        .title-box p { margin: 3px 0 0; font-size: 11px; color: #4B5563; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .info-table td { padding: 4px 6px; font-size: 11px; }
        .grid-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .grid-table th { background: #FAF7FC; border: 1px solid #E2CCF0; padding: 7px 10px; text-align: left; font-size: 10px; text-transform: uppercase; color: #43125F; }
        .grid-table td { border: 1px solid #E5E7EB; padding: 7px 10px; }
        .text-right { text-align: right; }
        .total-box { background: #29093C; color: #FFFFFF; padding: 12px 16px; border-radius: 6px; margin-top: 10px; }
        .total-table { width: 100%; border-collapse: collapse; }
        .total-amount { font-size: 16px; font-weight: bold; color: #FDE047; text-align: right; }
        .footer { margin-top: 28px; width: 100%; font-size: 10px; color: #4B5563; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-top">
            <p class="univ">UNIVERSITAS KATOLIK SOEGIJAPRANATA SEMARANG</p>
            <div class="sub">Biro Administrasi Keuangan (BAK) &middot; Jl. Pawiyatan Luhur IV/1, Bendan Duwur, Semarang 50234</div>
        </div>
    </div>

    <div class="title-box">
        <h2>Slip Gaji &amp; Remunerasi Pegawai</h2>
        <p>Periode: <strong>{{ $slip->penggajian->periode_label }}</strong></p>
    </div>

    <table class="info-table">
        <tr>
            <td width="18%"><strong>Nama Pegawai</strong></td>
            <td width="35%">: {{ $slip->nama_snapshot }}</td>
            <td width="18%"><strong>Unit Kerja</strong></td>
            <td width="29%">: {{ $slip->unit_snapshot }}</td>
        </tr>
        <tr>
            <td><strong>NIP</strong></td>
            <td>: {{ $slip->nip_snapshot }}</td>
            <td><strong>Jabatan</strong></td>
            <td>: {{ $slip->jabatan_snapshot }}</td>
        </tr>
        <tr>
            <td><strong>Kategori</strong></td>
            <td>: {{ strtoupper($slip->tipe_pegawai_snapshot) }}</td>
            <td><strong>Rekening Bank</strong></td>
            <td>: {{ $slip->pegawai?->nama_bank ?? '-' }} ({{ $slip->pegawai?->no_rekening ?? '-' }})</td>
        </tr>
        <tr>
            <td><strong>Kehadiran</strong></td>
            <td>: {{ $slip->hari_hadir }} Hari Hadir (Terlambat: {{ $slip->jumlah_terlambat }}x, Alpa: {{ $slip->jumlah_alpa }}x)</td>
            <td><strong>Beban Mengajar</strong></td>
            <td>: {{ $slip->tipe_pegawai_snapshot === 'dosen' ? $slip->total_sks . ' SKS Terverifikasi' : '-' }}</td>
        </tr>
    </table>

    <table class="grid-table">
        <thead>
            <tr>
                <th width="65%">Komponen Pendapatan</th>
                <th width="35%" class="text-right">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($slip->rincian_json['pendapatan'] ?? [] as $item)
                <tr>
                    <td>{{ $item['nama'] }}</td>
                    <td class="text-right">{{ number_format($item['nominal'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="grid-table">
        <thead>
            <tr>
                <th width="65%">Komponen Potongan</th>
                <th width="35%" class="text-right">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($slip->rincian_json['potongan'] ?? [] as $item)
                <tr>
                    <td>{{ $item['nama'] }}</td>
                    <td class="text-right">- {{ number_format($item['nominal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2">Tidak ada potongan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="total-box">
        <table class="total-table">
            <tr>
                <td>
                    <div style="font-size: 11px; color: #D1D5DB;">TOTAL GAJI BERSIH DITERIMA</div>
                    <div style="font-size: 9px; color: #9CA3AF; margin-top: 2px;">Status Slip: {{ strtoupper($slip->penggajian->status) }}</div>
                </td>
                <td class="total-amount">Rp {{ number_format($slip->total_diterima, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <table class="footer">
        <tr>
            <td width="60%">
                Dokumen ini diterbitkan secara elektronik melalui SIMPEG Unika Soegijapranata.<br>
                Tanggal Cetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
            </td>
            <td width="40%" style="text-align: right;">
                Semarang, {{ ($slip->penggajian->released_at ?? now())->translatedFormat('d F Y') }}<br>
                <strong>Kepala Biro Administrasi Keuangan (BAK)</strong>
            </td>
        </tr>
    </table>
</body>
</html>
