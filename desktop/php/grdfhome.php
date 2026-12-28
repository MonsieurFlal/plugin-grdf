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
            <div class="cursor logoSecondary tooltips" role="link" tabindex="0"
                 onclick="window.open('https://www.paypal.com/paypalme/runningflal/2', '_blank', 'noopener,noreferrer');"
                 onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.open('https://www.paypal.com/paypalme/runningflal/2', '_blank', 'noopener,noreferrer');}"
                 title="{{Plugin 100% gratuit et fait avec passion. Un petit café sur PayPal fait toujours super plaisir ! Pensez à préciser le nom du plugin dans la note du paiement.}}">
                <i style="display: inline-block; line-height: 1;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" style="height: 1em; width: auto; vertical-align: -0.125em;">
                        <path fill="#0070ba" d="M111.4 295.9c-3.5 19.2-17.4 108.7-21.5 134-.3 1.8-1 2.5-3 2.5H12.3c-7.6 0-13.1-6.6-12.1-13.9L58.8 46.6c1.5-9.6 10.1-16.9 20-16.9 152.3 0 165.1-3.7 204 11.4 60.1 23.3 65.6 79.5 44 140.3-21.5 62.6-72.5 89.5-140.1 90.3-43.4.7-69.5-7-75.3 24.2z"/>
                        <path fill="#003087" d="M357.1 152c-1.8-1.3-2.5-1.8-3 1.3-2 11.4-5.1 22.5-8.8 33.6-39.9 113.8-150.5 103.9-204.5 103.9-6.1 0-10.1 3.3-10.9 9.4-22.6 140.4-27.1 169.7-27.1 169.7-1 7.1 3.5 12.9 10.6 12.9h63.5c8.6 0 15.7-6.3 17.4-14.9.7-5.4-1.1 6.1 14.4-91.3 4.6-22 14.3-19.7 29.3-19.7 71 0 126.4-28.8 142.9-112.3 6.5-34.8 4.6-71.4-23.8-92.6z"/>
                    </svg>
                </i><br>{{Offrir un café}}
            </div>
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
