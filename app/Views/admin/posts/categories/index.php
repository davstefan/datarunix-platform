<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-postcategories');?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['posts']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote-middle" data-remote="<?php echo site_url('admin/posts/addpostcategory');?>" data-target="#modal-remote-middle" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-postcategory');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        
                        <table id="datatable_postscategories" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th></th>
                    	            <th class="hasinput" width="50%">
                                        <input id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" type="text">
                                    </th>
                                    <th class="hasinput" width="33%">
                                        <input type="text" id="col_search_2" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th></th>
                                </tr>
                                <tr>
                                    <th width="7%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="50%"><?php echo l('a-postcategory-name');?></th>
                                    <th width="33%"><?php echo l('a-post-meta-url');?></th>
                                    <th width="10%"><?php echo l('a-post-status');?></th> 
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