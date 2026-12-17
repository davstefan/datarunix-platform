<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/settings/editsetting_ajax');?>" id="form_editsetting">
    <div class="modal-header">
        <h5><?php echo l('a-edit-setting');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
         
        <nav>
          <div class="nav nav-tabs" id="nav-tab" role="tablist">
            <?php 
            if(is_array($languages) && count($languages) > 0) : 
             $i = 1;
             foreach($languages as $language) : ?>
              <button class="nav-link <?php echo ($i == 1) ? 'active' : '';?>" id="nav-<?php echo $language['code'];?>-tab" data-toggle="tab" data-target="#nav-<?php echo $language['code'];?>" type="button" role="tab" aria-controls="nav-<?php echo $language['code'];?>" aria-selected="true"><?php echo l('a-language-'.$language['code']);?></button>
             <?php 
             $i++;
             endforeach;
            endif;?>
          </div>
        </nav>
        <div class="tab-content" id="nav-tabContent">
          <?php 
            if(is_array($languages) && count($languages) > 0) : 
             $i = 1;
             foreach($languages as $language) : ?>
              <div class="tab-pane fade <?php echo ($i == 1) ? 'show active' : '';?>" id="nav-<?php echo $language['code'];?>" role="tabpanel" aria-labelledby="nav-<?php echo $language['code'];?>-tab">
                
                <div class="form-group mt-3">
                  <label for="<?php echo 'edit'.$language['code'].l('a-'.$settings['settings_name']);?>" class="form-label"><?php echo l('a-'.$settings['settings_name']);?></label>
                  <input type="text" id="<?php echo 'edit'.$language['code'].l('a-'.$settings['settings_name']);?>" name="settings[<?php echo $language['code'];?>][settings_value]" class="form-control" value="<?php echo (isset($parse_info[$language['code']]['settings_value'])) ? $parse_info[$language['code']]['settings_value'] : '';?>">
                </div>
              
              </div>
             <?php 
             $i++;
             endforeach;
            endif;?>
        </div>
        
        <div id="msg_form_editsetting"></div>
    
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_settings">
        <input type="hidden" name="setting[settings_id]" value="<?php echo $settings['settings_id'];?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>