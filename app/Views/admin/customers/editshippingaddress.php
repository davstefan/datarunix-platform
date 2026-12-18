<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/customers/editshippingaddress_ajax');?>" id="form_editshippingaddress">
    <div class="modal-header">
        <h5><i class="fal fa-truck"></i> <?php echo l('a-edit-shipping-list');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-shipping-alias');?> </label>
            <input type="text" class="form-control required" name="shipping_alias"  value="<?php echo $shipping['shipping_alias'];?>">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-shipping-name');?> </label>
            <input type="text" class="form-control required " name="shipping_name"  value="<?php echo $shipping['shipping_name'];?>">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-shipping-address');?> </label>
            <input type="text" class="form-control required" name="shipping_address"  value="<?php echo $shipping['shipping_address'];?>">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-shipping-district');?> </label>
            <select name="shipping_district_id" id="shipping_district_id" class="form-control select-shipping-districts load-select2 required-select2" aria-label="<?php echo l('a-select-district');?>">
                <?php
                if(isset($districts)) : 
                  foreach($districts as $district) : 
                     $selected_district = ($district["district_id"] == $shipping['shipping_district_id']) ? 'selected' : '';
                     echo '<option value="'.$district["district_id"].'" '.$selected_district.'>'.$district["name"].'</option>';
                  endforeach;
                endif;
                ?>
            </select>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-shipping-city');?> </label>
            <select name="shipping_city_id" id="shipping_city_id" class="form-control select-shipping-cities required-select2" aria-label="<?php echo l('a-select-city');?>">
              <?php
                if(isset($cities)) : 
                  foreach($cities as $city) : 
                     $selected_city = ($city["city_id"] == $shipping['shipping_city_id']) ? 'selected' : '';
                     echo '<option value="'.$city["city_id"].'" '.$selected_city.'>'.$city["name"].'</option>';
                  endforeach;
                endif;
                ?>
            </select>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-shipping-postal-code');?> </label>
            <input type="text" class="form-control" name="shipping_postal_code" maxlength="100" value="<?php echo $shipping['shipping_postal_code'];?>">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-shipping-phone');?> </label>
            <input type="text" class="form-control required" name="shipping_phone" maxlength="100" value="<?php echo $shipping['shipping_phone'];?>">
        </div>

        <div class="col-md-12 mb-4">
            <label class="form-label"><?php echo l('a-shipping-email');?> </label>
            <input type="text" class="form-control required valid-email" name="shipping_email" maxlength="100" value="<?php echo $shipping['shipping_email'];?>">
        </div>

        <div id="msg_form_editshippingaddress
        "></div>
    
    </div>

    <div class="modal-footer">
        <input type="hidden" name="shipping_id" value="<?php echo $shipping['shipping_id'];?>">
        <input type="hidden" name="reload_internal_page" id="reload_internal_page" value="1">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>