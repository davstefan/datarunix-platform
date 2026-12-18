<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/banners/editbanners_ajax');?>" id="form_editbanners">
    <div class="modal-header">
        <h5><?php echo l('a-edit-banner');?></h5>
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

                    <div class="col-md-8 mb-3">
                        <label for="<?php echo 'edit_'.$language['code'].'_name';?>" class="form-label"><?php echo l('a-banner-name');?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : '';?></label>
                        <input type="text" class="form-control <?php echo ($i == 1) ? 'required' : '';?>" id="<?php echo 'edit_'.$language['code'].'_name';?>" name="banners[<?php echo $language['code'];?>][name]" value="<?php echo (isset($parse_info[$language['code']]['name'])) ? $parse_info[$language['code']]['name'] : '';?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label"><?php echo l('a-banner-location');?> </label>
                        <select class="form-control select2 load-select2 required-select2" name="banners[<?php echo $language['code'];?>][location_id]" aria-hidden="true">
                            <?php foreach($bannerslists as $bannerlist) : ?>
                                <option value="<?php echo $bannerlist['location_id'];?>" <?php echo (isset($parse_info[$language['code']]['location_id']) && $parse_info[$language['code']]['location_id'] == $bannerlist['location_id']) ? 'selected' : '';?> ><?php echo $bannerlist['location_name'];?></option>
                            <?php endforeach;?>
                        </select>
                    </div>

                </div>
                <div class="form-row">

                    <div class="col-md-12 mb-3">
                        <label for="<?php echo 'edit_'.$language['code'].'_text_1';?>" class="form-label"><?php echo l('a-banner-text_1');?> </label>
                        <input type="text" class="form-control " id="<?php echo 'edit_'.$language['code'].'_text_1';?>" name="banners[<?php echo $language['code'];?>][text_1]" value="<?php echo (isset($parse_info[$language['code']]['text_1'])) ? $parse_info[$language['code']]['text_1'] : '';?>">
                    </div>
                </div>

                <div class="form-row">

                    <div class="col-md-12 mb-3">
                        <label for="<?php echo 'edit_'.$language['code'].'_text_2';?>" class="form-label"><?php echo l('a-banner-text_2');?> </label>
                        <input type="text" class="form-control " id="<?php echo 'edit_'.$language['code'].'_text_2';?>" name="banners[<?php echo $language['code'];?>][text_2]" value="<?php echo (isset($parse_info[$language['code']]['text_2'])) ? $parse_info[$language['code']]['text_2'] : '';?>">
                    </div>
                </div>

                <div class="form-row">

                    <div class="col-md-12 mb-3">
                        <label for="<?php echo 'edit_'.$language['code'].'_text_3';?>" class="form-label"><?php echo l('a-banner-text_3');?> </label>
                        <input type="text" class="form-control " id="<?php echo 'edit_'.$language['code'].'_text_3';?>" name="banners[<?php echo $language['code'];?>][text_3]" value="<?php echo (isset($parse_info[$language['code']]['text_3'])) ? $parse_info[$language['code']]['text_3'] : '';?>">
                    </div>
                </div>

                <div class="form-row">

                    <div class="col-md-12 mb-3">
                        <label for="<?php echo 'edit_'.$language['code'].'_text_4';?>" class="form-label"><?php echo l('a-banner-text_4');?> </label>
                        <input type="text" class="form-control " id="<?php echo 'edit_'.$language['code'].'_text_4';?>" name="banners[<?php echo $language['code'];?>][text_4]" value="<?php echo (isset($parse_info[$language['code']]['text_4'])) ? $parse_info[$language['code']]['text_4'] : '';?>">
                    </div>
                </div>

                <div class="form-row">
                
                    <div class="col-md-4 mb-3">
                        <label class="form-label"> <?php echo l('a-banner-startdate');?> </label>
                        <input type="text" class="form-control startdate" name="banners[<?php echo $language['code'];?>][startdate]" value="<?php echo (isset($parse_info[$language['code']]['startdate'])) ? date('Y-m-d', strtotime($parse_info[$language['code']]['startdate'])) : '';?>" aria-label="date">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label"> <?php echo l('a-banner-enddate');?> </label>
                        <input type="text" class="form-control enddate" name="banners[<?php echo $language['code'];?>][enddate]" value="<?php echo (isset($parse_info[$language['code']]['enddate'])) ? date('Y-m-d', strtotime($parse_info[$language['code']]['enddate'])) : '';?>" aria-label="date">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label"><?php echo l('a-banner-permanent');?> </label>
                        <div class="frame-wrap">
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" class="custom-control-input" name="banners[<?php echo $language['code'];?>][permanent]" id="addpermanent_active_0" value="0" <?php echo (isset($parse_info[$language['code']]['permanent']) && $parse_info[$language['code']]['permanent'] == 0) ? 'checked' : '';?>>
                                <label class="custom-control-label" for="addpermanent_active_0"><?php echo l('a-no');?></label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" class="custom-control-input" name="banners[<?php echo $language['code'];?>][permanent]" id="addpermanent_active_1" value="1" <?php echo (isset($parse_info[$language['code']]['permanent']) && $parse_info[$language['code']]['permanent'] == 1) ? 'checked' : '';?>>
                                <label class="custom-control-label" for="addpermanent_active_1"><?php echo l('a-yes');?></label>
                            </div>                       
                        </div>
                    </div>

                </div>

                <div class="form-row">

                    <div class="col-md-8 mb-3">
                        <label for="<?php echo 'add_'.$language['code'].'_url';?>" class="form-label"><?php echo l('a-banner-url');?> </label>
                        <input type="text" class="form-control" id="<?php echo 'add_'.$language['code'].'_url';?>" name="banners[<?php echo $language['code'];?>][url]" value="<?php echo (isset($parse_info[$language['code']]['url'])) ? $parse_info[$language['code']]['url'] : '';?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label"><?php echo l('a-banner-file');?></label>
                        <div class="custom-file">
                            <input type="file" class="form-control-file" name="banners[<?php echo $language['code'];?>][file]">
                        </div>
                    </div>

                </div>
                
                
            </div>
            <?php 
                    $i++;
                    endforeach;
                endif;
            ?>
        </div>

        <div id="msg_form_editbanners"></div>
    
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_banner">
        <input type="hidden" name="banner_id" value="<?php echo $banner['banner_id'];?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>