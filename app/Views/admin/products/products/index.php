<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-products'); ?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['products']['permission_a'] == 0) ? 'd-none' : ''; ?> btn btn-primary btn-sm btn-modal-remote-big" data-remote="<?php echo site_url('admin/products/addproduct'); ?>" data-target="#modal-remote-big" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-product'); ?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <table id="datatable_products" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th style="width:10%"></th>

                                    <th class="hasinput" style="width:35%">
                                        <input type="text" id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" style="width:35%">
                                        <input type="text" id="col_search_2" class="form-control form-control-sm" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" style="width:10%">
                                        <input type="text" id="col_search_3" class="form-control form-control-sm" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th style="width:10%"></th>
                                </tr>
                                <tr>
                                    <th width="10%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th data-hide="phone" width="35%"><?php echo l('a-product-name'); ?></th>
                                    <th data-hide="phone" width="35%"><?php echo l('a-product-url'); ?></th>
                                    <th data-hide="phone" width="10%"><?php echo l('a-product-price'); ?></th>
                                    <th data-hide="phone" width="10%"><?php echo l('a-status'); ?></th>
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