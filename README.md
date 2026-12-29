# SSRelay

SSRelay pilote un relais MySensors simple ou temporisé. Il sert de référence pour les plugins natifs de LaraHome sous Laravel 13, Vue 3 et Inertia. Il nécessite un hôte avec le registre natif et [larahome/contracts ^0.4](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.4.0).

## Installation dans LaraHome

Depuis LaraHome, installer la version verrouillée du paquet et appliquer les migrations.

```bash
composer install
php artisan migrate
php artisan larahome:plugins:list
php artisan larahome:plugins:discover
```

Activer SSRelay dans **Plugins**, créer un capteur avec ses adresses de nœud et d’enfant, puis l’ajouter au tableau. La roue dentée ouvre les réglages et les dix derniers messages SET de type 2. Les capteurs existants conservent leurs identifiants, leurs widgets et leur configuration. Ne pas les recréer.

## Parcours d’une commande

1. [SSRelayServiceProvider](src/SSRelayServiceProvider.php) enregistre le plugin sous le tag Laravel `PluginInterface::class` et construit le relais avec son adaptateur.
2. [SSRelayPlugin](src/SSRelayPlugin.php) associe le type `tchoblond59/ssrelay:relay` à [Relay](src/Relay.php). Le contrat `HasDeviceLifecycle` supprime la configuration quand le capteur est supprimé.
3. Le widget `switch` lit `state.on`. Une valeur absente reste inconnue. [RelayAction](src/RelayAction.php) déclare `on` et `off` sans paramètre. Le dashboard vérifie les droits sur le tableau, l’activation et les paramètres. En aperçu, il simule le changement sans appeler MQTT.
4. [MySensorsRelay](src/MySensorsRelay.php) lit les états groupés du dashboard ou interroge `sensor_states` pour un accès individuel. Il publie un SET V_STATUS avec demande d’acquittement. Le statut `sent` indique l’envoi. Seule une trame reçue met à jour la projection. L’historique reste dans `messages`.
5. En mode temporisé, les deux actions déclenchent l’impulsion historique, marche puis arrêt après le délai en millisecondes. L’attente bloque la requête pendant ce délai. Sur l’ancienne route POST `/SSRelay/action/toggle`, la présence du champ `state` signifie marche, son absence signifie arrêt.

## Tests

Installer LaraHome avec ses dépendances dans le dossier voisin et construire son image Docker PHP 8.5. Depuis le dépôt SSRelay, lancer `bash tools/test`. Utiliser `LARAHOME_PATH` pour un autre emplacement. La suite charge les sources du dépôt, utilise SQLite en mémoire et remplace le client MQTT. Elle couvre notamment l’état observé, les deux routes de commande, la temporisation et la suppression ciblée.


## Version 2.0

Installer depuis le verrou Composer de [LaraHome](https://github.com/tchoblond59/LaraHome) avec Laravel 13 et `larahome/contracts ^0.4`. Sauvegarder la base avant la migration. Pour tester ce dépôt, définir `LARAHOME_PATH` vers la racine de l’hôte installé et lancer `php "$LARAHOME_PATH/vendor/bin/phpunit" -c phpunit.xml` avec PHP 8.5. Le bootstrap donne priorité aux classes de ce dépôt.

## Interface Vue 3 et Inertia

Le [point d’entrée](resources/js/index.ts) exporte le [widget](resources/js/Widgets/) et la [page de réglages](resources/js/Pages/Settings.vue). Le contrôleur demande `tchoblond59/ssrelay::Settings`. L’hôte fournit Vue, Inertia, le SDK et la connexion temps réel.

Après installation ou mise à jour dans LaraHome, lancer `npm ci` et `npm run build` à la racine de l’hôte. Vérifier la page et les commandes en aperçu avant d’activer le matériel. Voir le [guide des plugins](https://github.com/tchoblond59/LaraHome/blob/master/docs/plugins.md) pour le développement local et les tests.

## Descriptions dans Messages

Le contrat facultatif `ProvidesMessageDescriptions` interprète les trames SET du capteur associé pour les données suivantes — état du relais (2). Les valeurs brutes restent disponibles dans l’historique et en direct. La description ne déclenche aucune action.
