<?php

namespace App\Filament\Resources\AssociadoResource\Pages;

use App\Filament\Resources\AssociadoResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;
use Mansoor\FilamentVersionable\Page\RevisionsAction;

class EditAssociado extends EditRecord
{
    protected static string $resource = AssociadoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Action::make('download')
                ->label('Baixar')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (Action $action) {
                    $view = view('associados.print', [
                        'record' => $this->record,
                    ]);

                    $pdf = Pdf::loadHTML($view)
                        ->setPaper('A4', 'portrait')
                        ->setOption('isRemoteEnabled', true);

                    $fileName = $this->record->nome.'_'.$this->record->id.'_'.Str::random(5).'.pdf';

                    return response()->streamDownload(
                        fn () => print ($pdf->output()),
                        $fileName
                    );
                })
                ->hidden(fn () => ! $this->record),
            Action::make('historico_fotos')
                ->label('Histórico de fotos')
                ->icon('heroicon-o-photo')
                ->color('gray')
                ->visible(fn () => $this->record?->hasMedia('associados_fotos_historico') ?? false)
                ->modalHeading('Histórico de fotos do associado')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Fechar')
                ->modalContent(fn () => view('associados.foto-historico', [
                    'record' => $this->record,
                    'fotos' => $this->record->getMedia('associados_fotos_historico')->sortByDesc('id'),
                ])),
            RevisionsAction::make()
                ->label('Alterações'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
