# GRDF Home pour Jeedom

Plugin Jeedom pour importer les consommations quotidiennes du compte client
GRDF et estimer leur coût à partir des tarifs TTC.

## Structure

- `plugin_info/` : métadonnées, configuration et hooks d'installation du plugin.
- `core/class/` : classe métier Jeedom `grdfhome`.
- `core/php/` : scripts PHP côté serveur.
- `desktop/php/`, `desktop/js/` et `desktop/css/` : interface d'administration.
- `resources/` : ressources et scripts propres au plugin.
- `3rdparty/` : éventuelles dépendances tierces.
- `docs/` : documentation du plugin.

## Première configuration

1. Active le plugin.
2. Dans la configuration du plugin, saisis l’adresse e-mail et le mot de passe
   de ton compte GRDF.
3. Crée un équipement, choisis son objet parent et saisis le PCE du compteur.
4. Ajoute au moins une période tarifaire. Une nouvelle ligne est à ajouter à
   chaque changement de prix.
5. Utilise la commande « Rafraîchir » pour importer les données quotidiennes
   disponibles (jusqu’à trois ans). Le plugin retente ensuite chaque jour.

L’onglet « Commandes » suit l’éditeur standard Jeedom : tu peux y ajouter des
commandes et régler leur affichage et leur historisation.

Le calcul estimatif répartit l'abonnement mensuel au prorata des jours du mois
et applique le prix du kWh en vigueur à la date de consommation. Le montant
calculé n'est pas une facture GRDF.

L’identifiant `grdfhome` permet d’installer ce plugin à côté du plugin officiel
Jeedom (`grdf`) sans remplacer ses fichiers.

La connexion utilise directement le site client GRDF ; aucun compte Market
Jeedom ni consentement via le Cloud Jeedom n’est requis. Les identifiants sont
enregistrés dans la configuration du plugin Jeedom et envoyés uniquement aux
domaines de connexion et du compte client GRDF. Ne les partage pas dans
des logs ou sur un forum.

Cette intégration repose sur des interfaces web GRDF non documentées et peut
casser si le site change. Un captcha ou une étape d’authentification renforcée
n’est pas contourné : la récupération échoue alors avec un message explicite.
La méthode est expérimentale et sans garantie de disponibilité. Les échanges
sont basés sur les interfaces observées par le projet indépendant
[PyGazpar](https://github.com/ssenart/pygazpar).

Si un tarif ne couvre pas certaines dates, les consommations restent importées
mais aucun coût n’est calculé pour ces jours. Le journal regroupe ces dates
dans un seul avertissement par actualisation.
