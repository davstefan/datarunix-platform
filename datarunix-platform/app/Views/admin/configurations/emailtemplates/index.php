<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-emailtemplates');?></h2>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        <!-- datatable start -->
                        <table id="datatable_emailtemplates" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th style="width:5%"></th>
                                    <th class="hasinput" style="width:35%">
                                        <input type="text" id="col_search_3" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" style="width:60%">
                                        <input type="text" id="col_search_4" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    
                                </tr>
                                <tr>
                                    <th width="5%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th data-class="expand" width="35%"><?php echo l('a-emailtemplate-name');?></th>
                                    <th data-hide="phone" width="60%"><?php echo l('a-emailtemplate-subject');?></th>
                                     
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