# Correction de navigation des notifications Customer — 2026-12-03

## Symptôme
Le clic sur une notification du Customer pouvait ouvrir directement l'URL absolue stockée dans `notifications.data.url`. Une notification créée lorsque l'application était ouverte sur `localhost` peut donc naviguer vers cet hôte alors que le client est connecté sur l'adresse LAN `192.168.11.145`. Les cookies de session étant liés à l'hôte, le navigateur peut perdre la session apparente et être redirigé vers l'authentification.

## Correction
- Ajout d'une route authentifiée `notifications.open` protégée par les mêmes middlewares de session active et de rôle que le centre de notifications.
- Le contrôleur récupère la notification depuis la relation du compte courant (isolation utilisateur), la marque comme lue, puis redirige vers son chemin local au lieu de conserver le hostname d'origine.
- Les destinations sans chemin local valide sont refusées et renvoient au centre de notifications.
- Les URL absolues sont acceptées si leur hôte correspond à l'hôte courant, à un hôte local historique (`localhost`, `127.0.0.1`, `::1`) ou à une adresse IP privée (LAN, par exemple `192.168.11.145`). Cela permet de lire les anciennes notifications créées depuis l'adresse LAN tout en naviguant sur `localhost`, ou inversement. Les domaines externes restent rejetés, même si leur chemin commence par `/`.
- Un test couvre explicitement le cas `192.168.11.145` vers l'hôte courant.
- Le test du chemin historique vérifie l'URL absolue effectivement produite par Laravel (`url('/...')`) : `RedirectResponse::getTargetUrl()` normalise le chemin relatif en URL absolue.
- Les liens du menu déroulant et du centre de notifications passent désormais par cette route de lecture.

## Tests ajoutés
- Une URL historique `http://localhost:8000/...` devient un chemin relatif et la notification est marquée lue.
- Une destination externe non fiable renvoie au centre et ne devient pas une redirection externe.

## Vérification locale requise
```bash
git pull origin feature/Marketplace
php artisan optimize:clear
php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php
php artisan test
```
Tester en ouvrant MAHLINE via exactement le même hostname/IP que la session Customer, puis cliquer sur une notification récente et une notification plus ancienne.

## Ciblage de la sous-commande « prête à être livrée »

- La notification `OrderReadyForShipmentNotification` est émise depuis une `CooperativeOrder`, pas depuis une commande parent isolée.
- Son URL pointe désormais vers la commande parent avec un fragment `#cooperative-order-{id}` correspondant à l'identifiant exact de la sous-commande concernée.
- La page `customer.orders.show` expose cet identifiant sur chaque bloc de sous-commande, permettant au navigateur d'ouvrir directement la bonne coopérative dans une commande multi-coopératives.
- Le titre et le message de notification précisent qu'il s'agit d'une sous-commande et incluent la coopérative et sa référence.
- Test de régression ajouté dans `CustomerOrderHistoryTest` pour vérifier l'association commande/sous-commande et la présence de l'ancre cible.
