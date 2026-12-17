<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-users');?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['settings_tab_2']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm inputs-modal-clean btn-modal-remote" data-remote="<?php echo site_url('admin/settings/adduser');?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-user');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        <!-- datatable start -->
                        <table id="datatable_user" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th></th>
                    	            <th class="hasinput" width="20%">
                                        <input id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter-name');?>" type="text">
                                    </th>
                                    <th class="hasinput" width="20%">
                                        <input type="text" id="col_search_2" class="form-control form-control-sm" placeholder="<?php echo l('a-filter-email');?>" />
                                    </th>
                                    <th class="hasinput" width="13%">
                                        <input type="text" id="col_search_3" class="form-control form-control-sm" placeholder="<?php echo l('a-filter-phone');?>" />
                                    </th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                </tr>
                                <tr>
                                    <th width="7%"></th>
                                    <th width="20%"><?php echo l('a-user-name');?></th>
                                    <th width="20%"><?php echo l('a-user-email');?></th>
                                    <th width="13%"><?php echo l('a-user-phone');?></th>
                                    <th width="10%"><?php echo l('a-user-date');?></th>
                                    <th width="15%"><?php echo l('a-user-role');?></th>
                                    <th width="10%"><?php echo l('a-user-status');?></th> 
              	                </tr>
                            </thead>
		
                            <tbody>
                                
                            </tbody>
                        </table>
                        <!-- datatable end -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- this overlay is activated only when mobile menu is triggered -->
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div> <!-- END Page Content -->
