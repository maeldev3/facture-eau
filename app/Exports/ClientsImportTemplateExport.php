<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Modèle vierge (avec une ligne d'exemple) à télécharger et remplir pour l'import de clients. */
class ClientsImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function array(): array
    {
        return [
            [
                '2019/08/21/MDR/3', '3/MDR/BP', 'Rakoto', 'Jean', 'Lot II M 12 Ambohipo', 'Ambohipo',
                '0341234567', 'jean.rakoto@example.com', 'BP', 'CPT-00312', 'Manakara', 'Oui', 'Oui',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Réf Client', 'Code Client', 'Nom', 'Prénom', 'Adresse', 'Fokontany',
            'Téléphone', 'Email', 'Catégorie', 'Réf Compteur', 'Site', 'Solvable', 'Actif',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return ['1' => ['font' => ['bold' => true]]];
    }
}
