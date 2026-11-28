<?php

namespace Tests\Unit\Support;

use App\Support\SeasonFilter;
use Tests\TestCase;

class SeasonFilterTest extends TestCase
{
    public function test_it_treats_all_as_every_season(): void
    {
        $this->assertNull(SeasonFilter::fromInput('all'));
    }

    public function test_it_turns_an_id_from_a_request_into_an_integer(): void
    {
        $this->assertSame(12, SeasonFilter::fromInput('12'));
        $this->assertSame(7, SeasonFilter::fromInput(7));
    }

    public function test_it_matches_no_season_for_a_missing_or_malformed_value(): void
    {
        $this->assertSame(0, SeasonFilter::fromInput(null));
        $this->assertSame(0, SeasonFilter::fromInput(''));
        $this->assertSame(0, SeasonFilter::fromInput('abc'));
        $this->assertSame(0, SeasonFilter::fromInput('12abc'));
        $this->assertSame(0, SeasonFilter::fromInput('-1'));
        $this->assertSame(0, SeasonFilter::fromInput('1.5'));
        $this->assertSame(0, SeasonFilter::fromInput(['1']));
    }
}
