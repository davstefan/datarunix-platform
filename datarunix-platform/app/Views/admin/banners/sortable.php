<div class="modal-header">
    <?php ?>
    <h5><?php echo l('a-banners-sortable'); ?></h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true"><i class="fal fa-times"></i></span>
    </button>
</div>
    
<div class="modal-body">
    <ul class="ui-sortable sortable-list" data-url="/admin/banners/updatebannerssortable">
        <?php $i = 1;
            foreach($banners_info_lists as $banner) : ?>
                <li class="ui-state-default ui-sortable-handle list-group-item" id="item-<?php echo $banner['banner_id'];?>">
                    <span class="btn btn-white btn-bitbucket"><i class="fal fa-arrows-alt-v"></i></span> <?php echo $banner['name'];?> <span class="badge badge-primary float-right mr-3 mt-2"><?php echo $i;?></span>
                </li>
        <?php $i++;endforeach;?>
    </ul>
        
</div>

<div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
</div>