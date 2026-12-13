# Finance V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des 22 fichiers PHP du domaine, 4 migrations, listeners, modèles, services, contrôleurs, vues et 2 tests Feature ; revue complète des scénarios comptables et des dispatchers à poursuivre

## 1. Responsabilité et limites

Finance possède les factures émises, lignes de facture, séquences par coopérative/année, reçus COD partiels/finals, allocations de reçus, PDF, notifications et dispatches email/notification.

Finance V1 n'est pas un logiciel de comptabilité générale. Aucun journal comptable en partie double, rapprochement bancaire, paiement par carte/gateway, reversement coopérative, remboursements, avoirs ou gestion de créances complète n'est établi par les classes présentes. Le domaine couvre principalement la facturation des sous-commandes confirmées et les reçus d'encaissement COD.

## 2. Modèles et immutabilité

- Invoice (finance_invoices) : order_id, cooperative_order_id unique, cooperative_id, customer_id, number, currency, status, sous-total, livraison, total, snapshot, issued_at.
- InvoiceLine (finance_invoice_lines) : snapshot ligne, quantité, unité/prix/taxes/total.
- CodReceipt (finance_cod_receipts) : reçu partial/final, order_id, cooperative_order_id selon type, customer_id, numéro, devise, montant, snapshot, issued_at.
- CodReceiptAllocation : ventilation d'un reçu vers une sous-commande et une coopérative.
- finance_invoice_sequences : compteur par cooperative_id et sequence_year.
- finance_invoice_email_dispatches : une ligne de dispatch par facture.
- finance_invoice_notification_dispatches : une ligne de notification par facture.

Invoice et InvoiceLine interdisent update et delete après émission. CodReceipt et CodReceiptAllocation interdisent aussi modification et suppression. Les snapshots sont donc la source de vérité du document émis, pas une projection dynamique des produits ou de la commande courante.

## 3. Facturation d'une sous-commande confirmée

Orders émet CooperativeOrderConfirmedForInvoicing après confirmation coopérative et réussite de la réservation Inventory. L'événement transporte un snapshot immuable préparé par Orders.

FinanceServiceProvider écoute l'événement via EmailIssuedInvoiceToCustomer. Ce listener :
1. appelle InvoiceIssuanceService::issue ;
2. retrouve le client doté du rôle customer actif ;
3. insère un dispatch notification unique et envoie InvoiceIssuedNotification si la ligne vient d'être créée ;
4. insère un dispatch email unique et met en file InvoiceIssuedMail après commit si un email est présent.

InvoiceIssuanceService :
- retourne une facture existante si la sous-commande a déjà été facturée ;
- verrouille la séquence de la coopérative et de l'année ;
- re-vérifie l'existence après le verrou ;
- incrémente le numéro et crée facture + lignes depuis le snapshot ;
- numéro FAC-YYYY-000001 par coopérative et année ;
- utilise MAD par défaut.

L'unicité cooperative_order_id et cooperative_id/number complète le verrou de séquence pour éviter les doublons.

## 4. Réconciliation des factures

InvoiceReconciliationService::reconcileCustomer est appelée à l'ouverture de la liste des factures par un customer. Elle récupère les sous-commandes confirmées via ConfirmedCooperativeOrderInvoiceSnapshotReader et crée les factures manquantes.

Cette réconciliation garantit la présence de la facture dans l'espace client si un événement de facturation a été manqué. Elle ne passe pas par EmailIssuedInvoiceToCustomer : la facture réconciliée par consultation n'est donc pas nécessairement accompagnée d'un email ou d'une notification d'émission. Vérifier ce choix fonctionnel et le mécanisme de reprise des dispatches.

## 5. Reçus COD

Delivery émet DeliveryCodCollected après la transition delivered et l'encaissement. FinanceServiceProvider écoute ce fait via IssueCodReceiptsForDelivery.

CodReceiptIssuanceService :
- refuse un reçu si collected_amount diffère de expected_amount au centime ;
- crée un reçu partial par sous-commande livrée, idempotent sur cooperative_order_id + receipt_type ;
- crée une allocation par sous-commande ;
- notifie le client à la création du reçu partiel ;
- crée un reçu final lorsque toutes les sous-commandes attendues ont été livrées/prises en compte par les décisions/annulations ;
- somme les allocations partielles pour le montant final ;
- numéro partiel REC-<order-reference>-<suffixe> et final REC-<order-reference>-FINAL.

CooperativeOrderDecisionRecorded et CooperativeOrderCancelled déclenchent la réévaluation du reçu final. Une sous-commande annulée n'est plus comptée comme un encaissement attendu ; le reçu final est créé seulement s'il existe au moins une allocation partielle. Si aucune sous-commande n'a été encaissée, aucun reçu final de montant zéro n'est créé.

Les reçus et allocations sont immuables. Les événements rejoués ne doivent pas créer un deuxième reçu partiel ni une deuxième allocation.

## 6. Documents et accès

InvoicePdfService génère un PDF A4 portrait avec Dompdf, DejaVu Sans et isRemoteEnabled=false.

FinanceDocumentController :
- customer : ne voit que ses factures et ses reçus ;
- super_admin_root : toutes les factures ;
- super_admin : factures des coopératives affectées ;
- cooperative_admin : factures de sa coopérative ;
- autres rôles : refusés ;
- reçus COD : accessibles uniquement au customer propriétaire ;
- PDF facture : Cache-Control private, no-store et X-Content-Type-Options nosniff.

Les pages comprennent liste/détail/PDF des factures et liste/détail des reçus. Les filtres facture couvrent référence, coopérative, statut, dates et montant.

## 7. Liaisons inter-domaines

| Domaine | Contrat / événement | Rôle |
|---|---|---|
| Orders → Finance | CooperativeOrderConfirmedForInvoicing | Snapshot de sous-commande confirmée et réservée |
| Orders → Finance | ConfirmedCooperativeOrderInvoiceSnapshotReader | Réconciliation des factures manquantes pour un customer |
| Orders → Finance | CooperativeOrderDecisionRecorded | Réévaluer le reçu COD final |
| Orders → Finance | CooperativeOrderCancelled | Retirer une sous-commande annulée du nombre attendu et réévaluer le final |
| Delivery → Finance | DeliveryCodCollected | Fait d'encaissement COD après livraison |
| Identity → Finance | User/customer | Destinataire, périmètre et langue des documents |
| Finance → Notifications | InvoiceIssuedNotification / CodReceiptIssuedNotification | Notification database |
| Finance → Mail | InvoiceIssuedMail | Email avec PDF joint après commit |
| Finance → Orders | snapshot | Finance lit les commandes via contrats Orders, sans recalculer les lignes depuis Products |

## 8. Migrations et tests

Les migrations Finance sont sous app/Domains/Finance/Database/Migrations :
- core tables et séquences ;
- dispatch email facture ;
- élargissement du numéro de reçu COD à 80 caractères, down() ne réduit pas la colonne ;
- dispatch notification facture.

L'arbre contient 2 tests Feature Finance : FinanceDocumentAccessTest et FinanceIssuanceTest. La suite complète php artisan test a été rapportée verte par l'utilisateur le 7 décembre 2026 ; aucun nouveau résultat d'exécution n'est affirmé pour ce rapport.

## 9. Écarts et contrôles ouverts

1. Vérifier la reprise si l'insertion de dispatch est réussie mais l'envoi notification/email échoue ensuite : le dispatch unique peut empêcher un nouvel envoi automatique.
2. Vérifier la réconciliation facture : elle crée une facture manquante mais n'envoie pas l'email/notification ; décider si c'est voulu ou s'il faut un dispatcher de reprise distinct.
3. Vérifier la séquence de numérotation sous concurrence MySQL et les numéros par coopérative/année.
4. Vérifier les événements DeliveryCodCollected rejoués et l'idempotence des reçus/allocations.
5. Vérifier la création du reçu final après combinaison livraison, refus, annulation client, annulation Root et safety cancellation.
6. Vérifier les rôles et périmètres d'accès en navigateur, y compris URL directe et téléchargement PDF.
7. Vérifier les snapshots facture, lignes, taxe, livraison et adresse, et l'absence d'assets distants dans PDF.
8. Vérifier l'usage de InvoiceReconciliationService à chaque consultation : volumétrie, pagination et impact des scans client.
9. Vérifier les tâches de réconciliation et le monitoring des files mail ; aucune garantie de configuration queue/SMTP de production n'est apportée par les classes.
10. Les classes IssueInvoiceForConfirmedSuborder et EmailIssuedInvoiceToCustomer appellent toutes deux InvoiceIssuanceService, mais seule EmailIssuedInvoiceToCustomer est enregistrée dans FinanceServiceProvider. La première est un candidat de code mort/redondant ; rechercher toutes ses références et vérifier l'historique avant suppression.

## 10. Références et épuration

- Ce rapport est la cartographie du code Finance.
- FINANCE_V1_SPECIFICATION.md reste la spécification fonctionnelle.
- ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md reste le document transversal historique, à lire avec les domaines propriétaires.
- ORDERS_V1_IMPLEMENTATION_AUDIT.md décrit l'événement et le snapshot de confirmation.
- DELIVERY_V1_IMPLEMENTATION_AUDIT.md décrit le fait d'encaissement COD.
- Les règles de commande, livraison et stock ne doivent pas être recopiées intégralement ici.

Aucune facture, ligne, reçu ou allocation n'a été supprimé.


## 12. Concordance détaillée des événements, documents et accès — 7 décembre 2026

### Factures

- Une facture est émise pour une sous-commande coopérative confirmée via CooperativeOrderConfirmedForInvoicing ; un numéro séquentiel est généré par coopérative et année (`FAC-AAAA-000001`).
- InvoiceIssuanceService verrouille la séquence cooperative_id/year et re-vérifie l'existence d'une facture pour la sous-commande après verrou, ce qui rend l'émission idempotente et sérialise les numéros.
- Une facture et ses lignes sont immuables : Eloquent interdit update/delete. Le snapshot provient de Orders (ConfirmedCooperativeOrderInvoiceSnapshotReader) et comprend commande, sous-commande, coopérative, customer, adresse, articles, prix, taxes et totaux.
- Le PDF est A4, rendu local sans remote enabled, DejaVu Sans, attachment, `Cache-Control: private, no-store`, `nosniff`.
- InvoiceReconciliationService peut reconstituer les factures manquantes pour un customer à partir des snapshots Orders ; il est déclenché à l'ouverture de la liste customer, pas par une tâche planifiée identifiée.

### Reçus COD

- À chaque livraison COD exacte, Finance crée un reçu `partial` unique par sous-commande et une allocation détaillée.
- Le reçu `final` est émis lorsque le nombre d'allocations de sous-commandes livrées atteint expected_suborder_count ; il somme les allocations partielles et crée ses propres allocations miroir.
- Refus, expiration ou annulation réduisent le nombre de sous-commandes attendues ; les événements Orders re-testent l'émission finale après commit. Le verrou de Order sérialise les finalisations concurrentes.
- Les montants sont calculés en centimes entiers ; Finance refuse un reçu partiel si expected_amount != collected_amount.
- Les reçus et allocations sont immuables et notifiés au customer. L'interface expose uniquement liste/détail HTML pour les reçus ; aucun PDF COD n'est routé au HEAD audité.

### Accès aux documents

- Customer : uniquement ses factures, PDF et reçus.
- super_admin_root : toutes les factures.
- super_admin : factures des coopératives affectées.
- cooperative_admin : factures de sa coopérative.
- user, delivery_carrier et autres rôles : refusés par le groupe Finance.
- Le centre Root `cod-receipts` est une vue opérationnelle distincte ; les routes `customer.finance.receipts.*` sont customer-only.

### Dispatch notifications et email

- Le listener enregistré `EmailIssuedInvoiceToCustomer` fait à la fois issue invoice, notification database et queue email ; les deux dispatches sont protégés par des tables uniques par invoice_id.
- Le listener `IssueInvoiceForConfirmedSuborder` appelle aussi InvoiceIssuanceService mais n'est pas enregistré dans FinanceServiceProvider ; il paraît redondant avec le listener enregistré. Ne pas supprimer sans scan complet des références dans la branche et des tests.
- Les dispatch markers sont écrits avant notification/queue. Si le transport notification ou queue échoue après insertion du marker, le retry peut être considéré déjà traité : prévoir un statut pending/sent/failed ou une reprise contrôlée avant production.

### TVA et portée comptable

- Orders crée actuellement OrderItem avec tax_rate=0.000 et tax_amount=0.00 ; Finance recopie ces valeurs depuis le snapshot sans recalcul de TVA.
- Le template PDF montre les lignes et totaux mais n'établit pas un mécanisme fiscal complet, ni taux par catégorie, ventilation TTC/HT, numéro ICE/RC/RIB émetteur, mentions fiscales ou avoirs.
- Aucun journal double entrée, rapprochement bancaire, reversement coopérative, paiement en ligne, remboursement, avoir ou compte client complet n'est implémenté. Finance V1 est un sous-système de facturation simple et reçus COD, pas une comptabilité réglementaire complète.

### Épuration et contrôles

- 22 fichiers PHP, 4 migrations, 2 tests Feature ; les tests couvrent numérotation, idempotence, reçus COD partiels/finals, notifications et accès/PDF.
- FINANCE_V1_IMPLEMENTATION_AUDIT.md est la référence technique unique ; FINANCE_V1_SPECIFICATION.md reste la spécification fonctionnelle ; ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md reste la règle transversale métier.
- Aucun service de paiement ou d'écriture comptable supplémentaire ne doit être décrit comme livré sur la seule base des modèles ou tables de reçus.


## 13. Correctifs Finance — numérotation COD, notifications et documents — 7 décembre 2026

### Finalisation COD concurrente

CodReceiptIssuanceService::issueFinalIfCompleteWithinTransaction verrouille désormais la ligne Order avec lockForUpdate avant de compter les allocations et de créer le reçu final. Deux livraisons concurrentes peuvent créer leurs reçus partiels, mais le second finalizer attend le premier et voit l'allocation déjà commitée ; cela évite de terminer les deux transactions sans reçu final. Les tests Finance créent maintenant un Order réel pour les snapshots COD, plutôt que des ULID orphelins.

### Notification facture atomique

EmailIssuedInvoiceToCustomer insère maintenant le dispatch marker de notification et écrit InvoiceIssuedNotification dans la même transaction. Si l'écriture de notification database échoue, le marker est rollbacké et un retry peut réessayer. Le dispatch email reste une table unique avant mise en queue ; une panne de queue au moment de l'enqueue peut toujours laisser un marker sans job, à traiter avec un outbox/retry dédié.

### Langue et unité de facture

- ConfirmedCooperativeOrderInvoiceSnapshotQueryService inclut désormais customer_locale (fr/ar/en avec fallback fr).
- InvoiceIssuedMail utilise la locale du snapshot pour le sujet et le corps ; textes ajoutés dans lang/fr|en|ar/finance.php.
- Les quantités de ligne sur facture PDF et HTML sont affichées comme nombres de pièces (unité u) ; la référence commerciale est affichée séparément dans son unité (ex. 2 pièces, référence 500 ml). Cela évite d'afficher 2 ml lorsque la quantité est en réalité deux bouteilles de 500 ml.

### Tests et limites

FinanceIssuanceTest couvre désormais l'existence d'une commande pour le verrou COD, la mise en queue idempotente du mail et la locale de l'email. Les tests doivent être exécutés localement. La TVA reste à 0.000/0.00 dans les snapshots Orders ; aucune ventilation fiscale ni comptabilité générale n'est ajoutée.


## Addendum de concordance des événements et documents — 7 décembre 2026

### Factures

- 21 fichiers PHP Finance, 4 migrations de domaine et 2 tests Feature dédiés.
- La confirmation de sous-commande déclenche CooperativeOrderConfirmedForInvoicing ; le listener enregistré EmailIssuedInvoiceToCustomer appelle InvoiceIssuanceService, notifie le client et met le PDF en email en file.
- Le numéro est séquentiel par coopérative et année, avec verrou sur finance_invoice_sequences et relecture idempotente de la facture par sous-commande.
- InvoiceReconciliationService peut recréer les factures manquantes à l'ouverture de la liste client ; ce rattrapage est un effet d'écriture sur une page GET et aucun job dédié n'a été identifié.
- Factures et lignes sont immuables via hooks Eloquent. PDF A4, rendu local, ressources distantes désactivées ; accès privé et scope par rôle.

### Reçus COD

- DeliveryCodCollected est émis par Delivery après commit d'une livraison COD exacte.
- Finance crée un reçu partial unique par sous-commande livrée, avec allocation détaillée.
- Le reçu final est émis lorsque le nombre d'allocations partielles atteint le nombre de sous-commandes attendues après exclusion des sous-commandes refusées/annulées/expirées. La ligne Order est verrouillée avant finalisation concurrente.
- Reçus et allocations sont immuables. Notifications client sont émises à la création.
- Le contrôleur expose liste/détail HTML des reçus ; aucun PDF ou téléchargement de reçu COD n'est livré. Le PDF facture ne doit pas être confondu avec un PDF de reçu.

### Accès

Customer voit uniquement ses documents ; Root toutes les factures/reçus ; super_admin les coopératives affectées ; cooperative_admin sa coopérative. user et delivery_carrier n'ont pas d'accès Finance.

### Écarts et candidats de nettoyage

- `IssueInvoiceForConfirmedSuborder` était une classe non enregistrée et redondante avec `EmailIssuedInvoiceToCustomer`. La recherche du provider, des tests, de bootstrap et des routes n'a trouvé aucun appel ; la classe a été supprimée de feature/Marketplace. Le listener enregistré reste le seul consommateur de CooperativeOrderConfirmedForInvoicing.
- Les tables dispatch email/notification protègent les doublons, mais le marker email peut rester créé si l'enqueue échoue après insertion ; une stratégie retry/outbox est requise.
- Orders fournit tax_rate=0.000 et tax_amount=0.00 ; Finance ne recalcule pas la TVA. La facture reflète les snapshots et n'est pas un moteur fiscal.
- Pas de ledger double entrée, rapprochement bancaire/COD, commissions, reversements, paiement en ligne, remboursement, avoir, PDF reçu COD ni archivage Media des documents Finance.

Le présent rapport est la référence technique Finance ; FINANCE_V1_SPECIFICATION.md reste le cadrage fonctionnel. Les règles Delivery et Orders ne sont pas recopiées ici.


## Nettoyage code — 7 décembre 2026

Suppression de `app/Domains/Finance/Listeners/IssueInvoiceForConfirmedSuborder.php` : classe non enregistrée, sans référence dans FinanceServiceProvider, les tests Finance, bootstrap/providers.php ou bootstrap/app.php. `EmailIssuedInvoiceToCustomer` est l'unique listener enregistré pour CooperativeOrderConfirmedForInvoicing et émet déjà la facture avant notification/email. Le domaine Finance compte désormais 21 fichiers PHP et 2 fichiers de tests dédiés. Suppression limitée à cette classe morte ; aucune facture ou donnée métier touchée.
## Règle métier confirmée — recalcul commande et accès aux factures — 7 décembre 2026

### Recalcul après annulation d'une sous-commande

- Le total de la commande parent est recalculé à partir des seules sous-commandes non annulées, non refusées et non expirées.
- `OrderTotalsAggregationService::refresh()` recalcule en centimes entiers le sous-total articles, les frais de livraison et le total général, sous verrou transactionnel sur la commande parent.
- Le service est appelé par l'annulation client et par l'annulation de sécurité. Les lignes de la sous-commande annulée sont conservées et marquées annulées ; aucun snapshot historique de sous-commande n'est réécrit.
- Les factures émises restent immuables et sont établies par sous-commande. Une sous-commande annulée avant confirmation n'a pas de facture émise. Une annulation après confirmation/facturation (notamment annulation de sécurité) ne modifie pas la facture existante : un avoir ou document de régularisation est nécessaire pour matérialiser cette annulation financière. Ce mécanisme n'est pas livré en Finance V1 et doit rester explicitement dans la roadmap.

### Matrice d'accès au téléchargement PDF

| Rôle | Périmètre de téléchargement |
|---|---|
| `super_admin_root` | Toutes les factures, toutes coopératives |
| `super_admin` | Factures des coopératives associées via `User::cooperatives()` |
| `cooperative_admin` | Factures de sa coopérative (`cooperative_id`) |
| `customer` | Ses propres factures (`customer_id`) |
| `user` | Aucun accès |

- Les routes back-office imposent le rôle administratif et la permission `finance.invoices.view`; les routes customer imposent `customer` et `EnsureCustomerAccount`.
- Le contrôleur applique en plus le scope à la requête de facture avant le rendu PDF. Une facture hors périmètre retourne 404, y compris par URL directe.
- Le test `FinanceDocumentAccessTest` couvre client propriétaire/non-propriétaire, cooperative_admin même/autre coopérative, super_admin affecté/non affecté, root global et refus du rôle `user`.
- Le rôle `delivery_carrier` n'est pas inclus dans cette matrice métier : aucune consultation de factures ne lui est accordée par Finance V1. Toute extension devra définir précisément les documents et données nécessaires à ses missions.

### Tests ajoutés

`FinanceDocumentAccessTest` couvre désormais explicitement l'accès global Root et le périmètre des coopératives affectées au super_admin. Ces tests ont été ajoutés sur `feature/Marketplace` ; leur exécution locale reste à confirmer.


## Frontière documentaire transporteur — 7 décembre 2026

Le rôle `delivery_carrier` ne reçoit pas de permission de téléchargement de facture Finance. Pour ses seules missions terminées, le domaine Delivery fournit un bon de livraison PDF distinct, limité à la sous-commande affectée. Ce bon logistique contient les articles, quantités, références, prix et frais de livraison nécessaires à la remise ; il ne constitue ni facture ni reçu COD Finance.

## Liaison Delivery — audit transversal du 7 décembre 2026

Delivery publie `DeliveryCodCollected` via `DB::afterCommit` après avoir persisté la mission livrée, mis à jour Orders et validé l'égalité exacte entre COD attendu et encaissé. FinanceServiceProvider enregistre `IssueCodReceiptsForDelivery`, qui délègue à `CodReceiptIssuanceService`.

Finance revalide les montants en centimes entiers, crée un reçu partiel unique par sous-commande et une allocation détaillée, puis verrouille la commande parent avant de calculer le reçu final. Les événements de décision/annulation Orders réévaluent le nombre de sous-commandes attendues. Le bon de livraison Delivery n'est ni une facture ni un reçu Finance.

Le replay Delivery d'une mission déjà livrée republie le même fait COD uniquement si le montant est identique à l'attendu et au montant collecté enregistré. Les créations de reçus/allocation sont idempotentes. Cependant, l'événement après commit et son listener synchrone ne constituent pas un outbox durable : si le listener échoue et qu'aucun replay n'est déclenché, la reprise automatique n'est pas garantie. Un outbox COD (event ID, payload immuable, pending/processed/failed, tentatives, backoff et monitoring) est recommandé avant une exploitation financière à fort volume.

