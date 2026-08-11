<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color:#222;">
    <p>Bonjour {{ $facture->client->nom_complet }},</p>
    <p>
        Veuillez trouver ci-joint votre facture d'eau N° <strong>{{ $facture->numero_facture }}</strong>
        pour la période de {{ \Carbon\Carbon::createFromDate($facture->annee, $facture->mois, 1)->translatedFormat('F Y') }}.
    </p>
    <p>
        Consommation : <strong>{{ number_format((float) $facture->consommation, 3, ',', ' ') }} m3</strong><br>
        Montant total à payer : <strong>{{ number_format((float) $facture->total_ttc, 0, ',', ' ') }} Ar</strong><br>
        Date limite de paiement : <strong>{{ optional($facture->date_echeance)->translatedFormat('d F Y') }}</strong>
    </p>
    <p>Merci de votre confiance.<br>{{ $facture->site->agence ?? $facture->site->nom }}</p>
</body>
</html>
