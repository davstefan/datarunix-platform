<!-- the #js-page-content id is needed for some plugins to initialize -->
<main id="js-page-content" role="main" class="page-content">
    <div class="subheader">
        <h1 class="subheader-title">
            Dashboard
        </h1>
        <div class="panel-toolbar">

        </div>
        <div class="panel-toolbar">
            <?php if (is_array($languages) && count($languages) > 0) { ?>
                <?php foreach ($languages as $language) { ?>
                    <?php foreach ($headerinfo as $info) { ?>
                        <?php if ($info['language'] == $language['code']) { ?>
                            <ul class="list-inline" id="sparks">
                                <li class="list-inline-item pr-3 border-right extra-margin">
                                    <h5> <?php echo l('a-order-total'); ?> <?php echo $language['code']; ?> <span class="txt-color-blue"><?php echo $info['invoices_price_total']; ?> LEI</span></h5>
                                </li>
                                <li class="list-inline-item pr-3 border-right">
                                    <h5> <?php echo l('a-orders'); ?> <?php echo $language['code']; ?> <span class="txt-color-blue"> <i class="fal fa-shopping-cart"></i> <?php echo $info['invoices_total']; ?></span></h5>
                                </li>
                                <li class="list-inline-item">
                                    <h5> <?php echo l('a-customers'); ?> <?php echo $language['code']; ?> <span class="txt-color-blue"> <i class="fal fa-users"></i> <?php echo $info['customers_total']; ?></span></h5>
                                </li>
                            </ul>
                        <?php } ?>
                    <?php } ?>
                <?php } ?>
            <?php } ?>
        </div>
    </div>
    <div class="fs-lg fw-300 p-5 bg-white border-faded rounded mb-g">
        <div id="last_week_chart" style="min-width: 310px; height: 400px;"></div>
        <?php echo $last_week_chart; ?>
    </div>

    <div class="row">

        <div class="col-lg-8 sortable-grid ui-sortable">
            <div id="panel-2" class="panel" data-panel-sortable="" data-panel-collapsed="" data-panel-close="" role="widget">
                <div class="panel-hdr" role="heading">
                    <h2>
                        <?php echo l('a-latest-orders'); ?>
                    </h2>

                </div>
                <div class="panel-container show">
                    <div class="panel-content">

                        <table id="datatable_dashboardorder" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="5%"></th>
                                    <?php if (count($languages) > 1) { ?>
                                        <th width="5%"></th>
                                    <?php } ?>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_1" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="25%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_3" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="20%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th width="10%"></th>
                                    <th width="10%"></th>

                                </tr>
                                <tr>
                                    <th width="5%" data-hide="phone,tablet" class="no-sort"></th>
                                    <?php if (count($languages) > 1) { ?>
                                        <th width="5%"><?php echo l('a-language'); ?></th>
                                    <?php } ?>
                                    <th width="10%"><?php echo l('a-order'); ?></th>
                                    <th width="10%"><?php echo l('a-order-payment-method'); ?></th>
                                    <th width="25%"><?php echo l('a-order-customer-name'); ?></th>
                                    <th width="20%"><?php echo l('a-order-customer-email'); ?></th>
                                    <th width="10%"><?php echo l('a-order-order-price'); ?></th>
                                    <th width="10%"><?php echo l('a-order-order-date'); ?></th>
                                    <th width="10%"><?php echo l('a-order-status'); ?></th>
                                </tr>
                            </thead>

                            <tbody>

                            </tbody>
                        </table>

                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 sortable-grid ui-sortable">
            <div id="panel-3" class="panel" data-panel-sortable="" data-panel-collapsed="" data-panel-close="" role="widget">
                <div class="panel-hdr" role="heading">
                    <h2>
                        <?php echo l('a-latest-customers'); ?>
                    </h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">

                        <table id="datatable_dashboardcustomer" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th class="hasinput" width="30%">
                                        <input type="text" id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter'); ?>">
                                    </th>
                                    <th class="hasinput" width="25%">
                                        <input type="text" id="col_search_2" class="form-control form-control-sm" placeholder="<?php echo l('a-filter'); ?>">
                                    </th>
                                    <th></th>
                                </tr>
                                <tr>
                                    <th width="30%"><?php echo l('a-customer-name'); ?></th>
                                    <th width="25%"><?php echo l('a-customer-email'); ?></th>
                                    <th width="12%"><?php echo l('a-customer-date'); ?></th>
                                </tr>
                            </thead>

                            <tbody>

                            </tbody>
                        </table>

                    </div>
                </div>
            </div>

        </div>

    </div>
</main>
<!-- this overlay is activated only when mobile menu is triggered -->
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div> <!-- END Page Content -->