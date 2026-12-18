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
            <a class="cursor eqLogicAction logoSecondary grdfhomeDonationTile" href="https://paypal.me/runningflal/2" target="_blank" rel="noopener noreferrer" data-toggle="tooltip" title="{{Le plugin est gratuit : si vous l’appréciez, vous pouvez offrir un café à son auteur via PayPal. Pensez à préciser le nom du plugin dans la note du paiement.}}">
                <i class="fab fa-paypal"></i><br>{{Offre-moi un café}}
            </a>
        </div>
        <legend><i class="fas fa-fire"></i> {{Mes compteurs}}</legend>
        <?php if (count($eqLogics) === 0) { ?>
            <div class="text-center">{{Aucun compteur GRDF. Cliquez sur Ajouter pour commencer.}}</div>
        <?php } else { ?>
            <div class="input-group" style="margin:5px;">
                <input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic" aria-label="{{Rechercher un compteur}}">
                <div class="input-group-btn">
                    <a id="bt_resetSearch" class="btn" style="width:30px" aria-label="{{Effacer la recherche}}"><i class="fas fa-times"></i></a>
                </div>
            </div>
            <div class="eqLogicThumbnailContainer grdfhomeMeterCards">
                <?php foreach ($eqLogics as $eqLogic) {
                    $disabled = $eqLogic->getIsEnable() ? '' : 'disableCard';
                    ?>
                    <div class="eqLogicDisplayCard cursor <?php echo $disabled; ?>" data-eqLogic_id="<?php echo (int) $eqLogic->getId(); ?>">
                        <img class="grdfhomeMeterIcon" src="plugins/grdfhome/plugin_info/grdfhome_icon.png" alt="{{Compteur de gaz}}">
                        <span class="name"><?php echo $eqLogic->getHumanName(true, true); ?></span>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <div class="col-xs-12 eqLogic" style="display:none;">
        <div class="input-group pull-right" style="display:inline-flex">
            <span class="input-group-btn">
                <a class="btn btn-default btn-sm eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i> {{Configuration avancée}}</a>
                <a class="btn btn-default btn-sm eqLogicAction" data-action="copy"><i class="fas fa-copy"></i> {{Dupliquer}}</a>
                <a class="btn btn-success btn-sm eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a>
                <a class="btn btn-danger btn-sm eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
            </span>
        </div>
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation">
                <a href="#" class="eqLogicAction" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay">
                    <i class="fas fa-arrow-circle-left"></i>
                </a>
            </li>
            <li role="presentation" class="active">
                <a href="#eqlogictab" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Equipement}}</a>
            </li>
            <li role="presentation">
                <a href="#commandtab" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a>
            </li>
        </ul>
        <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="eqlogictab">
                <form class="form-horizontal">
                    <fieldset>
                        <div class="col-lg-6">
                            <legend><i class="fas fa-wrench"></i> {{Paramètres généraux}}</legend>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Nom de l'équipement}}</label>
                                <div class="col-sm-6">
                                    <input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
                                    <input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom du compteur}}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Objet parent}}</label>
                                <div class="col-sm-6">
                                    <select class="form-control eqLogicAttr" data-l1key="object_id">
                                        <option value="">{{Aucun}}</option>
                                        <?php foreach (jeeObject::buildTree(null, false) as $object) { ?>
                                            <option value="<?php echo (int) $object->getId(); ?>">
                                                <?php echo str_repeat('&nbsp;&nbsp;', (int) $object->getConfiguration('parentNumber')) . htmlspecialchars($object->getName(), ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Catégorie}}</label>
                                <div class="col-sm-8">
                                    <?php foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) {
                                        echo '<label class="checkbox-inline">';
                                        echo '<input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '">';
                                        echo htmlspecialchars($value['name'], ENT_QUOTES, 'UTF-8');
                                        echo '</label>';
                                    } ?>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Options}}</label>
                                <div class="col-sm-6">
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
                                </div>
                            </div>
                            <legend><i class="fas fa-cogs"></i> {{Paramètres spécifiques}}</legend>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Numéro PCE}}</label>
                                <div class="col-sm-6">
                                    <input class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="pce_id" placeholder="{{14 chiffres ou GI suivi de 6 chiffres}}">
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-12">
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
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <legend><i class="fas fa-info"></i> {{Informations}}</legend>
                            <div class="text-center">
                                <img src="plugins/grdfhome/plugin_info/grdfhome_icon.png" alt="GRDF Home" style="width:160px;height:160px;object-fit:contain;margin:24px auto;">
                                <p class="help-block">{{Les consommations Gazpar sont importées depuis votre espace GRDF. Les commandes et leur affichage se règlent dans l'onglet Commandes.}}</p>
                            </div>
                        </div>
                    </fieldset>
                </form>
                <hr>
            </div>
            <div role="tabpanel" class="tab-pane" id="commandtab">
                <div class="input-group pull-right" style="display:inline-flex;margin-top:5px;">
                    <span class="input-group-btn">
                        <a class="btn btn-info btn-xs roundedLeft cmdAction" data-l1key="add"><i class="fas fa-plus-circle"></i> {{Ajouter une commande}}</a>
                    </span>
                </div>
                <br><br>
                <div class="table-responsive">
                    <table id="table_cmd" class="table table-bordered table-condensed">
                        <thead>
                            <tr>
                                <th class="hidden-xs" style="min-width:50px;width:70px;">{{ID}}</th>
                                <th style="min-width:120px;width:250px;">{{Nom}}</th>
                                <th style="width:130px;">{{Type}}</th>
                                <th style="min-width:180px;">{{Logical ID}}</th>
                                <th style="min-width:100px;width:200px;">{{Paramètres}}</th>
                                <th style="min-width:260px;width:310px;">{{Options}}</th>
                                <th>{{Etat}}</th>
                                <th style="min-width:80px;width:140px;">{{Action}}</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include_file('desktop', 'grdfhome', 'css', 'grdfhome');
include_file('desktop', 'grdfhome', 'js', 'grdfhome');
include_file('core', 'plugin.template', 'js');
?>
