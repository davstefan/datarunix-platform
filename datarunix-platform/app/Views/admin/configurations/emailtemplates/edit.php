<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/configurations/editemailtemplate_ajax');?>" id="form_editemailtemplate">
    <div class="modal-header">
        <h5><?php echo l('a-edit-emailtemplate');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="form-row py-3">
            <div class="col-md-12 mb-2">
                <label class="form-label"> <?php echo l('a-emailtemplate-name');?> </label>
                <input type="text" class="form-control" readonly name="template_name" value="<?php echo $template['template_name']; ?>" >
            </div>
        </div>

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
                
                <div class="form-row">
                    <div class="col-md-12 mb-2">
                        <label for="<?php echo 'edit_'.$language['code'].'_template_subject';?>" class="form-label"> <?php echo l('a-emailtemplate-subject');?> </label>
                        <input type="text" class="form-control" id="<?php echo 'edit_'.$language['code'].'_template_subject';?>" name="emailtemplates[<?php echo $language['code'];?>][template_subject]" value="<?php echo (isset($parse_info[$language['code']]['template_subject'])) ? $parse_info[$language['code']]['template_subject'] : '';?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="col-md-12 mb-2">
                        <label for="<?php echo 'edit'.$language['code'].l('a-emailtemplate-content');?>" class="form-label"><?php echo l('a-emailtemplate-content');?> </label>
                        <div class="form-row">
                            <div class="col-md-12">
                                <textarea class="ckeditor" id="description_<?php echo $language['code'].l('a-emailtemplate-content');?>" name="emailtemplates[<?php echo $language['code'];?>][template_content]" value=""><?php echo (isset($parse_info[$language['code']]['template_content'])) ? $parse_info[$language['code']]['template_content'] : '';?></textarea>
                            </div>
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

        <div id="msg_form_editemailtemplate"></div>
    
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_emailtemplates">
        <input type="hidden" name="template_id" value="<?php echo $template['template_id'];?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>