<?php

namespace Tests\Unit\View\Components;

use App\View\Components\DateValue;
use Carbon\Carbon;
use Tests\TestCase;

class DateValueTest extends TestCase
{
    public function test_it_formats_each_style(): void
    {
        $date = Carbon::parse('2026-01-01');

        $this->assertSame('Thursday, Jan 01, 2026', (new DateValue($date))->formatted);
        $this->assertSame('Thursday, January 01, 2026', (new DateValue($date, 'weekday-long-month'))->formatted);
        $this->assertSame('January 01, 2026', (new DateValue($date, 'long-month'))->formatted);
    }

    public function test_it_accepts_a_date_string(): void
    {
        $this->assertSame('Friday, Feb 06, 2026', (new DateValue('2026-02-06'))->formatted);
    }

    public function test_it_renders_the_date_without_surrounding_whitespace(): void
    {
        $this->blade('<x-date-value date="2026-02-06" style="long-month" />')->assertSee('February 06, 2026', false);
        $this->assertSame('February 06, 2026', trim((string) $this->blade('<x-date-value date="2026-02-06" style="long-month" />')));
    }
}
