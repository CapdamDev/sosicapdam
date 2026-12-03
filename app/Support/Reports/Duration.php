<?php

namespace App\Support\Reports;

final class Duration
{
    /** 75 → "1 min", 8100 → "2 h 15 min", 277200 → "3 d 5 h". */
    public static function human(int|float|null $seconds): string
    {
        if ($seconds === null) {
            return '-';
        }

        $minutes = (int) round($seconds / 60);

        if ($minutes < 60) {
            return max($minutes, 0).' min';
        }

        $hours = intdiv($minutes, 60);

        if ($hours < 24) {
            $rest = $minutes % 60;

            return $rest ? "{$hours} h {$rest} min" : "{$hours} h";
        }

        $days = intdiv($hours, 24);
        $rest = $hours % 24;

        return $rest ? "{$days} d {$rest} h" : "{$days} d";
    }

    /** @param  list<int|float>  $values */
    public static function average(array $values): ?float
    {
        return $values === [] ? null : array_sum($values) / count($values);
    }

    /** @param  list<int|float>  $values */
    public static function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $middle = intdiv(count($values), 2);

        return count($values) % 2 ? (float) $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    }
}
