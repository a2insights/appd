<?php

namespace App\Http\Controllers;

use App\Models\Atendimento;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AtendimentoController extends Controller
{
    public function declaracaoPdf(Atendimento $atendimento)
    {
        Gate::authorize('view', $atendimento);

        $atendimento->load(['associado', 'pessoa', 'tipos']);

        $pdf = Pdf::loadView('declaracao-atendimento', ['atendimento' => $atendimento]);
        $pdf->setPaper('a4', 'portrait');

        $filename = 'atendimento-'.Str::slug($atendimento->getNome()).'-'.$atendimento->id.'.pdf';

        return $pdf->stream($filename);
    }
}
