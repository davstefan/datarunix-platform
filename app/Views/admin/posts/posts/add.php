<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/posts/addpost_ajax');?>" id="form_addpost">
    <div class="modal-header">
        <h5><?php echo l('a-add-post');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
         
    <ul class="nav nav-pills" role="tablist">
            <?php 
                if(is_array($languages) && count($languages) > 1) :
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
        
        <div class="tab-content py-3 pr-2">
            <?php 
                if(is_array($languages) && count($languages) > 0) : 
                    $i = 1;
                    foreach($languages as $language) : 
            ?>
            <div class="tab-pane fade <?php echo ($i == 1) ? 'active show' : '';?>" id="nav-<?php echo $language['code'];?>" role="tabpanel">
                
                <div class="form-row">
                    <div class="col-md-8 mb-3 mt-2">
                        <label for="<?php echo 'add_'.$language['code'].'_name';?>" class="form-label"><?php echo l('a-post-name');?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : '';?></label>
                        <input type="text" class="form-control required slugify <?php echo ($i == 1) ? 'required' : '';?>" data-url="url-<?php echo $language['code'];?>" id="<?php echo 'add_'.$language['code'].'_name';?>" name="posts[<?php echo $language['code'];?>][name]" autocomplete="off"  value="">
                    </div>
                </div>

                <div class="form-row">
                    <div class="col-md-12 mb-2">
                        <label for="<?php echo 'edit'.$language['code'].l('a-post-short-description');?>" class="form-label"><?php echo l('a-post-short-description');?> </label>
                        <div class="form-row">
                            <div class="col-md-12">
                                <textarea class="form-control " rows="3" id="short_description_<?php echo $language['code'];?>" name="posts[<?php echo $language['code'];?>][short_description]" value=""></textarea>
                            </div>
                        </div> 
                    </div>
                </div>

                <div class="form-row">
                    <div class="col-md-12 mb-2">
                        <label for="<?php echo 'edit'.$language['code'].l('a-post-description');?>" class="form-label"><?php echo l('a-post-description');?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : '';?></label>
                        <div class="form-row">
                            <div class="col-md-12">
                                <textarea class="ckeditor required" id="description_<?php echo $language['code'];?>" name="posts[<?php echo $language['code'];?>][description]" value=""></textarea>
                            </div>
                        </div> 
                    </div>
                </div>
                
                    <div class="form-row">
                        <div class="col-md-12 mb-3">
                            <label for="<?php echo 'add_'.$language['code'].'_meta_url';?>" class="form-label"> <?php echo l('a-post-meta-url');?> </label>
                            <input type="text" class="form-control url-<?php echo $language['code'];?>" id="<?php echo 'add_'.$language['code'].'_meta_url';?>" name="posts[<?php echo $language['code'];?>][url]" >
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="col-md-12 mb-2">
                            <label for="<?php echo 'add_'.$language['code'].'_meta_title';?>" class="form-label"> <?php echo l('a-post-meta-title');?> </label>
                            <input type="text" class="form-control" id="<?php echo 'add_'.$language['code'].'_meta_title';?>" name="posts[<?php echo $language['code'];?>][meta_title]" >
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="col-md-12 mb-2">
                            <label for="<?php echo 'add_'.$language['code'].'_meta_description';?>" class="form-label"><?php echo l('a-post-meta-description');?> </label>
                            <input type="text" class="form-control" id="<?php echo 'add_'.$language['code'].'_meta_description';?>" name="posts[<?php echo $language['code'];?>][meta_description]"  value="">
                        </div>
                    </div>
                   <!-- 
                    <div class="form-row">
                        <div class="col-md-12 mb-3">
                            <label for="<?php echo 'add_'.$language['code'].'_meta_tags';?>" class="form-label"> <?php echo l('a-post-meta-tags');?> </label>
                            <input type="text" class="form-control" name="meta_tags" value="" data-role="tagsinput">
                        </div>
                    </div>
                    -->
                    
                
            </div>
            <?php 
                    $i++;
                    endforeach;
                endif;
            ?>
        </div>
        

        <div class="form-row pt-3">

            <div class="col-md-6 mb-2">
                <label class="form-label"><?php echo l('a-posts-category');?> </label>
                <select class="form-control select2 load-select2" name="category_id" aria-hidden="true">
                    <?php foreach($categories[get_setting('app_language')] as $category) : ?>
                        <option value="<?php echo $category['category_id'];?>"><?php echo (isset($category['name'])) ? $category['name'] : '';?></option>
                    <?php endforeach;?>
                </select>
            </div>

            <div class="col-md-6 mb-2">
                <label class="form-label"><?php echo l('a-posts-user');?> </label>
                <select class="form-control select2 load-select2" name="user_id" aria-hidden="true">
                    <?php foreach($userslist as $userlist) : ?>
                        <option value="<?php echo $userlist['user_id'];?>"><?php echo $userlist['displayname'];?></option>
                    <?php endforeach;?>
                </select>
            </div>

        </div>

        <div class="form-row">
                
            <div class="col-md-6 mb-2">
                <label class="form-label"> <?php echo l('a-post-date');?> </label>
                <input type="text" class="form-control editstartdate" name="post_date" value="<?php echo date('Y-m-d');?>" aria-label="date">
            </div>

            <div class="col-md-2 mb-2">
                <label class="form-label"> <?php echo l('a-post-time');?> </label>
                <input type="text" class="form-control time" name="post_time" value="<?php echo date("H:i");?>" >
            </div>

        </div>

        <div class="form-row">

            <div class="col-md-4 mb-2">
                <label class="form-label"><?php echo l('a-user-image');?></label>
                <div class="custom-file">
                    <input type="file" class="form-control-file" name="img">
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label"><?php echo l('a-post-recommended');?> </label>
                <div class="frame-wrap">
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="recommended" id="addpost_recommended_0" value="0" checked>
                        <label class="custom-control-label" for="addpost_recommended_0"><?php echo l('a-post-no');?></label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="recommended" value="1" id="addpost_recommended_1" >
                        <label class="custom-control-label" for="addpost_recommended_1"><?php echo l('a-post-yes');?></label>
                    </div>                       
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label"><?php echo l('a-status');?> </label>
                <div class="frame-wrap">
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" id="addpost_active_0" value="0">
                        <label class="custom-control-label" for="addpost_active_0"><?php echo l('a-inactive');?></label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" value="1" id="addpost_active_1" checked>
                        <label class="custom-control-label" for="addpost_active_1"><?php echo l('a-active');?></label>
                    </div>                       
                </div>
            </div>
        </div>
        
        <div id="msg_form_addpost"></div>
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_posts">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>