<?php

namespace App\Filament\Sysadmin\Pages;

use App\Filament\Sysadmin\Widgets\MediaByCollectionChart;
use App\Filament\Sysadmin\Widgets\MediaByTypeChart;
use App\Filament\Sysadmin\Widgets\MediaStatsOverview;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaManager extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $view = 'filament.sysadmin.pages.media-manager';

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Arquivos de Mídia';

    protected static ?string $title = 'Gerenciador de Mídia (media/)';

    protected static ?int $navigationSort = 6;

    protected ?string $maxContentWidth = 'full';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole('super_admin');
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MediaStatsOverview::class,
            MediaByCollectionChart::class,
            MediaByTypeChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|string|array
    {
        return [
            'md' => 2,
            'xl' => 2,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Media::query())
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('file_name')
                    ->label('Arquivo')
                    ->searchable()
                    ->sortable()
                    ->limit(45)
                    ->tooltip(fn (Media $record): string => $record->getPathRelativeToRoot())
                    ->description(fn (Media $record): string => "Disco: {$record->disk} | Caminho: {$record->getPathRelativeToRoot()}"),
                Tables\Columns\TextColumn::make('collection_name')
                    ->label('Coleção')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('model_type')
                    ->label('Entidade')
                    ->formatStateUsing(fn (string $state, Media $record): string => class_basename($state)." #{$record->model_id}")
                    ->sortable(),
                Tables\Columns\TextColumn::make('mime_type')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('size')
                    ->label('Tamanho')
                    ->formatStateUsing(fn ($state): string => Number::fileSize((int) $state, precision: 2))
                    ->summarize(
                        Sum::make()
                            ->label('Total filtrado')
                            ->formatStateUsing(fn ($state): string => Number::fileSize((int) $state, precision: 2))
                    )
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('collection_name')
                    ->label('Coleção')
                    ->options(fn (): array => Media::query()
                        ->distinct()
                        ->orderBy('collection_name')
                        ->pluck('collection_name', 'collection_name')
                        ->all()),
                SelectFilter::make('disk')
                    ->label('Disco')
                    ->options(fn (): array => Media::query()
                        ->distinct()
                        ->orderBy('disk')
                        ->pluck('disk', 'disk')
                        ->all()),
                SelectFilter::make('model_type')
                    ->label('Entidade')
                    ->options(fn (): array => Media::query()
                        ->distinct()
                        ->orderBy('model_type')
                        ->pluck('model_type')
                        ->mapWithKeys(fn (string $type): array => [$type => class_basename($type)])
                        ->all()),
                SelectFilter::make('mime_type')
                    ->label('Tipo (MIME)')
                    ->searchable()
                    ->options(fn (): array => Media::query()
                        ->whereNotNull('mime_type')
                        ->distinct()
                        ->orderBy('mime_type')
                        ->pluck('mime_type', 'mime_type')
                        ->all()),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('Abrir')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(function (Media $record): string {
                        if ($record->disk === 's3') {
                            return $record->getTemporaryUrl(now()->addMinutes(10));
                        }

                        return $record->getUrl();
                    }, shouldOpenInNewTab: true),
                Tables\Actions\DeleteAction::make()
                    ->label('Excluir'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Excluir selecionados'),
                ]),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100]);
    }
}
