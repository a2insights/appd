<?php

namespace App\Filament\Sysadmin\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaByCollectionChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'Tamanho por Coleção (MB)';

    protected static ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $rows = Media::query()
            ->select('collection_name', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(size) as total_size'))
            ->groupBy('collection_name')
            ->orderByDesc('total_size')
            ->get();

        $colors = [
            '#3b82f6',
            '#10b981',
            '#f59e0b',
            '#8b5cf6',
            '#ec4899',
            '#06b6d4',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Tamanho (MB)',
                    'data' => $rows->map(fn ($row) => round(((int) $row->total_size) / 1024 / 1024, 2))->all(),
                    'backgroundColor' => $rows->values()->map(fn ($_, $i) => $colors[$i % count($colors)])->all(),
                ],
            ],
            'labels' => $rows->map(
                fn ($row) => "{$row->collection_name} ({$row->total_count})"
            )->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
