<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Facture {{ $facture->numero_facture }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .header { text-align: center; margin-bottom: 10px; }
        .header h2 { margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        td, th { padding: 3px 5px; vertical-align: top; }
        .box { border: 1px solid #333; }
        .box td { border-bottom: 1px solid #ccc; }
        .details th, .details td { border: 1px solid #333; }
        .details th { background: #eee; text-align: left; }
        .right { text-align: right; }
        .total-row td { font-weight: bold; border-top: 2px solid #333; }
        .recepisse { border: 1px dashed #333; padding: 8px; margin-top: 15px; }
        .small { font-size: 9px; color: #555; }
        .cut { border-top: 1px dashed #999; margin: 15px 0 10px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h2>AGENCE : {{ $facture->site->agence ?? $facture->site->nom }}</h2>
        <div>Tel : {{ $facture->site->telephone ?? '-' }} &nbsp;|&nbsp; Email : {{ $facture->site->email ?? '-' }}</div>
        <div>Siège : {{ $facture->site->siege ?? '-' }}</div>
    </div>

    <table class="box">
        <tr>
            <td style="width:50%">
                <strong>Client :</strong> {{ $facture->client->nom_complet }}<br>
                <strong>Adresse :</strong> {{ $facture->client->adresse ?? '-' }}<br>
                <strong>Fokontany :</strong> {{ $facture->client->fokontany ?? '-' }}<br>
                <strong>Catégorie :</strong> {{ $facture->client->categorie }}
            </td>
            <td style="width:50%">
                <strong>Réf Client :</strong> {{ $facture->client->ref_client }}<br>
                <strong>Code client :</strong> {{ $facture->client->code_client }}<br>
                <strong>Réf Compteur :</strong> {{ $facture->client->ref_compteur ?? '-' }}<br>
                <strong>N° Facture :</strong> {{ $facture->numero_facture }}
            </td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <td><strong>Consommation du mois de :</strong> {{ \Carbon\Carbon::createFromDate($facture->annee, $facture->mois, 1)->translatedFormat('F Y') }}</td>
        </tr>
        <tr><td>Ancien Index : {{ number_format((float) $facture->ancien_index, 3, ',', ' ') }}</td></tr>
        <tr><td>Nouvel Index : {{ number_format((float) $facture->nouvel_index, 3, ',', ' ') }}</td></tr>
        <tr><td>Consommation (m3) : {{ number_format((float) $facture->consommation, 3, ',', ' ') }}</td></tr>
    </table>

    <table class="details">
        <tr>
            <th>DÉTAILS DE LA FACTURE</th>
            <th class="right">QUANTITÉS</th>
            <th class="right">TAUX</th>
            <th class="right">PRIX UNITAIRE</th>
            <th class="right">MONTANT (Ar)</th>
        </tr>
        <tr>
            <td>Consommation hors taxe</td>
            <td class="right">{{ number_format((float) $facture->consommation, 3, ',', ' ') }}</td>
            <td class="right">-</td>
            <td class="right">{{ number_format((float) $facture->prix_unitaire, 0, ',', ' ') }}</td>
            <td class="right">{{ number_format((float) $facture->consommation_ht, 0, ',', ' ') }}</td>
        </tr>
        <tr>
            <td>Redevance de fond de renouvellement</td>
            <td class="right">-</td>
            <td class="right">{{ $facture->taux_renouvellement }}%</td>
            <td class="right">-</td>
            <td class="right">{{ number_format((float) $facture->redevance_renouvellement, 0, ',', ' ') }}</td>
        </tr>
        <tr>
            <td>Redevance d'assainissement des eaux usées</td>
            <td class="right">-</td>
            <td class="right">{{ $facture->taux_assainissement }}%</td>
            <td class="right">-</td>
            <td class="right">{{ number_format((float) $facture->redevance_assainissement, 0, ',', ' ') }}</td>
        </tr>
        <tr>
            <td>Redevance de branchement social</td>
            <td class="right">-</td>
            <td class="right">{{ $facture->taux_branchement_social }}%</td>
            <td class="right">-</td>
            <td class="right">{{ number_format((float) $facture->redevance_branchement_social, 0, ',', ' ') }}</td>
        </tr>
        @if ($facture->taxe_communale > 0 || $facture->compte_commun > 0)
        <tr>
            <td>Taxe et surtaxe communales</td>
            <td class="right">-</td>
            <td class="right">{{ $facture->taux_taxe_communale }}%</td>
            <td class="right">-</td>
            <td class="right">{{ number_format((float) $facture->taxe_communale, 0, ',', ' ') }}</td>
        </tr>
        <tr>
            <td>Compte commun (extension)</td>
            <td class="right">-</td>
            <td class="right">{{ $facture->taux_compte_commun }}%</td>
            <td class="right">-</td>
            <td class="right">{{ number_format((float) $facture->compte_commun, 0, ',', ' ') }}</td>
        </tr>
        @endif
        <tr>
            <td>Location compteur</td>
            <td class="right">-</td>
            <td class="right">-</td>
            <td class="right">-</td>
            <td class="right">{{ number_format((float) $facture->location_compteur, 0, ',', ' ') }}</td>
        </tr>
        <tr>
            <td>Sur-consommation</td>
            <td class="right">{{ number_format((float) $facture->sur_consommation_qte, 3, ',', ' ') }}</td>
            <td class="right">{{ $facture->taux_sur_consommation }}%</td>
            <td class="right">{{ number_format((float) $facture->prix_unitaire, 0, ',', ' ') }}</td>
            <td class="right">{{ number_format((float) $facture->sur_consommation_montant, 0, ',', ' ') }}</td>
        </tr>
        <tr class="total-row">
            <td colspan="4">TOTAL TTC</td>
            <td class="right">{{ number_format((float) $facture->total_ttc, 0, ',', ' ') }} Ar</td>
        </tr>
    </table>

    <p><strong>Montant à payer : {{ number_format((float) $facture->reste_a_payer, 0, ',', ' ') }} Ar</strong></p>
    <p class="small">Délai de paiement : {{ optional($facture->date_echeance)->translatedFormat('d F Y') }}</p>

    <div class="cut">✂ - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -</div>

    <div class="recepisse">
        <table>
            <tr>
                <td><strong>{{ $facture->client->nom_complet }}</strong></td>
            </tr>
            <tr><td>N° {{ $facture->numero_facture }} — {{ $facture->client->categorie }} {{ $facture->client->fokontany }}</td></tr>
            <tr><td>Consommation (m3) : {{ number_format((float) $facture->consommation, 3, ',', ' ') }}</td></tr>
            <tr><td>{{ strtoupper(\Carbon\Carbon::createFromDate($facture->annee, $facture->mois, 1)->translatedFormat('F Y')) }}</td></tr>
            <tr><td>Montant (en Ariary) : {{ number_format((float) $facture->total_ttc, 0, ',', ' ') }}</td></tr>
            <tr><td>DATE : ____________________</td></tr>
            <tr><td>SIGNATURE : ____________________</td></tr>
        </table>
    </div>
</body>
</html>
