<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-articles');?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['posts']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote-big" data-remote="<?php echo site_url('admin/posts/addpost');?>" data-target="#modal-remote-big" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-article');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        
                        <table id="datatable_posts" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th></th>
                    	            <th class="hasinput" width="40%">
                                        <input id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" type="text">
                                    </th>
                                    <th class="hasinput" width="30%">
                                        <input type="text" id="col_search_2" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th width="15%"></th>
                                    <th></th>
                                </tr>
                                <tr>
                                    <th width="7%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="40%"><?php echo l('a-post-name');?></th>
                                    <th width="30%"><?php echo l('a-category-name');?></th>
                                    <th width="15%"><?php echo l('a-post-date');?></th>
                                    <th width="8%"><?php echo l('a-post-status');?></th> 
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
