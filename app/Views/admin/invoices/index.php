<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-invoices'); ?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['invoices']['permission_a'] == 0) ? 'd-none' : ''; ?> btn btn-primary btn-sm btn-modal-remote data-export mr-1" data-remote="<?php echo site_url('admin/invoices/sagaexport'); ?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-export-saga'); ?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <table id="datatable_invoices" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="5%"></th>
                                    <th width="5%"></th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th width="8%"></th>
                                </tr>
                                <tr>
                                    <th width="5%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="5%"><?php echo l('a-order-number'); ?></th>
                                    <th width="10%"><?php echo l('a-invoice-series-number'); ?></th>
                                    <th width="10%"><?php echo l('a-order-order-date'); ?></th>
                                    <th width="10%"><?php echo l('a-invoice-customer'); ?></th>
                                    <th width="10%"><?php echo l('a-invoice-total-payments'); ?></th>
                                    <th width="8%"><?php echo l('a-billing-col-efactura'); ?></th>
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