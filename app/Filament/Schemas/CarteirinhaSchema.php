<?php

namespace App\Filament\Schemas;

use App\CarteirinhaStatus;
use App\Filament\Components\PdfViewerField;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;

class CarteirinhaSchema
{
    public static function schema(?Form $form, $associado = null): array
    {
        return [
            // \DiscoveryDesign\FilamentGaze\Forms\Components\GazeBanner::make()
            //     ->lock()
            //     ->columnSpanFull(),
            Forms\Components\FileUpload::make('pdf')
                ->hidden(),
            SpatieMediaLibraryFileUpload::make('foto')
                ->collection('carteirinhas_fotos')
                ->hiddenOn('view')
                ->helperText($associado ? 'Opcional: se não enviar uma nova foto, será usada a foto atual do associado.' : null)
                ->imagePreviewHeight('200')
                ->maxSize(1024)
                ->imageEditor()
                ->imageResizeMode('cover')
                ->visibility('private')
                ->imageCropAspectRatio('3:4')
                ->panelLayout('integrated')
                // ->imageEditorAspectRatios([
                //     '1:1',
                //     null,
                // ])
                ->imageEditorMode(2)
                // ->loadingIndicatorPosition('left')
                // ->panelAspectRatio('1:1')
                // ->panelLayout('integrated')
                // TODO: Not working. Create an PR to fix this in filament
                ->removeUploadedFileButtonPosition('right')
                // ->uploadButtonPosition('left')
                // ->uploadProgressIndicatorPosition('left')
                ->required(fn (string $operation): bool => $operation === 'create' && ! $associado?->hasMedia('associados_fotos') && ! $associado?->foto)
                ->downloadable()
                ->maxSize(1024)
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png'])
                ->openable()
                ->columnSpanFull(),
            Forms\Components\ToggleButtons::make('status')
                ->inline()
                ->options(CarteirinhaStatus::class)
                ->default(CarteirinhaStatus::ATIVA)
                ->required()
                ->columnSpan(2),
            Forms\Components\DatePicker::make('data_emissao')
                ->default(now())
                ->native(false)
                ->displayFormat('d/m/Y')
                ->required()
                ->columnSpan(1),
            Forms\Components\DatePicker::make('data_vencimento')
                ->default(now()->addYear(2))
                ->native(false)
                ->displayFormat('d/m/Y')
                ->required()
                ->columnSpan(1),
            PdfViewerField::make('pdf_preview')
                ->label('Carteirinha')
                ->dehydrated(false)
                ->fileUrl(fn ($record): string => $record ? route('associados.carteirinhas.pdf', $record) : '')
                ->minHeight('41svh')
                ->columnSpanFull(),
        ];
    }
}
