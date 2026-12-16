<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { size: A4 landscape; margin: 18px; }
        body { font-family: "DejaVu Sans", sans-serif; color: #1f2937; font-size: 9px; }
        h1 { margin: 0 0 5px; color: #1f3b4d; font-size: 17px; }
        .meta { margin-bottom: 14px; color: #475569; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #dbe5ef; padding: 5px 4px; text-align: left; vertical-align: top; }
        th { background: #1f3b4d; color: #fff; font-size: 8px; }
        tr:nth-child(even) td { background: #f3f7fa; }
        .empty { padding: 16px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <h1>Laporan Monitoring Hotspot Kebakaran</h1>
    <div class="meta">
        Periode: {{ $periodeLabel }}<br>
        Dibuat: {{ $generatedAt }}<br>
        Jumlah data: {{ count($rows) }}
    </div>
    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td class="empty" colspan="{{ count($headers) }}">Tidak ada data hotspot untuk periode yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
