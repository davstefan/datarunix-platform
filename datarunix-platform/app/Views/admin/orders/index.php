<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-orders');?></h2>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        
                        <table id="datatable_orders" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="5%"></th>

                                    <?php  if (count($languages) > 1){ ?>
                                        <th  width="7%"></th>
                                    <?php } ?>

                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_1" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_2"  placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" width="25%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_3"  placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" width="20%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4"  placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th class="hasinput" width="10%">
                                        <input class="form-control form-control-sm" type="text" id="col_search_4"  placeholder="<?php echo l('a-filter');?>" />
                                    </th>                     
                                    <th  width="10%"></th>
                                    <th  width="10%"></th>

                                </tr>
                                <tr>
                                    <th width="5%" data-hide="phone,tablet" class="no-sort"></th>

                                    <?php  if (count($languages) > 1){ ?>
                                        <th width="5%"><?php echo l('a-language');?></th>
                                    <?php } ?>


                                    <th width="10%"><?php echo l('a-order');?></th>
                                    <th width="10%"><?php echo l('a-order-payment-method');?></th>
                                    <th width="25%"><?php echo l('a-order-customer-name');?></th>
                                    <th width="20%"><?php echo l('a-order-customer-email');?></th>
                                    <th width="10%"><?php echo l('a-order-order-price');?></th>
                                    <th width="10%"><?php echo l('a-order-order-date');?></th>
                                    <th width="10%"><?php echo l('a-order-status');?></th>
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