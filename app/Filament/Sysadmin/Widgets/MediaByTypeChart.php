<?php

namespace App\Filament\Sysadmin\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaByTypeChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'Arquivos por Tipo (Top 8 MIME Types)';

    protected static ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $rows = Media::query()
            ->select('mime_type', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(size) as total_size'))
            ->groupBy('mime_type')
            ->orderByDesc('total_count')
            ->limit(8)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Quantidade de arquivos',
                    'data' => $rows->pluck('total_count')->map(fn ($v) => (int) $v)->all(),
                    'backgroundColor' => '#3b82f6',
                ],
            ],
            'labels' => $rows->map(fn ($row) => $row->mime_type ?: 'desconhecido')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
