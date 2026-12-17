<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-menu');?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['menu']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote-middle mr-1" data-remote="<?php echo site_url('admin/menu/addmenu');?>" data-target="#modal-remote-middle" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-menu');?></button>
                        <button class="<?php echo ($roles['menu']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote" data-remote="<?php echo site_url('admin/menu/sortmenu');?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-arrows-alt-v"></i> <?php echo l('a-menu-sortable');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        
                    <table id="datatable_menus" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th style="width:6%"></th>
                                    <th style="width:5%"></th>
                                    <th style="width:5%"></th>
                    	            <th class="hasinput" style="width:25%">
                                        <input id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" type="text">
                                    </th>
                                    <th style="width:3%"></th>
                                    <th style="width:5%"></th>
                                </tr>
                                <tr>
                                    <th width="6%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="5%"><?php echo l('a-menu-image');?></th>
                                    <th width="5%"><?php echo l('a-menu-type');?></th>
                                    <th width="25%"><?php echo l('a-menu-name');?></th>
                                    <th width="3%"><?php echo l('a-menu-position');?></th>
                                    <th width="5%"><?php echo l('a-status');?></th> 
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
