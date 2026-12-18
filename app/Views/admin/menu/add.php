<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/menu/addmenu_ajax');?>" id="form_addmenu">
    <div class="modal-header">
        <h5><?php echo l('a-add-productcategories').' ';?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <?php if(is_array($languages) && count($languages) > 1) { ?>
            <ul class="nav nav-pills" role="tablist">
                <?php    $i = 1; ?>
                <?php    foreach($languages as $language) { ?>
                            <li class="nav-item"><a class="nav-link <?php echo ($i == 1) ? 'active' : '';?>" data-toggle="tab" href="#nav-<?php echo $language['code'];?>"><?php echo l('a-language-'.$language['code']);?></a></li>
                <?php $i++; ?>
                <?php    } ?>
            </ul>
        <?php } ?>

        <div class="tab-content py-3">
            <?php if(is_array($languages) && count($languages) > 0) { ?>
            <?php    $i = 1; ?>
            <?php    foreach($languages as $language) { ?>
                    <div class="tab-pane fade <?php echo ($i == 1) ? 'active show' : '';?>" id="nav-<?php echo $language['code'];?>" role="tabpanel">

                        <div class="form-row">
                            <div class="col-md-6 mb-3 mt-2">
                                <label for="<?php echo 'add_'.$language['code'].'_name';?>" class="form-label"><?php echo l('a-menu-name');?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : '';?></label>
                                <input type="text" class="form-control <?php echo ($i == 1) ? 'required' : '';?>" data-url="url-<?php echo $language['code'];?>" id="<?php echo 'add_'.$language['code'].'_name';?>" name="menus[<?php echo $language['code'];?>][name]" autocomplete="off"  value="">
                            </div>

                            <div class="col-md-6 mb-3 mt-2">
                                <label for="<?php echo 'add_'.$language['code'].'_url';?>" class="form-label"> <?php echo l('a-menu-url');?> </label>
                                <input type="text" class="form-control <?php echo ($i == 1) ? 'required' : '';?>" id="<?php echo 'add_'.$language['code'].'_url';?>" name="menus[<?php echo $language['code'];?>][url]" >
                            </div>
                        </div>
                    </div>
            <?php $i++; ?>
            <?php    } ?>
            <?php } ?>
        </div>

        <div class="form-row mt-1">

            <div class="col-md-4 mb-1">
                <label class="form-label"><?php echo l('a-menu-image');?></label>
                <div class="custom-file">
                    <input type="file" class="form-control-file" name="img">
                </div>
            </div>

            <div class="col-md-5 mb-1">
                <label class="form-label"><?php echo l('a-menu-type');?> </label>
                <select class="form-control select2 load-select2 required-select2" name="type" aria-hidden="true">
                        <option value="sidebar"><?php echo l('a-menu-type-sidebar');?></option>
                        <option value="top"><?php echo l('a-menu-type-top');?></option>
                </select>
            </div>

                      
            <div class="col-md-3 mb-1">
                <label class="form-label"><?php echo l('a-status');?> </label>
                <div class="frame-wrap">
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" id="productsmenu_active_0" name="active" value="0">
                        <label class="custom-control-label" for="productsmenu_active_0"><?php echo l('a-inactive');?></label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" value="1" id="productsmenu_active_1" checked>
                        <label class="custom-control-label" for="productsmenu_active_1"><?php echo l('a-active');?></label>
                    </div>                       
                </div>
            </div>

        </div>
        
        <div id="msg_form_addmenu"></div>
    
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_menus">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>