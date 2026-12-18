<?php echo form_open(site_url('admin/settings/edituser_ajax'), 'data-async-modal method="post" id="form_edituser" enctype="multipart/form-data"'); ?>
    <div class="modal-header">
        <h5><?php echo l('a-edit-user');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
        <div class="panel-content">
            <div class="form-row">
                <div class="col-md-6 mb-3">
                    <label class="form-label"> <?php echo l('a-user-email');?> </label>
                    <input type="text" class="form-control required valid-email" name="user[email]" value="<?php echo $user['email'];?>" readonly>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label"> <?php echo l('a-user-password');?> </label>
                    <input type="password" class="form-control" name="user[password]" autocomplete="new-password">
                </div>
            </div>

            <div class="form-row">
                <div class="col-md-6 mb-3">
                    <label class="form-label"><?php echo l('a-user-name');?> <span class="text-danger">*</span></label>
                    <input type="text" class="form-control required" name="user[displayname]" value="<?php echo $user['displayname'];?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label"><?php echo l('a-user-phone');?></label>
                    <input type="text" class="form-control" name="user[phone]" value="<?php echo $user['phone'];?>">
                </div>
            </div>

            <div class="form-row">
                <div class="col-md-6 mb-3">
                    <label class="form-label"><?php echo l('a-user-language');?> </label>
                    <select name="user[language_id]" class="form-control select2 load-select2" aria-hidden="true">
                        <?php foreach($users_languages as $user_language) : ?>
                            <option value="<?php echo $user_language['language_id'];?>" <?php echo ($user_language['language_id'] == $user['language_id']) ? 'selected' : '';?> ><?php echo $user_language['name'];?></option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label"><?php echo l('a-user-role');?> </label>
                    <select name="user[role_id]" class="form-control select2 load-select2" aria-hidden="true">
                        <?php foreach($users_roles as $user_role) : ?>
                            <option value="<?php echo $user_role['role_id'];?>" <?php echo ($user_role['role_id'] == $user['role_id']) ? 'selected' : '';?> ><?php echo $user_role['role_name'];?></option>
                        <?php endforeach;?>
                    </select>
                </div>                            
            </div>
            
            <div class="form-row">

                <div class="form-group col-md-4 mb-3">
                    <?php
                        $imageProperties = [
                            'src'    => ($user['img']) ? cdn_url(get_setting("img_path_users").$user['img']) : cdn_url(get_setting("img_path_users_default")),
                            'height'  => '100',
                        ];
                        
                        echo  '<p class="mt-3">'.img($imageProperties).'</p>';
                    ?>
                </div>
                <div class="form-group col-md-4 mb-3">
                    <label class="form-label"><?php echo l('a-user-image');?></label>
                    <div class="custom-file">
                        <input type="file" name="img" id="user_u_img">
                    </div>
                </div>
                
                <div class="col-md-4 mb-3 pl-1">
                    <label class="form-label"><?php echo l('a-user-status');?> </label>
                    <div class="frame-wrap pt-1">
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" class="custom-control-input" id="user_active_0" name="user[active]" value="0" <?php echo ($user['active'] == 0) ? 'checked' : '';?>>
                            <label class="custom-control-label" for="user_active_0"><?php echo l('a-user-status-inactive');?></label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" class="custom-control-input" name="user[active]" value="1" id="user_active_1" <?php echo ($user['active'] == 1) ? 'checked' : '';?>>
                            <label class="custom-control-label" for="user_active_1"><?php echo l('a-user-status-active');?></label>
                        </div>                       
                    </div>
                </div>    
            </div>

            </div>
        <div id="msg_form_edituser"></div>
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_user">
        <input type="hidden" name="user[user_id]" value="<?php echo $user['user_id'];?>">
        <input type="hidden" name="reload_internal_page" id="reload_internal_page" value="">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
<?php echo form_close(); ?>