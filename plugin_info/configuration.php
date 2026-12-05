<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
?>

<div class="form-horizontal">
    <fieldset>
        <legend>{{Autorisation GRDF}}</legend>
        <p>{{Autorisez le partage des données de votre compteur GRDF avec Jeedom. Vous serez redirigé vers Jeedom Market puis vers votre espace client GRDF.}}</p>
        <p>
            <a class="btn btn-primary" href="https://cloud.jeedom.com/frontend/login.html?service=grdf" target="_blank" rel="noopener noreferrer">
                <i class="fas fa-external-link-alt"></i> {{Autoriser l'accès au compte GRDF}}
            </a>
        </p>
        <p class="alert alert-warning">
            {{Le service d'authentification Jeedom Cloud peut actuellement retourner une erreur invalid_request. Si cela arrive, le consentement ne pourra pas être finalisé et aucune donnée ne sera récupérée.}}
        </p>
    </fieldset>
</div>
