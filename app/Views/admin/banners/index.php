<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-banners');?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['banners']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote-middle mr-1" data-remote="<?php echo site_url('admin/banners/addbanner');?>" data-target="#modal-remote-middle" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-banner');?></button>
                        <button class="<?php echo ($roles['banners']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote" data-remote="<?php echo site_url('admin/banners/sortbanner');?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-arrows-alt-v"></i> <?php echo l('a-banners-sortable');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        
                        <table id="datatable_banner" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>

                                    <th width="7%"></th>
                                    <th width="10%"></th>
                                    <th class="hasinput" width="20%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" width="15%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_3"  placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" width="12%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4"  placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" width="12%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_5"  placeholder="<?php echo l('a-filter');?>" />
                                    </th>                      
                                    <th width="5%"></th>

                                </tr>
                                <tr>
                                    <th width="7%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="10%"><?php echo l('a-banner-file');?></th>
                                    <th width="20%"><?php echo l('a-banner-name');?></th>
                                    <th width="15%"><?php echo l('a-banner-location');?></th>
                                    <th width="12%"><?php echo l('a-banner-startdate');?></th>
                                    <th width="12%"><?php echo l('a-banner-enddate');?></th>
                                    <th width="5%"><?php echo l('a-banner-position');?></th>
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