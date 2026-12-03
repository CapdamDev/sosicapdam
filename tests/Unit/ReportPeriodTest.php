<?php

namespace Tests\Unit;

use App\Support\Reports\Duration;
use App\Support\Reports\ReportPeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReportPeriodTest extends TestCase
{
    #[DataProvider('periods')]
    public function test_period_boundaries(string $type, string $reference, string $start, string $end): void
    {
        $period = ReportPeriod::make($type, $reference);

        $this->assertSame($start.' 00:00:00', $period->start->format('Y-m-d H:i:s'));
        $this->assertSame($end.' 23:59:59', $period->end->format('Y-m-d H:i:s'));
    }

    public static function periods(): array
    {
        return [
            'week starts Monday' => ['week', '2026-12-03', '2026-11-30', '2026-12-06'],
            'first fortnight' => ['fortnight', '2026-02-10', '2026-02-01', '2026-02-15'],
            'second fortnight ends with the month' => ['fortnight', '2026-02-20', '2026-02-16', '2026-02-28'],
            'month' => ['month', '2026-12-03', '2026-12-01', '2026-12-31'],
            'quarter' => ['quarter', '2026-11-15', '2026-10-01', '2026-12-31'],
            'year' => ['year', '2026-06-01', '2026-01-01', '2026-12-31'],
        ];
    }

    public function test_previous_and_next_keep_the_kind_of_period(): void
    {
        $fortnight = ReportPeriod::make('fortnight', '2026-03-05');

        $this->assertSame('2026-02-16', $fortnight->previous()->start->toDateString());
        $this->assertSame('2026-03-16', $fortnight->next()->start->toDateString());
        $this->assertSame('2026-11-01', ReportPeriod::make('month', '2026-12-31')->previous()->start->toDateString());
    }

    public function test_custom_range_and_its_previous_window(): void
    {
        $custom = ReportPeriod::make('custom', null, '2026-12-10', '2026-12-01'); // swapped on purpose

        $this->assertSame('2026-12-01', $custom->start->toDateString());
        $this->assertSame('2026-12-10', $custom->end->toDateString());
        $this->assertSame('2026-11-21', $custom->previous()->start->toDateString());
        $this->assertSame('2026-11-30', $custom->previous()->end->toDateString());
    }

    public function test_chart_bucket_depends_on_length(): void
    {
        $this->assertSame('day', ReportPeriod::make('month', '2026-12-01')->bucket());
        $this->assertSame('week', ReportPeriod::make('quarter', '2026-12-01')->bucket());
        $this->assertSame('month', ReportPeriod::make('year', '2026-12-01')->bucket());
    }

    public function test_duration_helpers(): void
    {
        $this->assertSame('1 min', Duration::human(75));
        $this->assertSame('2 h 15 min', Duration::human(8100));
        $this->assertSame('3 d 5 h', Duration::human(277200));
        $this->assertSame('-', Duration::human(null));
        $this->assertSame(2.5, Duration::median([4, 1, 2, 3]));
        $this->assertNull(Duration::average([]));
    }
}
