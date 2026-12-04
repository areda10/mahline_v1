<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Nouveau message MAHLINE</title></head>
<body>
    <h1>Nouveau message depuis le site MAHLINE</h1>
    <p><strong>Nom :</strong> {{ $senderName }}</p>
    <p><strong>Téléphone :</strong> {{ $senderPhone }}</p>
    <p><strong>E-mail :</strong> {{ $senderEmail }}</p>
    <p><strong>Objet :</strong> {{ $messageSubject }}</p>
    <h2>Message</h2>
    <p style="white-space:pre-line">{{ $messageBody }}</p>
</body>
</html>
