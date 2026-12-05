# GRDF Home pour Jeedom

Plugin Jeedom en cours de création pour consulter les données disponibles sur
un compte GRDF et estimer leur coût à partir des tarifs TTC.

## Structure

- `plugin_info/` : métadonnées, configuration et hooks d'installation du plugin.
- `core/class/` : classe métier Jeedom `grdfhome`.
- `core/php/` : scripts PHP côté serveur.
- `desktop/php/`, `desktop/js/` et `desktop/css/` : interface d'administration.
- `resources/` : ressources et scripts propres au plugin.
- `3rdparty/` : éventuelles dépendances tierces.
- `docs/` : documentation du plugin.

## Première configuration

1. Active le plugin et ouvre sa configuration générale.
2. Clique sur le lien d'autorisation GRDF. Le parcours ouvre Jeedom Market puis
   l'espace client GRDF ; confirme le partage des données de consommation,
   les données publiées, les données informatives et les données techniques,
   avec une période couvrant les dates à importer.
3. Crée un équipement, saisis le PCE et ajoute au moins une période tarifaire.
   Une nouvelle ligne tarifaire est à ajouter à chaque changement de prix.
4. Utilise la commande « Rafraîchir » pour importer les données informatives
   quotidiennes disponibles (jusqu'à trois ans, selon le consentement). Le
   plugin retente ensuite automatiquement une fois par jour.

Le calcul estimatif répartit l'abonnement mensuel au prorata des jours du mois
et applique le prix du kWh en vigueur à la date de consommation. Le montant
calculé n'est pas une facture GRDF.

L'identifiant `grdfhome` permet d'installer ce plugin à côté du plugin officiel
Jeedom (`grdf`) sans remplacer ses fichiers.

La récupération utilise le relais Cloud Jeedom. Elle dépend donc de son
authentification et de l'autorisation GRDF ; un problème `invalid_request` du
parcours Jeedom Cloud empêchera la récupération jusqu'à son rétablissement.
