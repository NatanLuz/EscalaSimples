<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Escala {{ $month }} - {{ $company }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 18px; color: #101827; }
        header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        h1 { font-size: 19px; margin: 0 0 5px; }
        p { font-size: 11px; margin: 4px 0; }
        .muted { color: #4b5563; }
        .toolbar { display: flex; gap: 12px; align-items: center; margin: 18px 0; }
        .toolbar a, .toolbar button { font: inherit; font-size: 12px; background: #edf2f7; border: 1px solid #cbd5e1; border-radius: 5px; color: #17202f; padding: 8px 10px; cursor: pointer; text-decoration: none; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8px; }
        th, td { border: 1px solid #cbd5e1; text-align: center; padding: 4px 1px; }
        thead { display: table-header-group; }
        th.name { width: 135px; text-align: left; padding-left: 5px; overflow-wrap: anywhere; }
        td.name { text-align: left; padding-left: 5px; overflow-wrap: anywhere; }
        td.work { background: #e6f4ed; }
        td.off { background: #e5efff; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .legend { margin: 12px 0; }
        @page { size: A4 landscape; margin: 9mm; }
        @media print {
            body { margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar { display: none; }
            h1 { font-size: 15px; }
            p { font-size: 9px; }
            table { font-size: 7px; }
            th.name { width: 105px; }
            th, td { padding: 3px 1px; }
        }
    </style>
</head>
<body>
<header>
    <div>
        <h1>Escala mensal — {{ $company }}</h1>
        <p>Referência: {{ $month }} · Revisão {{ $revision }} · Emitido em {{ $generatedAt }}</p>
        <p class="muted">Programação de trabalho e folgas; não representa controle de presença nem comprovação de conformidade trabalhista.</p>
    </div>
    <p>Página de colaboradores {{ $page }} de {{ $pages }} · Total: {{ $total }}</p>
</header>
<nav class="toolbar" aria-label="Ações de impressão">
    <button type="button" onclick="window.print()">Imprimir / salvar como PDF</button>
    @if ($page > 1)
        <a href="{{ route('schedule.print', ['month' => $monthQuery, 'page' => $page - 1]) }}">Lote anterior</a>
    @endif
    @if ($page < $pages)
        <a href="{{ route('schedule.print', ['month' => $monthQuery, 'page' => $page + 1]) }}">Próximo lote</a>
    @endif
    <a href="{{ route('calendar.index', ['month' => $monthQuery]) }}">Voltar ao calendário</a>
</nav>
<p class="legend">T = trabalho · F = folga · — = sem programação · Horários são exibidos apenas quando preservados na revisão.</p>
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
<p class="legend muted">Exporte este lote pelo menu de impressão do navegador. Para escalas com mais de 100 colaboradores, avance para o próximo lote e repita a exportação.</p>
</body>
</html>
