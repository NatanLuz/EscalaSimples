<?php

namespace Tests\Unit;

use App\Services\NationalCalendar;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class NationalCalendarTest extends TestCase
{
    public function test_fixed_holidays_respect_validity_and_automatic_events_do_not_repeat(): void
    {
        $service = app(NationalCalendar::class);
        $dates = collect($service->forMonth(CarbonImmutable::parse('2027-11-01')))->keyBy('date');
        $this->assertSame('holiday', $dates['2027-11-20']['type']);
        $this->assertFalse(collect($service->forMonth(CarbonImmutable::parse('2023-11-01')))->contains('date', '2023-11-20'));
        $items = $service->merge([['date' => '2027-11-20', 'name' => 'DIA NACIONAL DE ZUMBI E DA CONSCIÊNCIA NEGRA', 'type' => 'holiday']], $dates->values()->all());
        $this->assertCount(3, $items);
    }

    public function test_movable_dates_are_calculated_without_assuming_future_legal_status(): void
    {
        $service = app(NationalCalendar::class);
        $march = collect($service->forMonth(CarbonImmutable::parse('2027-03-01')))->keyBy('date');
        $may = collect($service->forMonth(CarbonImmutable::parse('2027-05-01')))->keyBy('date');
        $this->assertSame('observance', $march['2027-03-26']['type']);
        $this->assertSame('observance', $may['2027-05-27']['type']);
        $this->assertSame('holiday', collect($service->forMonth(CarbonImmutable::parse('2026-04-01')))->firstWhere('date', '2026-04-03')['type']);
        $this->assertSame('optional', collect($service->forMonth(CarbonImmutable::parse('2026-06-01')))->firstWhere('date', '2026-06-04')['type']);
    }
}
