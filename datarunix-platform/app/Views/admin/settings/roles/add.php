<?php echo form_open(site_url('admin/settings/addrole_ajax'), 'id="form_addrole" data-async-modal method="post"'); ?>
    <div class="modal-header">
        <h5><?php echo l('a-add-role');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
        <div class="panel-content">
            <div class="form-row">
                <div class="col-md-6 mb-3">
                    <label class="form-label"> <?php echo l('a-role-name');?> <span class="text-danger">*</span></label>
                    <input type="text" class="form-control required" name="role[role_name]" autocomplete="off">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label"> <?php echo l('a-role-description');?> <span class="text-danger">*</span></label>
                    <input type="text" class="form-control required" name="role[role_description]">
                </div>
            </div>

            <div class="form-row mh500 mb-5">
                <div class="col-md-12 mb-3">
                    <label><?php echo l('a-role-select');?></label>
                    <table class="table table-bordered table-striped">
                        <tr>
                            <th></th>
                            <th><?php echo l('a-role-permission-read');?></th>
                            <th><?php echo l('a-role-permission-edit');?></th>
                            <th><?php echo l('a-role-permission-add');?></th>
                            <th><?php echo l('a-role-permission-delete');?></th>
                        </tr>
                        <?php foreach($users_roles_modules as $user_role_module) : ?>
                        <tr>
                            <th><strong><?php echo ucfirst($user_role_module['module_name']);?></strong></td>
                            <th><select class="form-control" name="permission[<?php echo $user_role_module['module_id'];?>][permission_r]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option><option value="2"><?php echo l('a-personal');?></option></select></th>
                            <th><select class="form-control" name="permission[<?php echo $user_role_module['module_id'];?>][permission_w]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option><option value="2"><?php echo l('a-personal');?></option></select></th>
                            <th><select class="form-control" name="permission[<?php echo $user_role_module['module_id'];?>][permission_a]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option></select></th>
                            <th><select class="form-control" name="permission[<?php echo $user_role_module['module_id'];?>][permission_d]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option><option value="2"><?php echo l('a-personal');?></option></select></th>
                        </tr>
                        
                        <?php if(is_array($user_role_module['modules']) && count($user_role_module['modules']) > 0) : 
                            foreach($user_role_module['modules'] as $module) : ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;<?php echo ucfirst($module['module_name']);?></td>
                                <td><select class="form-control" name="permission[<?php echo $module['module_id'];?>][permission_r]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option><option value="2"><?php echo l('a-personal');?></option></select></td>
                                <td><select class="form-control" name="permission[<?php echo $module['module_id'];?>][permission_w]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option><option value="2"><?php echo l('a-personal');?></option></select></td>
                                <td><select class="form-control" name="permission[<?php echo $module['module_id'];?>][permission_a]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option></select></td>
                                <td><select class="form-control" name="permission[<?php echo $module['module_id'];?>][permission_d]"><option value="0"><?php echo l('a-none');?></option><option value="1"><?php echo l('a-all');?></option><option value="2"><?php echo l('a-personal');?></option></select></td>
                            </tr>
                            <?php endforeach;
                        endif;?>
                        <?php endforeach;?>                    
                    </table> 
                </div>
            </div>
            
        </div>
        <div id="msg_form_addrole"></div>
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_roles">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
<?php echo form_close(); ?>
