<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-reviews-list');?></h2>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        
                    <table id="datatable_review" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="2%"></th>
                                    <th width="2%"></th>
                                    <th width="5%"></th>
                                    <?php  if (count($languages) > 1){ ?>
                                        <th width="7%"></th>
                                    <?php } ?>

                                    <th class="hasinput" style="width:10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" style="width:15%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" style="width:25%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter');?>" />
                                    </th> 
                                    <th class="hasinput" style="width:15%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" style="width:10%"></th>
                                    <th class="hasinput" style="width:5%"></th>
                                </tr>
                                <tr>
                                    <th width="2%"><?php echo l('a-review-id');?></th>
                                    <th class="no-sort" width="2%"><input type="checkbox" name="checkall" id="checkall"></th>
                                    <th class="no-sort" width="5%" data-hide="phone,tablet"></th>
                                    <?php  if (count($languages) > 1){ ?>
                                        <th width="7%"><?php echo l('a-user-language');?></th>
                                    <?php } ?>

                                    <th width="10%"><?php echo l('a-review-username');?></th>
                                    <th width="15%"><?php echo l('a-review-title');?></th>
                                    <th width="25%"><?php echo l('a-review-comment');?></th>
                                    <th width="15%"><?php echo l('a-review-product');?></th>
                                    <th width="10%"><?php echo l('a-comment-date');?></th>
                                    <th width="5%"><?php echo l('a-status');?></th>
              	                </tr>
                            </thead>
		
                            <tbody>
                                
                            </tbody>
                        </table>
                        <div class="mt-2">
                            <button class="<?php echo ($roles['comments']['permission_w'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote mr-1 active_reviews" ><i class="fal fa-check"></i> <?php echo l('a-activate-reviews');?></button>
                            <button class="<?php echo ($roles['comments']['permission_w'] == 0) ? 'd-none' : '';?> btn btn-danger btn-sm btn-modal-remote mr-1 delete_reviews" ><i class="fal fa-times"></i> <?php echo l('a-delete-reviews');?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- this overlay is activated only when mobile menu is triggered -->
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div> <!-- END Page Content -->