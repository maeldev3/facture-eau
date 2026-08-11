<?php

namespace App\Mail;

use App\Models\Facture;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RecapitulatifMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $mois,
        public int $annee,
        public ?int $siteId = null
    ) {}

    public function build()
    {
        // Exécuté par le worker de queue : la génération PDF (potentiellement
        // coûteuse sur un site avec beaucoup de clients) ne bloque plus la requête HTTP.
        $factures = Facture::with(['client', 'site'])
            ->where('mois', $this->mois)
            ->where('annee', $this->annee)
            ->when($this->siteId, fn ($q) => $q->where('site_id', $this->siteId))
            ->orderBy('site_id')
            ->orderBy('client_id')
            ->get();

        $pdf = Pdf::loadView('pdf.recapitulatif', [
            'factures' => $factures,
            'mois' => $this->mois,
            'annee' => $this->annee,
        ]);

        return $this->subject("Récapitulatif des consommations - {$this->mois}/{$this->annee}")
            ->view('emails.recapitulatif', ['mois' => $this->mois, 'annee' => $this->annee])
            ->attachData($pdf->output(), 'recapitulatif.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
