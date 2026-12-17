<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-menu').' '.$parse_info[get_setting('app_language')]['name'];?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['menu']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote-middle mr-1" data-remote="<?php echo site_url('admin/menu/addmenucategory/'.$menu_id);?>" data-target="#modal-remote-middle" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-menu-category');?></button>
                        <button class="<?php echo ($roles['menu']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm btn-modal-remote" data-remote="<?php echo site_url('admin/menu/sortmenucategory/'.$menu_id);?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-arrows-alt-v"></i> <?php echo l('a-menu-sortable');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        
                    <table id="datatable_category_menu" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th style="width:5%"></th>
                    	            <th class="hasinput" style="width:25%">
                                        <input id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" type="text">
                                    </th>
                                    <th class="hasinput" style="width:15%">
                                        <input type="text" id="col_search_2" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" />
                                    </th>
                                    <th style="width:5%"></th>
                                    <th style="width:5%"></th>
                                </tr>
                                <tr>
                                    <th width="5%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="25%"><?php echo l('a-menu-name');?></th>
                                    <th width="15%"><?php echo l('a-menu-url');?></th>
                                    <th width="5%"><?php echo l('a-menu-position');?></th>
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
<script type="text/javascript">
		
    $(document).ready(function() {
    
      /** TD Manufacturers */
        var categoryenutable = $('#datatable_category_menu').DataTable({
            "sDom": "<'row'<'col-xs-12 col-sm-6'f><'col-xs-12 col-sm-6 d-flex flex-row-reverse'l>>" +
                    "t"+
                    "<'row'<'col-sm-6 col-xs-12'i><'col-xs-12 col-sm-6'p>>",
        "oTableTools": {
            "aButtons": [],
        },
        responsive: true,
        pagingType: 'first_last_numbers',
        "iDisplayLength": 25,
        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50,100, "All"]],      
            "autoWidth" : true,
            
        "aaSorting": [[ 0, "desc" ]],
        "aoColumnDefs" : [ {
            "bSortable" : false,
            "aTargets" : [ "no-sort" ]
        } ],
        "bProcessing": true,
        "bServerSide": true,
        "sAjaxSource": BASE_URL + "/admin/menu/category_menus_server_side/<?php echo $menu_id; ?>"
        });

        // Apply the filter
        $("#datatable_category_menu thead th input[type=text]").on( 'keyup', function () {
            categoryenutable
            .column( $(this).parent().index()+':visible' )
            .search( this.value )
            .draw(); 
        } );
    });

</script>