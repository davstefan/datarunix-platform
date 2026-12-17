<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-pages'); ?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['pages']['permission_a'] == 0) ? 'd-none' : ''; ?> btn btn-primary btn-sm btn-modal-remote-middle mr-1" data-remote="<?php echo site_url('admin/pages/addpages'); ?>" data-target="#modal-remote-middle" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-page'); ?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <table id="datatable_pages" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="10%"></th>
                                    <th class="hasinput" width="35%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="25%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter'); ?>" />
                                    </th>
                                    <th class="hasinput" width="15%"></th>
                                    <th class="hasinput" width="10%"></th>
                                    <th width="5%"></th>

                                </tr>
                                <tr>
                                    <th width="10%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="35%"><?php echo l('a-page-name'); ?></th>
                                    <th width="25%"><?php echo l('a-category-name'); ?></th>
                                    <th width="15%"><?php echo l('a-meta-url'); ?></th>
                                    <th width="10%"><?php echo l('a-page-add-data'); ?></th>
                                    <th width="5%"><?php echo l('a-status'); ?></th>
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