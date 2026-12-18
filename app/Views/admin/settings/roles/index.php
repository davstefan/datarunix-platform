<main id="js-page-content" role="main" class="page-content">
   <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-roles');?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['settings_tab_3']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm inputs-modal-clean btn-modal-remote" data-remote="<?php echo site_url('admin/settings/addrole');?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-role');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        <!-- datatable start -->
                        <table id="datatable_roles" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th></th>
                    	            <th class="hasinput" width="30%">
                                        <input id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter-name');?>" type="text">
                                    </th>
                                    <th class="hasinput" width="30%">
                                        <input type="text" id="col_search_2" class="form-control form-control-sm" placeholder="<?php echo l('a-filter-description');?>" />
                                    </th>
                                    <th></th>
                                    
                                </tr>
                                <tr>
                                    <th width="7%"></th>
                                    <th width="30%"><?php echo l('a-role-name');?></th>
                                    <th width="30%"><?php echo l('a-role-description');?></th>
                                    <th width="20%"><?php echo l('a-role-date');?></th>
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

<script type="text/javascript">
	
    $(document).ready(function() {
        var rolestable = $('#datatable_roles').DataTable({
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
            "sAjaxSource": BASE_URL + "/admin/settings/roles_server_side/"
  	    });

        // Apply the filter
	    $("#datatable_roles thead th input[type=text]").on( 'keyup', function () {
            rolestable
	            .column( $(this).parent().index()+':visible' )
	            .search( this.value )
	            .draw(); 
	    } ); 
    }); 
</script>