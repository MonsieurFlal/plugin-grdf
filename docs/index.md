---
title: GRDF Home pour Jeedom
---

# GRDF Home pour Jeedom

GRDF Home importe dans Jeedom les consommations de gaz quotidiennes publiées
sur votre compte client GRDF et en estime le coût selon les tarifs que vous
indiquez. Le plugin est indépendant et n’est pas affilié à GRDF.

> **Important :** cette intégration utilise les interfaces web du compte client
> GRDF, qui ne sont pas documentées publiquement. Une évolution du site, un
> captcha ou une authentification renforcée peut interrompre la connexion. Le
> plugin ne contourne pas ces étapes et ne garantit pas la disponibilité du
> service.

## En bref

- Import des consommations quotidiennes disponibles, jusqu’à trois ans
  d’historique.
- Actualisation automatique chaque jour à **11 h 30**, selon l’heure de Jeedom.
- Suivi des consommations et coûts estimés aux échelles journalière, mensuelle
  et annuelle.
- Tarifs configurables par date d’effet, avec prix du kWh et abonnement
  mensuel.

Les données ne sont pas disponibles en temps réel : leur actualisation dépend
de leur publication par GRDF.

## Prérequis

- Jeedom 4.4 ou une version ultérieure.
- Un compte client GRDF actif, avec accès aux consommations du compteur.
- Le numéro PCE du compteur : 14 chiffres, ou `GI` suivi de 6 chiffres.
- Une connexion Internet depuis Jeedom vers GRDF et l’extension PHP cURL.

Aucune dépendance Jeedom supplémentaire n’est requise.

## Installation depuis GitHub

Dans Jeedom, ouvrez **Plugins → Gestion des plugins → Installer depuis
GitHub**, puis utilisez ces informations :

| Champ | Valeur |
|---|---|
| Identifiant logique du plugin | `grdfhome` |
| Utilisateur ou organisation | `MonsieurFlal` |
| Nom du dépôt | `plugin-grdf` |
| Branche stable | `Stable` |
| Token | Laisser vide si le dépôt est public |

Installez et activez ensuite le plugin. Son identifiant `grdfhome` est différent
de celui du plugin officiel `grdf` ; les deux peuvent coexister.

## Configuration

### 1. Saisir les identifiants GRDF

Ouvrez **Plugins → Gestion des plugins → GRDF Home → Configuration**. Saisissez
l’adresse e-mail et le mot de passe utilisés sur le site client GRDF et
enregistrez. Ces identifiants sont configurés une fois pour le plugin, pas
séparément pour chaque compteur.

Ils sont conservés dans la configuration de Jeedom. Ne les partagez pas dans
des captures, des journaux ou sur un forum.

### 2. Ajouter un compteur

Sur la page GRDF Home, cliquez sur **Ajouter** :

1. Donnez un nom à l’équipement.
2. Choisissez son objet parent Jeedom.
3. Renseignez le PCE du compteur.
4. Ajoutez au moins une période tarifaire.
5. Enregistrez l’équipement.

Créez un équipement par compteur. Le PCE et les tarifs sont propres à cet
équipement.

### 3. Renseigner les tarifs

Pour chaque tarif, indiquez sa **date d’effet**, son **abonnement mensuel en
euros TTC** et son **prix du kWh en euros TTC**. Ajoutez une nouvelle ligne à
chaque changement de prix. Chaque tarif s’applique à partir de sa date d’effet
jusqu’à la date d’effet suivante.

Pour calculer les coûts de tout l’historique importé, assurez-vous que la date
d’effet du premier tarif couvre les consommations concernées.

### 4. Lancer l’import

Dans l’onglet **Commandes** de l’équipement, utilisez **Rafraîchir** (bouton de
test de la commande). Le plugin récupère les données disponibles sur environ
trois ans. Ensuite, le cron Jeedom relance l’import chaque jour à **11 h 30**.

## Commandes

| Commande | Unité | Description |
|---|---:|---|
| Consommation quotidienne | kWh | Consommation par jour gazier |
| Coût quotidien estimé | € | Estimation du coût par jour |
| Consommation mensuelle | kWh | Total par mois |
| Coût mensuel estimé | € | Estimation du coût par mois |
| Consommation annuelle | kWh | Total par année |
| Coût annuel estimé | € | Estimation du coût par année |
| Rafraîchir | — | Lance un import à la demande |

L’affichage et l’historisation des commandes se règlent dans l’onglet
**Commandes** de l’équipement.

## Calcul des coûts

Pour chaque jour couvert par un tarif :

```text
consommation du jour × prix du kWh
+ abonnement mensuel ÷ nombre de jours dans le mois
```

Les coûts mensuels et annuels ne sont enregistrés que si toutes les journées
de consommation importées dans la période sont couvertes par un tarif. Sans
tarif applicable, la consommation reste importée, mais son coût n’est pas
calculé ; le journal Jeedom signale les journées non tarifées.

Les montants sont des **estimations**, pas une facture GRDF ou fournisseur.

## Dépannage

- **Connexion refusée :** vérifiez les identifiants dans la configuration et
  confirmez qu’ils fonctionnent sur le site client GRDF.
- **Captcha ou vérification supplémentaire :** cette étape n’est pas prise en
  charge par le plugin. L’import échouera tant que GRDF la demande.
- **Aucune consommation importée :** vérifiez que les données du compteur sont
  visibles dans votre compte GRDF et que le PCE est correct.
- **Coûts absents :** vérifiez que les tarifs couvrent les dates concernées et
  que les montants ont été saisis en euros TTC.
- **Données récentes manquantes :** attendez leur publication dans l’espace
  client GRDF, puis relancez l’import.

## Confidentialité et limites

La connexion utilise directement des interfaces web GRDF non documentées et
n’utilise pas le relais Cloud Jeedom. Les échanges avec les services GRDF sont
effectués en HTTPS. La disponibilité dépend de GRDF et peut être affectée par
un changement de son site ou de son processus d’authentification.

Consultez également le [changelog](changelog/) pour les évolutions du plugin.
