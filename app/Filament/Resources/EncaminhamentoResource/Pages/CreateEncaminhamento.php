<?php

namespace App\Filament\Resources\EncaminhamentoResource\Pages;

use App\Filament\Resources\EncaminhamentoResource;
use App\Models\Encaminhamento;
use Filament\Resources\Pages\CreateRecord;

class CreateEncaminhamento extends CreateRecord
{
    protected static string $resource = EncaminhamentoResource::class;

    public function getBreadcrumb(): string
    {
        return 'Novo Encaminhamento';
    }

    public function getTitle(): string
    {
        return 'Novo Encaminhamento';
    }

    protected function afterCreate(): void
    {
        $this->syncDeclaracao($this->record);

        $this->redirect($this->getResource()::getUrl('edit', ['record' => $this->record]));
    }

    protected function syncDeclaracao(Encaminhamento $record): void
    {
        $record->encaminhamento = [
            'titulo' => 'CARTA DE ENCAMINHAMENTO DE VAGA',
        ];
        $record->save();
    }

    public static function formatDocument($document)
    {
        if (strlen($document) === 11) {
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $document);
        } elseif (strlen($document) === 9) {
            return preg_replace('/(\d{2})(\d{3})(\d{3})/', '$1.$2.$3', $document);
        }

        return $document;
    }
}
