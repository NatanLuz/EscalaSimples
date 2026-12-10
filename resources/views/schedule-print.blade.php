<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Escala {{ $month }} - {{ $company }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 16px; color: #101827; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 16px; }
        .toolbar a, .toolbar button { font: inherit; font-size: 12px; background: #edf2f7; border: 1px solid #cbd5e1; border-radius: 5px; color: #17202f; padding: 8px 10px; cursor: pointer; text-decoration: none; }
        .sheet { margin-bottom: 18px; padding: 10px; border: 1px solid #cbd5e1; }
        .sheet-heading { display: flex; align-items: start; justify-content: space-between; gap: 12px; }
        h1 { font-size: 17px; margin: 0 0 5px; }
        p { font-size: 10px; margin: 4px 0; }
        .muted { color: #4b5563; }
        .legend { margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8px; }
        th, td { border: 1px solid #cbd5e1; text-align: center; padding: 4px 1px; }
        th.name { width: 135px; text-align: left; padding-left: 5px; overflow-wrap: anywhere; }
        td.name { text-align: left; padding-left: 5px; overflow-wrap: anywhere; }
        td.work { background: #e6f4ed; }
        td.off { background: #e5efff; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        @page { size: A4 landscape; margin: 9mm; }
        @media print {
            html, body { margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar { display: none; }
            .sheet { border: 0; padding: 0; margin: 0; break-after: page; page-break-after: always; }
            .sheet:last-child { break-after: auto; page-break-after: auto; }
            h1 { font-size: 15px; }
            p { font-size: 9px; }
            table { font-size: 7px; }
            th.name { width: 105px; }
            th, td { padding: 3px 1px; }
        }
    </style>
</head>
<body>
<nav class="toolbar" aria-label="Ações de impressão">
    <button type="button" onclick="window.print()">Imprimir / salvar como PDF</button>
    @if ($page !== null)
        <a href="{{ route('schedule.print', ['month' => $monthQuery]) }}">Imprimir escala completa em um PDF</a>
        @if ($page > 1)
            <a href="{{ route('schedule.print', ['month' => $monthQuery, 'page' => $page - 1]) }}">Lote anterior</a>
        @endif
        @if ($page < $pages)
            <a href="{{ route('schedule.print', ['month' => $monthQuery, 'page' => $page + 1]) }}">Próximo lote</a>
        @endif
    @endif
    <a href="{{ route('calendar.index', ['month' => $monthQuery]) }}">Voltar ao calendário</a>
</nav>
@foreach ($printPages as $sheetIndex => $employees)
<section class="sheet" aria-label="Folha {{ $sheetIndex + 1 }}">
    <header class="sheet-heading">
        <div>
            <h1>Escala mensal — {{ $company }}</h1>
            <p>Referência: {{ $month }} · Revisão {{ $revision }} · Emitido em {{ $generatedAt }}</p>
            <p class="muted">Programação prevista; não comprova presença nem conformidade trabalhista.</p>
        </div>
        <p>Folha {{ $sheetIndex + 1 }} de {{ count($printPages) }} · Total de colaboradores: {{ $total }}</p>
    </header>
    <p class="legend">T = trabalho · F = folga · — = sem escala. Horários preservados são informativos e não alteram os estados registrados.</p>
    <table>
        <thead>
            <tr>
                <th class="name" scope="col">Colaborador</th>
                @foreach ($days as $day)
                    <th scope="col">{{ $day }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($employees as $employee)
                <tr>
                    <td class="name">{{ $employee['name'] ?? 'Sem nome' }}</td>
                    @foreach ($days as $index => $day)
                        @php
                            $status = $employee['days'][$index] ?? 'unscheduled';
                            $shift = $employee['shifts'][$index] ?? null;
                        @endphp
                        <td class="{{ $status === 'work' ? 'work' : ($status === 'off' ? 'off' : '') }}" @if($shift && $status === 'work') title="{{ $shift['starts_at'] ?? '' }}–{{ $shift['ends_at'] ?? '' }}" @endif>
                            {{ $status === 'work' ? 'T' : ($status === 'off' ? 'F' : '—') }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($days) + 1 }}">Nenhum colaborador nesta escala.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
@endforeach
</body>
</html>
