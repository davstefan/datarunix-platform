<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-customers'); ?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['customers']['permission_a'] == 0) ? 'd-none' : ''; ?> btn btn-primary btn-sm btn-modal-remote mr-1" data-remote="<?php echo site_url('admin/customers/add'); ?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-customer'); ?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <table id="datatable_customers" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="7%"></th>

                                    <?php if (count($languages) > 1) { ?>
                                        <th width="7%"></th>
                                    <?php } ?>

                                    <th class="hasinput" width="25%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_1" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>

                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_3" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th width="7%"></th>
                                    <th width="7%"></th>

                                </tr>
                                <tr>
                                    <th width="7%" data-hide="phone,tablet" class="no-sort"></th>

                                    <?php if (count($languages) > 1) { ?>
                                        <th width="7%"><?php echo l('a-customer-language'); ?></th>
                                    <?php } ?>

                                    <th width="25%"><?php echo l('a-customer-name'); ?></th>
                                    <th width="15%"><?php echo l('a-customer-email'); ?></th>
                                    <th width="10%"><?php echo l('a-customer-date'); ?></th>
                                    <th width="10%"><?php echo l('a-customer-lastlogin'); ?></th>
                                    <th width="7%"><?php echo l('a-customer-account-status'); ?></th>
                                    <th width="7%"><?php echo l('a-customer-status'); ?></th>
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