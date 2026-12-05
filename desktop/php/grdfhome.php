<?php
require_once __DIR__ . '/../../../../core/php/core.inc.php';

if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$plugin = plugin::byId('grdfhome');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>
<div class="row row-overflow">
    <div class="col-xs-12 eqLogicThumbnailDisplay">
        <legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
        <div class="eqLogicThumbnailContainer">
            <div class="cursor eqLogicAction logoPrimary" data-action="add">
                <i class="fas fa-plus-circle"></i><br>{{Ajouter}}
            </div>
            <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
                <i class="fas fa-wrench"></i><br>{{Configuration}}
            </div>
        </div>
        <legend><i class="fas fa-fire"></i> {{Mes compteurs}}</legend>
        <?php if (count($eqLogics) === 0) { ?>
            <div class="text-center">{{Aucun compteur GRDF. Cliquez sur Ajouter pour commencer.}}</div>
        <?php } else { ?>
            <div class="eqLogicThumbnailContainer">
                <?php foreach ($eqLogics as $eqLogic) {
                    $disabled = $eqLogic->getIsEnable() ? '' : 'disableCard';
                    ?>
                    <div class="eqLogicDisplayCard cursor <?php echo $disabled; ?>" data-eqLogic_id="<?php echo (int) $eqLogic->getId(); ?>">
                        <i class="fas fa-fire fa-3x"></i>
                        <br>
                        <span class="name"><?php echo htmlspecialchars($eqLogic->getHumanName(true, true), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="label label-info"><?php echo htmlspecialchars($eqLogic->getConfiguration('pce_id', ''), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <div class="col-xs-12 eqLogic" style="display:none;">
        <div class="input-group pull-right">
            <span class="input-group-btn">
                <a class="btn btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a>
                <a class="btn btn-danger eqLogicAction" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
            </span>
        </div>
        <ul class="nav nav-tabs">
            <li class="active"><a href="#eqlogictab" data-toggle="tab">{{Compteur et tarifs}}</a></li>
            <li><a href="#commandtab" data-toggle="tab">{{Commandes}}</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active" id="eqlogictab">
                <form class="form-horizontal">
                    <fieldset>
                        <legend>{{Compteur}}</legend>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Nom}}</label>
                            <div class="col-sm-6">
                                <input class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
                                <input class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom du compteur}}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{E-mail GRDF}}</label>
                            <div class="col-sm-6">
                                <input type="email" autocomplete="username" required class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="grdf_email" placeholder="{{E-mail de connexion au compte GRDF}}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Mot de passe GRDF}}</label>
                            <div class="col-sm-6">
                                <input type="password" autocomplete="current-password" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="grdf_password">
                                <p class="help-block">{{Ces identifiants sont enregistrés dans la configuration Jeedom de cet équipement et utilisés uniquement pour se connecter directement à GRDF.}}</p>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Numéro PCE}}</label>
                            <div class="col-sm-6">
                                <input class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="pce_id" placeholder="{{14 chiffres ou GI suivi de 6 chiffres}}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Options}}</label>
                            <div class="col-sm-6">
                                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked> {{Activer}}</label>
                                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked> {{Visible}}</label>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{Tarifs TTC et dates d'effet}}</legend>
                        <p class="help-block">{{Ajoutez une ligne à chaque changement de tarif. L'abonnement est en euros par mois et le prix du gaz en euros par kWh. L'abonnement est réparti sur les jours du mois. Le coût affiché est une estimation, pas une facture.}}</p>
                        <input type="hidden" class="eqLogicAttr" data-l1key="configuration" data-l2key="tariff_history" id="tariff_history">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="table_tariffs">
                                <thead>
                                    <tr>
                                        <th>{{Date d'effet}}</th>
                                        <th>{{Abonnement mensuel (€ TTC)}}</th>
                                        <th>{{Prix du kWh (€ TTC)}}</th>
                                        <th>{{Action}}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-default" id="bt_addTariff">
                            <i class="fas fa-plus"></i> {{Ajouter un tarif}}
                        </button>
                    </fieldset>
                </form>
            </div>
            <div class="tab-pane" id="commandtab">
                <br>
                <table id="table_cmd" class="table table-bordered table-condensed">
                    <thead><tr><th>{{Nom}}</th><th>{{Type}}</th><th>{{Unité}}</th><th>{{Actions}}</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include_file('core', 'plugin.template', 'js');
include_file('desktop', 'grdfhome', 'css', 'grdfhome');
include_file('desktop', 'grdfhome', 'js', 'grdfhome');
?>
