<?php

namespace App\Mail;

use App\Models\Facture;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FactureMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Facture $facture)
    {
        $this->facture->loadMissing(['client', 'site']);
    }

    public function build()
    {
        $pdf = Pdf::loadView('pdf.facture', ['facture' => $this->facture]);

        return $this->subject('Facture d\'eau N° '.$this->facture->numero_facture)
            ->view('emails.facture')
            ->with(['facture' => $this->facture])
            ->attachData($pdf->output(), "facture-{$this->facture->numero_facture}.pdf", [
                'mime' => 'application/pdf',
            ]);
    }
}
