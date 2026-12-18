<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/customers/editbillingaddress_ajax'); ?>" id="form_editcustomerbillingaddress">
    <div class="modal-header">
        <h5><?php echo l('a-edit-billing'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="col-md-6 mb-3">
            <div class="frame-wrap">
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input billing" name="billing_type" id="billing_type_1" value="individual" <?php echo ($billing['billing_type'] == 'individual') ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="billing_type_1"><?php echo l('a-billing-per-person'); ?></label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input billing" name="billing_type" id="billing_type_2" value="legal" <?php echo ($billing['billing_type'] == 'legal') ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="billing_type_2"><?php echo l('a-billing-per-company'); ?></label>
                </div>
            </div>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-alias'); ?> </label>
            <input type="text" class="form-control required" name="billing_alias" value="<?php echo ($billing['billing_alias']); ?>">
        </div>

        <div class="col-md-12 mb-2 billing_individual <?php echo ($billing['billing_type'] == 'legal') ? 'd-none' : ''; ?>">
            <label class="form-label"><?php echo l('a-billing-name'); ?> </label>
            <input type="text" class="form-control  <?php echo ($billing['billing_type'] == 'individual') ? 'required' : ''; ?> required-personal" name="billing_name" value="<?php echo ($billing['billing_name']); ?>">
        </div>

        <div class="col-md-12 mb-2 billing_company <?php echo ($billing['billing_type'] == 'individual') ? 'd-none' : ''; ?>">
            <label class="form-label"><?php echo l('a-billing-company'); ?> </label>
            <input type="text" class="form-control <?php echo ($billing['billing_type'] == 'legal') ? 'required' : ''; ?> required-company" name="billing_company" value="<?php echo ($billing['billing_company']); ?>">
        </div>

        <div class="col-md-12 mb-2 billing_company <?php echo ($billing['billing_type'] == 'individual') ? 'd-none' : ''; ?>">
            <label class="form-label"><?php echo l('a-billing-tax-code'); ?> </label>
            <input type="text" class="form-control <?php echo ($billing['billing_type'] == 'legal') ? 'required' : ''; ?> required-company" name="billing_tax_code" maxlength="100" value="<?php echo ($billing['billing_tax_code']); ?>">
        </div>

        <div class="col-md-12 mb-2 billing_company <?php echo ($billing['billing_type'] == 'individual') ? 'd-none' : ''; ?>">
            <label class="form-label"><?php echo l('a-billing-trade-register'); ?> </label>
            <input type="text" class="form-control <?php echo ($billing['billing_type'] == 'legal') ? 'required' : ''; ?> required-company" name="billing_trade_register" maxlength="100" value="<?php echo ($billing['billing_trade_register']); ?>">
        </div>

        <div class="col-md-12 mb-2 billing_company <?php echo ($billing['billing_type'] == 'individual') ? 'd-none' : ''; ?>">
            <label class="form-label"><?php echo l('a-billing-company-representative'); ?> </label>
            <input type="text" class="form-control <?php echo ($billing['billing_type'] == 'legal') ? 'required' : ''; ?> required-company" name="billing_company_representative" maxlength="100" value="<?php echo ($billing['billing_company_representative']); ?>">
        </div>

        <div class="col-md-12 mb-2 billing_company <?php echo ($billing['billing_type'] == 'individual') ? 'd-none' : ''; ?>">
            <label class="form-label"><?php echo l('a-billing-representative-function'); ?> </label>
            <input type="text" class="form-control <?php echo ($billing['billing_type'] == 'legal') ? 'required' : ''; ?> required-company" name="billing_representative_function" maxlength="100" value="<?php echo ($billing['billing_representative_function']); ?>">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-address'); ?> </label>
            <input type="text" class="form-control required" name="billing_address" value="<?php echo ($billing['billing_address']); ?>">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-district'); ?> </label>
            <select name="billing_district_id" id="billing_district_id" class="form-control select-billing-districts load-select2 required-select2" aria-label="<?php echo l('a-select-district'); ?>">
                <?php
                if (isset($districts)) :
                    foreach ($districts as $district) :
                        $selected_district = ($district["district_id"] == $billing['billing_district_id']) ? 'selected' : '';
                        echo '<option value="' . $district["district_id"] . '" ' . $selected_district . '>' . $district["name"] . '</option>';
                    endforeach;
                endif;
                ?>
            </select>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-city'); ?> </label>
            <select name="billing_city_id" id="billing_city_id" class="form-control select-billing-cities required-select2" aria-label="<?php echo l('a-select-city'); ?>">
                <?php
                if (isset($cities)) :
                    foreach ($cities as $city) :
                        $selected_city = ($city["city_id"] == $billing['billing_city_id']) ? 'selected' : '';
                        echo '<option value="' . $city["city_id"] . '" ' . $selected_city . '>' . $city["name"] . '</option>';
                    endforeach;
                endif;
                ?>
            </select>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-postal-code'); ?> </label>
            <input type="text" class="form-control required" name="billing_postal_code" maxlength="100" value="<?php echo ($billing['billing_postal_code']); ?>">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-phone'); ?> </label>
            <input type="text" class="form-control required" name="billing_phone" maxlength="100" value="<?php echo ($billing['billing_phone']); ?>">
        </div>

        <div class="col-md-12 mb-4">
            <label class="form-label"><?php echo l('a-billing-email'); ?> </label>
            <input type="text" class="form-control required" name="billing_email" maxlength="100" value="<?php echo ($billing['billing_email']); ?>">
        </div>

        <div id="msg_form_editcustomerbillingaddress"></div>

    </div>

    <div class="modal-footer">
        <input type="hidden" name="billing_id" value="<?php echo $billing['billing_id']; ?>">
        <input type="hidden" name="reload_internal_page" id="reload_internal_page" value="1">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>