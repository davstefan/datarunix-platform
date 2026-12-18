<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/menu/editmenucategory_ajax');?>" id="form_editmenucategory">
    <div class="modal-header">
        <h5><?php echo l('a-edit-menu').' ';?><?php echo ($menu['menu_id']) ?  $parse_info[get_setting('app_language')]['name'] : ''; ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <ul class="nav nav-pills" role="tablist">
            <?php 
                if(is_array($languages) && count($languages) > 0) : 
                    $i = 1;
                    foreach($languages as $language) : 
            ?>
                        <li class="nav-item"><a class="nav-link <?php echo ($i == 1) ? 'active' : '';?>" data-toggle="tab" href="#nav-<?php echo $language['code'];?>"><?php echo l('a-language-'.$language['code']);?></a></li>
            <?php 
                $i++;
                    endforeach;
                endif;
            ?>
        </ul>
        
        <div class="tab-content py-3">
            <?php 
                if(is_array($languages) && count($languages) > 0) : 
                    $i = 1;
                    foreach($languages as $language) : 
            ?>
            <div class="tab-pane fade <?php echo ($i == 1) ? 'active show' : '';?>" id="nav-<?php echo $language['code'];?>" role="tabpanel">
                
                <div class="form-row pt-3">

                    <div class="col-md-6 mb-3 mt-2">
                        <label for="<?php echo 'edit_'.$language['code'].'_name';?>" class="form-label"><?php echo l('a-menu-name');?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : '';?></label>
                        <input type="text" class="form-control <?php echo ($i == 1) ? 'required' : '';?>" id="<?php echo 'edit_'.$language['code'].'_name';?>" name="menus[<?php echo $language['code'];?>][name]" value="<?php echo (isset($parse_info[$language['code']]['name'])) ? $parse_info[$language['code']]['name'] : '';?>">
                    </div>

                    <div class="col-md-6 mb-3 mt-2">
                        <label for="<?php echo 'edit_'.$language['code'].'_url';?>" class="form-label"><?php echo l('a-menu-url');?> </label>
                        <input type="text" class="form-control <?php echo ($i == 1) ? 'required' : '';?>" id="<?php echo 'edit_'.$language['code'].'_url';?>" name="menus[<?php echo $language['code'];?>][url]" value="<?php echo (isset($parse_info[$language['code']]['url'])) ? $parse_info[$language['code']]['url'] : '';?>">
                    </div>

                </div>

            </div>
            <?php 
                    $i++;
                    endforeach;
                endif;
            ?>
        </div>

        <div class="form-row mt-3">

            <div class="col-md-3 mb-3">
                <label class="form-label"><?php echo l('a-status');?> </label>
                <div class="frame-wrap">
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" id="productsmenu_active_0" name="active" value="0" <?php echo ($menu['active'] == 0) ? 'checked' : '';?>>
                        <label class="custom-control-label" for="productsmenu_active_0"><?php echo l('a-inactive');?></label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" value="1" id="productsmenu_active_1" <?php echo ($menu['active'] == 1) ? 'checked' : '';?>>
                        <label class="custom-control-label" for="productsmenu_active_1"><?php echo l('a-active');?></label>
                    </div>                       
                </div>
            </div>

        </div>

        <div class="py-3" id="msg_form_editmenucategory"></div>
    
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_category_menu">
        <input type="hidden" name="menu_id" value="<?php echo $menu['menu_id'];?>">
        <input type="hidden" name="type" value="<?php echo $menu['type']; ?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>