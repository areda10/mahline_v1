<p>Bonjour {{ $invoice->snapshot['customer_name'] ?? 'cher client' }},</p>
<p>Votre facture <strong>{{ $invoice->number }}</strong> relative à la commande {{ $invoice->snapshot['order_reference'] ?? '' }} est disponible en pièce jointe au format PDF.</p>
<p>Montant : <strong>{{ number_format((float) $invoice->grand_total, 2, ',', ' ') }} {{ $invoice->currency }}</strong></p>
<p>Vous pouvez également retrouver vos factures dans votre espace client MAHLINE.</p>
<p>Merci pour votre confiance,<br>L’équipe MAHLINE</p>
