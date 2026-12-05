# GRDF pour Jeedom

Plugin Jeedom en cours de création pour consulter les données disponibles sur
un compte GRDF.

## Structure

- `plugin_info/` : métadonnées, configuration et hooks d'installation du plugin.
- `core/class/` : classe métier Jeedom `grdf`.
- `core/php/` : scripts PHP côté serveur.
- `desktop/php/`, `desktop/js/` et `desktop/css/` : interface d'administration.
- `resources/` : ressources et scripts propres au plugin.
- `3rdparty/` : éventuelles dépendances tierces.
- `docs/` : documentation du plugin.

Le squelette ne contient pas encore la connexion à GRDF ni la récupération des
données.
