<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;

class RelevesMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public array $filters = [])
    {
    }

    public function build()
    {
        $export = new \App\Exports\RelevesExport($this->filters);
        $fileName = 'releves_'.now()->format('Y-m-d_His').'.xlsx';

        return $this->subject('Relevés de consommation')
            ->view('emails.releves')
            ->attachData(Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX), $fileName);
    }
}
