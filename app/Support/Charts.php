<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Builds Chart.js configs consumed by <canvas data-chart='...'>. */
class Charts
{
    public const NAVY = '#19265D';
    public const GREEN = self::NAVY; // legacy alias
    public const ORANGE = '#D05208';
    public const GOLD = self::ORANGE; // legacy alias
    public const PALETTE = ['#19265D', '#D05208', '#4A6BD6', '#F2A271', '#2A9D8F', '#8E9AC9', '#B84806', '#C9CEE2'];

    /** Monthly sums (or counts) for the last N months. */
    public static function monthlySeries(Builder $query, ?string $sumColumn, int $months = 12, string $dateColumn = 'created_at'): array
    {
        $start = now()->subMonths($months - 1)->startOfMonth();
        $rows = (clone $query)->where($dateColumn, '>=', $start)
            ->selectRaw("DATE_FORMAT($dateColumn, '%Y-%m') ym, ".($sumColumn ? "SUM($sumColumn)" : 'COUNT(*)').' v')
            ->groupBy('ym')->pluck('v', 'ym');

        $labels = $values = [];
        for ($i = 0; $i < $months; $i++) {
            $m = Carbon::parse($start)->addMonths($i);
            $labels[] = $m->format('M y');
            $values[] = round((float) ($rows[$m->format('Y-m')] ?? 0), 2);
        }

        return [$labels, $values];
    }

    public static function monthly(Builder $query, ?string $sumColumn, string $label, string $type = 'bar', string $dateColumn = 'created_at'): array
    {
        [$labels, $values] = self::monthlySeries($query, $sumColumn, 12, $dateColumn);

        return [
            'type' => $type,
            'data' => ['labels' => $labels, 'datasets' => [[
                'label' => $label, 'data' => $values, 'backgroundColor' => $type === 'line' ? 'rgba(25,38,93,.08)' : self::NAVY,
                'borderColor' => self::NAVY, 'borderWidth' => 2, 'borderRadius' => 6, 'maxBarThickness' => 36, 'fill' => $type === 'line', 'tension' => .35,
            ]]],
            'options' => ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true]]],
        ];
    }

    public static function doughnut(array $data, string $label = ''): array
    {
        return [
            'type' => 'doughnut',
            'data' => ['labels' => array_map('label', array_keys($data)), 'datasets' => [[
                'label' => $label, 'data' => array_values($data), 'backgroundColor' => array_slice(self::PALETTE, 0, max(1, count($data))), 'borderWidth' => 0,
            ]]],
            'options' => ['cutout' => '65%', 'plugins' => ['legend' => ['position' => 'bottom']]],
        ];
    }

    public static function multi(array $labels, array $datasets, string $type = 'bar'): array
    {
        $i = 0;
        $sets = [];
        foreach ($datasets as $name => $values) {
            $c = self::PALETTE[$i++ % count(self::PALETTE)];
            $sets[] = ['label' => $name, 'data' => $values, 'backgroundColor' => $c, 'borderColor' => $c, 'borderRadius' => 6, 'maxBarThickness' => 28, 'tension' => .35];
        }

        return ['type' => $type, 'data' => ['labels' => $labels, 'datasets' => $sets], 'options' => ['scales' => ['y' => ['beginAtZero' => true]]]];
    }
}
