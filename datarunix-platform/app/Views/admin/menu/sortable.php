<div class="modal-header">
    <?php ?>
    <h5><?php echo l('a-menu-sortable'); ?></h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true"><i class="fal fa-times"></i></span>
    </button>
</div>
    
<div class="modal-body">
    <ul class="nav nav-tabs justify-content-center" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#p-1" role="tab"><?php echo l('a-menu-type-sidebar'); ?></a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#p-2" role="tab"><?php echo l('a-menu-type-top'); ?></a></li>
    </ul>

    <div class="tab-content p-3">
        <div class="tab-pane fade mt-3 show active" id="p-1" role="tabpanel">

            <ul class="ui-sortable sortable-list" data-url="/admin/menu/updatemenusortable" data-datatable_id="<?php echo $datatable_id;?>">
                <?php $i = 1;
                foreach($menus_info_sidebar_lists as $menu_sidebar) : ?>
                    <li class="ui-state-default ui-sortable-handle list-group-item" id="item-<?php echo $menu_sidebar['menu_id'];?>">
                        <span class="btn btn-white btn-bitbucket"><i class="fal fa-arrows-alt-v"></i></span> <?php echo $menu_sidebar['name'];?> <span class="badge badge-primary float-right mr-3 mt-2"><?php echo $i;?></span>
                    </li>
                <?php $i++;endforeach;?>
            </ul>

        </div>

        <div class="tab-pane fade" id="p-2" role="tabpanel">
            
            <ul class="ui-sortable sortable-list" data-url="/admin/menu/updatemenusortable" data-datatable_id="<?php echo $datatable_id;?>">
                <?php $i = 1;
                foreach($menus_info_top_lists as $menu_top) : ?>
                    <li class="ui-state-default ui-sortable-handle list-group-item" id="item-<?php echo $menu_top['menu_id'];?>">
                        <span class="btn btn-white btn-bitbucket"><i class="fal fa-arrows-alt-v"></i></span> <?php echo $menu_top['name'];?> <span class="badge badge-primary float-right mr-3 mt-2"><?php echo $i;?></span>
                    </li>
                <?php $i++;endforeach;?>
            </ul>

        </div>
    </div>   
</div>

<div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
</div>