<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
?>

<div class="form-horizontal">
    <fieldset>
        <legend>{{Connexion GRDF}}</legend>
        <p>{{Renseignez votre e-mail et votre mot de passe GRDF dans chaque équipement. Le plugin se connecte directement au site client et n’utilise pas le relais Cloud Jeedom ni le parcours de consentement qui échoue actuellement.}}</p>
        <p class="alert alert-warning">
            {{Cette méthode repose sur des interfaces web non documentées de GRDF. Un changement du site, un captcha ou une authentification renforcée peut interrompre la récupération. Les identifiants restent enregistrés dans Jeedom et ne doivent jamais être partagés dans les logs ou sur un forum public.}}
        </p>
    </fieldset>
</div>
