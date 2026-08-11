<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color:#222;">
    <p>Bonjour,</p>
    <p>
        Veuillez trouver ci-joint le tableau récapitulatif des consommations pour
        {{ \Carbon\Carbon::createFromDate($annee, $mois, 1)->translatedFormat('F Y') }}.
    </p>
    <p>Cordialement,<br>ACOGEMA</p>
</body>
</html>
