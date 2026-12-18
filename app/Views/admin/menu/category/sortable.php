<div class="modal-header">
    <?php ?>
    <h5><?php echo l('a-menu-sortable'); ?></h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true"><i class="fal fa-times"></i></span>
    </button>
</div>
    
<div class="modal-body">
    <ul class="ui-sortable sortable-list" data-url="/admin/menu/updatemenusortable" data-datatable_id="<?php echo $datatable_id;?>">
        <?php $i = 1;
        foreach($menus_info_lists as $menu) : ?>
            <li class="ui-state-default ui-sortable-handle list-group-item" id="item-<?php echo $menu['menu_id'];?>">
                <span class="btn btn-white btn-bitbucket"><i class="fal fa-arrows-alt-v"></i></span> <?php echo $menu['name'];?> <span class="badge badge-primary float-right mr-3 mt-2"><?php echo $i;?></span>
            </li>
        <?php $i++;endforeach;?>
    </ul>   
</div>

<div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
</div>