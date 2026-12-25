<?php

namespace App\Http\Controllers;

use App\Models\Encaminhamento;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class EncaminhamentoController extends Controller
{
    public function pdf(Encaminhamento $encaminhamento)
    {
        Gate::authorize('view', $encaminhamento);

        $encaminhamento->load(['vaga.cargos', 'talento.associado']);

        $pdf = Pdf::loadView('carta-encaminhamento', [
            'encaminhamento' => $encaminhamento,
        ]);
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $filename = 'encaminhamento-'.Str::slug($encaminhamento->talento->associado->nome).'-'.$encaminhamento->id.'.pdf';

        return $pdf->stream($filename);
    }
}
