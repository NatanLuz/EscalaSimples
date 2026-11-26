<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class NationalCalendar
{
    public function forMonth(CarbonImmutable $start): array
    {
        $year = $start->year;
        $events = [];
        $law = 'https://www.planalto.gov.br/ccivil_03/leis/2002/l10607.htm';
        $fixed = ['01-01' => 'Confraternização Universal', '04-21' => 'Tiradentes', '05-01' => 'Dia do Trabalho', '09-07' => 'Independência do Brasil', '11-02' => 'Finados', '11-15' => 'Proclamação da República', '12-25' => 'Natal'];
        if ($year >= 2003) {
            foreach ($fixed as $date => $name) {
                $events[] = ['date' => "$year-$date", 'name' => $name, 'type' => 'holiday', 'scope' => 'national', 'source' => $law];
            }
        }
        if ($year >= 1980) {
            $events[] = ['date' => "$year-10-12", 'name' => 'Nossa Senhora Aparecida', 'type' => 'holiday', 'scope' => 'national', 'source' => 'https://www.planalto.gov.br/ccivil_03/leis/l6802.htm'];
        }
        if ($year >= 2024) {
            $events[] = ['date' => "$year-11-20", 'name' => 'Dia Nacional de Zumbi e da Consciência Negra', 'type' => 'holiday', 'scope' => 'national', 'source' => 'https://www.planalto.gov.br/ccivil_03/_ato2023-2026/2023/lei/l14759.htm'];
        }
        // Meeus/Jones/Butcher: Páscoa gregoriana, sem depender da extensão calendar.
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = ($h + $l - 7 * $m + 114) % 31 + 1;
        $easter = CarbonImmutable::create($year, $month, $day)->startOfDay();
        $source = $year === 2026 ? config('national_holidays.source') : 'https://www.planalto.gov.br/ccivil_03/leis/l9093.htm';
        foreach ([[-48, 'Carnaval'], [-47, 'Carnaval'], [-2, 'Paixão de Cristo'], [60, 'Corpus Christi']] as [$offset, $name]) {
            $type = $year === 2026 ? ($offset === -2 ? 'holiday' : 'optional') : 'observance';
            $events[] = ['date' => $easter->addDays($offset)->toDateString(), 'name' => $name, 'type' => $type, 'scope' => 'national', 'source' => $source];
        }

        return array_values(array_filter($events, fn ($event) => substr($event['date'], 0, 7) === $start->format('Y-m')));
    }

    public function merge(array $custom, array $national): array
    {
        $result = [];
        foreach (array_merge($national, $custom) as $event) {
            $key = $event['date'].'|'.mb_strtolower(trim($event['name']));
            $result[$key] = $event;
        }

        return array_values($result);
    }
}
