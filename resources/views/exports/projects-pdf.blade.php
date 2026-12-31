<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Project Monitoring - Daftar Project</title>
    <style>
        @page { margin: 18px 20px 24px; }
        body { margin: 0; color: #121012; font-family: DejaVu Sans, sans-serif; font-size: 8px; }
        .header { border-bottom: 2px solid #09234f; padding-bottom: 8px; margin-bottom: 8px; }
        .brand { color: #09234f; font-size: 15px; font-weight: bold; }
        .control-center { color: #595959; font-size: 8px; text-transform: uppercase; }
        .title-row { margin-top: 6px; }
        .title { font-size: 12px; font-weight: bold; }
        .exported { float: right; color: #595959; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .summary td { width: 25%; border: 1px solid #ced3dc; padding: 6px; text-align: center; }
        .summary .label { display: block; color: #595959; font-size: 7px; text-transform: uppercase; }
        .summary .value { display: block; margin-top: 2px; color: #09234f; font-size: 14px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data thead { display: table-header-group; }
        table.data th { border: 1px solid #09234f; background: #09234f; color: #ffffff; padding: 5px 3px; text-align: center; text-transform: uppercase; }
        table.data td { border: 1px solid #e5e5e5; padding: 4px 3px; line-height: 1.25; overflow-wrap: anywhere; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #fafbfa; }
        .no { width: 4%; text-align: center; }
        .name { width: 15%; }
        .team-a { width: 9%; }
        .contact-a { width: 9%; }
        .team-b { width: 9%; }
        .contact-b { width: 9%; }
        .status { width: 8%; }
        .detail { width: 15%; }
        .drive { width: 12%; }
        .github { width: 10%; }
        .drive a { color: #09234f; text-decoration: underline; overflow-wrap: anywhere; }
        .drive a:hover { color: #09234f; }
        .github a { color: #09234f; text-decoration: underline; overflow-wrap: anywhere; }
        .status, .detail { overflow-wrap: anywhere; }
        .data tr { page-break-inside: avoid; }
        .page-number { position: fixed; right: 0; bottom: -16px; color: #595959; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">PROJECT MONITORING</div>
        <div class="control-center">CONTROL CENTER</div>
        <div class="title-row">
            <span class="title">Daftar Project</span>
            <span class="exported">Tanggal export: {{ $exportedAt->format('d-m-Y H:i') }}</span>
        </div>
    </div>

    <table class="summary">
        <tr>
            <td><span class="label">Total Project</span><span class="value">{{ $summary['total'] }}</span></td>
            <td><span class="label">Project Selesai</span><span class="value">{{ $summary['completed'] }}</span></td>
            <td><span class="label">On Progress</span><span class="value">{{ $summary['in_progress'] }}</span></td>
            <td><span class="label">Belum Dimulai</span><span class="value">{{ $summary['pending'] }}</span></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="no">NO</th>
                <th class="name">NAMA PROJECT</th>
                <th class="team-a">TIM AWAL</th>
                <th class="contact-a">KONTAK AWAL</th>
                <th class="team-b">TIM LANJUTAN</th>
                <th class="contact-b">KONTAK LANJUTAN</th>
                <th class="status">STATUS</th>
                <th class="detail">DETAIL STATUS</th>
                <th class="drive">GOOGLE DRIVE</th>
                <th class="github">GITHUB</th>
            </tr>
        </thead>
        <tbody>
            @foreach($projects as $index => $project)
                <tr>
                    <td class="no">{{ $index + 1 }}</td>
                    <td class="name">{{ $project->nama_project }}</td>
                    <td class="team-a">{{ $project->nama_tim_awal }}</td>
                    <td class="contact-a">{{ $project->kontak_tim_awal ?: '-' }}</td>
                    <td class="team-b">{{ $project->nama_tim_lanjutan ?: '-' }}</td>
                    <td class="contact-b">{{ $project->kontak_tim_lanjutan ?: '-' }}</td>
                    <td class="status">{{ $project->status }}</td>
                    <td class="detail">{{ $project->status_detail ?: '-' }}</td>
                    <td class="drive">
                        @if($project->gdrive_link)
                            <a href="{{ $project->gdrive_link }}" target="_blank" rel="noopener noreferrer">Google Drive</a>
                        @else
                            -
                        @endif
                    </td>
                    <td class="github">
                        @if($project->github_link)
                            <a href="{{ $project->github_link }}" target="_blank" rel="noopener noreferrer">GitHub</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <script type="text/php">
        if (isset($pdf)) {
            $text = 'Halaman ' . $PAGE_NUM . ' dari ' . $PAGE_COUNT;
            $font = $fontMetrics->getFont('DejaVu Sans');
            $pdf->page_text(760, 575, $text, $font, 7, [89, 89, 89]);
        }
    </script>
</body>
</html>
