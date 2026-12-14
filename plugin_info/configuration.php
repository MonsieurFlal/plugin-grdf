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
        <div class="form-group">
            <label class="col-sm-3 control-label">{{E-mail GRDF}}</label>
            <div class="col-sm-6">
                <input type="email" autocomplete="username" class="configKey form-control" data-l1key="grdf_email" value="<?php echo htmlspecialchars((string) config::byKey('grdf_email', 'grdfhome'), ENT_QUOTES, 'UTF-8'); ?>" placeholder="{{E-mail de connexion au compte GRDF}}" style="padding:6px 12px;">
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 control-label">{{Mot de passe GRDF}}</label>
            <div class="col-sm-6">
                <input type="password" autocomplete="current-password" class="configKey form-control" data-l1key="grdf_password" value="<?php echo htmlspecialchars((string) config::byKey('grdf_password', 'grdfhome'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>
        <p>{{Le plugin se connecte directement au site client GRDF et n’utilise pas le relais Cloud Jeedom ni le parcours de consentement qui échoue actuellement.}}</p>
        <p class="alert alert-warning">
            {{Cette méthode repose sur des interfaces web non documentées de GRDF. Un changement du site, un captcha ou une authentification renforcée peut interrompre la récupération. Les identifiants restent enregistrés dans Jeedom et ne doivent jamais être partagés dans les logs ou sur un forum public.}}
        </p>
    </fieldset>
</div>
