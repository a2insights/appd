<?php

namespace App\Filament\Sysadmin\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaStatsOverview extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $totals = Media::query()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(size), 0) as total_size')
            ->first();

        $topCollection = Media::query()
            ->select('collection_name', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(size) as total_size'))
            ->groupBy('collection_name')
            ->orderByDesc('total_size')
            ->first();

        $nonS3Count = Media::query()
            ->where('disk', '!=', 's3')
            ->count();

        return [
            Stat::make('Total de Arquivos (media)', number_format((int) $totals->total_count, 0, ',', '.'))
                ->description('Registros na tabela media')
                ->icon('heroicon-o-document-duplicate')
                ->color('primary'),

            Stat::make('Espaço Total Ocupado', Number::fileSize((int) $totals->total_size, precision: 2))
                ->description('Soma de todos os arquivos em media/')
                ->icon('heroicon-o-circle-stack')
                ->color('info'),

            Stat::make(
                'Maior Coleção',
                $topCollection ? $topCollection->collection_name : '—'
            )
                ->description(
                    $topCollection
                        ? Number::fileSize((int) $topCollection->total_size, precision: 2).' ('.number_format((int) $topCollection->total_count, 0, ',', '.').' arquivos)'
                        : 'Sem arquivos'
                )
                ->icon('heroicon-o-folder')
                ->color('success'),

            Stat::make('Arquivos Fora do S3', number_format($nonS3Count, 0, ',', '.'))
                ->description($nonS3Count > 0 ? 'Arquivos em disco local/public' : 'Todos no disco S3')
                ->icon('heroicon-o-cloud')
                ->color($nonS3Count > 0 ? 'warning' : 'success'),
        ];
    }
}
