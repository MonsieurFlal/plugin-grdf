# GRDF Home pour Jeedom

GRDF Home permet d’importer dans Jeedom les consommations de gaz quotidiennes
disponibles sur votre compte client GRDF et d’en estimer le coût selon les
tarifs que vous renseignez.

Le plugin s’adresse aux personnes qui disposent d’un compteur communicant
Gazpar et peuvent déjà consulter leurs consommations sur le site GRDF.

> **À savoir :** GRDF Home est un plugin indépendant, non officiel et non
> affilié à GRDF. La connexion s’appuie sur le site client GRDF et peut cesser
> de fonctionner si celui-ci évolue.

## Ce que fait le plugin

- Importe les consommations quotidiennes en kWh disponibles pour un compteur.
- Récupère jusqu’à trois ans de données, puis actualise les équipements chaque
  jour à 11 h 30 (heure de Jeedom).
- Crée des commandes de consommation et de coût estimé aux échelles
  quotidienne, mensuelle et annuelle.
- Permet de définir plusieurs périodes tarifaires, afin que le prix appliqué à
  chaque consommation dépende de sa date.
- Enregistre les consommations dans l’historique Jeedom selon les options
  d’historisation des commandes.

Les données GRDF ne sont pas nécessairement disponibles en temps réel.
L’import dépend de leur publication sur votre compte client.

## Prérequis

- Jeedom 4.4 ou une version ultérieure.
- Un compte client GRDF actif, avec accès aux consommations du compteur.
- Le numéro PCE du compteur : 14 chiffres, ou `GI` suivi de 6 chiffres.
- Une connexion Internet depuis Jeedom vers le site client GRDF.
- L’extension PHP cURL, utilisée pour les connexions HTTPS.

Aucune dépendance Jeedom supplémentaire n’est à installer.

## Installation

Dans Jeedom, ouvrez **Plugins → Gestion des plugins → Installer depuis
GitHub**, puis renseignez :

| Champ | Valeur |
|---|---|
| Identifiant logique du plugin | `grdfhome` |
| Utilisateur ou organisation | `MonsieurFlal` |
| Nom du dépôt | `plugin-grdf` |
| Branche | `Stable` |
| Token | Laisser vide si le dépôt est accessible publiquement |

Installez et activez ensuite le plugin. L’identifiant `grdfhome` est distinct
de celui du plugin officiel `grdf` : les deux peuvent donc coexister.

Dans la page du plugin, la tuile **Offre-moi un café** ouvre un lien PayPal de
soutien facultatif d’un montant fixe de 2.

## Configuration initiale

### 1. Renseigner les identifiants GRDF

Ouvrez **Plugins → Gestion des plugins → GRDF Home → Configuration**. Saisissez
l’adresse e-mail et le mot de passe utilisés pour vous connecter à votre
compte client GRDF, puis enregistrez la configuration.

Les identifiants sont enregistrés dans la configuration de Jeedom, pas dans
chaque équipement. Ne les publiez pas dans un forum, une capture d’écran ou un
journal de diagnostic.

### 2. Créer l’équipement du compteur

Dans la page du plugin, cliquez sur **Ajouter**, puis :

1. Donnez un nom à l’équipement, par exemple « Compteur gaz ».
2. Choisissez son objet parent pour le retrouver dans votre organisation
   Jeedom.
3. Renseignez le numéro PCE du compteur.
4. Ajoutez au moins une période tarifaire.
5. Enregistrez l’équipement.

Un équipement est créé par compteur. Le PCE reste propre à cet équipement ;
les identifiants GRDF sont partagés par le plugin.

### 3. Saisir les tarifs

Pour chaque période, indiquez :

- **Date d’effet** : premier jour où ces tarifs s’appliquent.
- **Abonnement mensuel** : montant en euros TTC par mois.
- **Prix du kWh** : montant en euros TTC par kWh.

Ajoutez une nouvelle ligne à chaque changement de tarif. Une période
s’applique à partir de sa date d’effet et jusqu’à la date d’effet suivante.
Pour calculer le coût de tout l’historique importé, ajoutez une première
période dont la date d’effet couvre les plus anciennes consommations voulues.

### 4. Lancer le premier import

Dans l’onglet **Commandes** de l’équipement, utilisez la commande **Rafraîchir**
(bouton de test de la commande). Le plugin récupère les données disponibles sur
environ trois ans. Les imports suivants sont lancés automatiquement chaque
jour à 11 h 30 (heure de Jeedom).

## Commandes créées

| Commande | Unité | Description |
|---|---:|---|
| Consommation quotidienne | kWh | Consommation par jour gazier |
| Coût quotidien estimé | € | Estimation du coût par jour |
| Consommation mensuelle | kWh | Total par mois |
| Coût mensuel estimé | € | Estimation du coût par mois |
| Consommation annuelle | kWh | Total par année |
| Coût annuel estimé | € | Estimation du coût par année |
| Rafraîchir | — | Lance un import à la demande |

Dans **Commandes**, vous pouvez modifier les noms, l’affichage et
l’historisation des commandes selon vos besoins.

## Comment le coût est estimé

Pour chaque jour couvert par un tarif, le plugin calcule :

```text
consommation du jour × prix du kWh
+ abonnement mensuel ÷ nombre de jours dans le mois
```

Les coûts mensuels et annuels ne sont enregistrés que si toutes les journées
de consommation importées pour la période ont un tarif. Le montant reste une
**estimation** : il ne tient pas lieu de facture GRDF ou fournisseur.

Si une date n’est couverte par aucun tarif, la consommation est tout de même
importée et historisée, mais son coût n’est pas calculé. Le journal Jeedom
signale le nombre de journées non tarifées.

## En cas de problème

- **La connexion est refusée** : vérifiez l’adresse e-mail et le mot de passe
  dans la configuration du plugin, puis confirmez que vous pouvez vous
  connecter au site client GRDF avec ces mêmes identifiants.
- **Une vérification supplémentaire est demandée** : le site GRDF peut
  déclencher un captcha ou une authentification renforcée. Le plugin ne
  contourne pas ces étapes ; l’import échouera tant qu’elles sont nécessaires.
- **Aucune donnée n’est importée** : vérifiez que les consommations sont
  visibles sur votre compte GRDF pour le PCE saisi et que le numéro PCE est
  correct.
- **Les consommations sont là, mais pas les coûts** : vérifiez que vos tarifs
  couvrent les dates concernées. Les prix saisis doivent être en euros TTC.
- **Les données récentes manquent** : GRDF ne publie pas toujours les
  consommations immédiatement. Réessayez après leur mise à disposition sur
  votre espace client.

## Limites et confidentialité

La connexion utilise directement des interfaces web GRDF non documentées ;
elle n’utilise pas le relais Cloud Jeedom ni un parcours de consentement
Jeedom. Une modification du site GRDF peut interrompre l’import. Le plugin ne
contourne ni captcha ni authentification renforcée et ne garantit pas la
disponibilité du service.

Les requêtes sont envoyées par Jeedom aux services de connexion et au site
client GRDF en HTTPS. Les identifiants restent dans la configuration locale de
Jeedom ; protégez l’accès administrateur à votre installation et ne partagez
pas ces identifiants.
