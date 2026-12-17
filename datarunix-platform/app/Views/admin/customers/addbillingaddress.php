<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/customers/addbillingaddress_ajax'); ?>" id="form_addbillingaddress">
    <div class="modal-header">
        <h5><i class="fal fa-file-invoice"></i> <?php echo l('a-add-billing-list'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="col-md-6 mb-3">
            <div class="frame-wrap">
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input billing" name="billing_type" id="billing_type_0" value="individual">
                    <label class="custom-control-label" for="billing_type_0"><?php echo l('a-billing-per-person'); ?></label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input billing" name="billing_type" id="billing_type_1" value="legal" checked>
                    <label class="custom-control-label" for="billing_type_1"><?php echo l('a-billing-per-company'); ?></label>
                </div>
            </div>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-alias'); ?> </label>
            <input type="text" class="form-control required" name="billing_alias" value="">
        </div>

        <div class="col-md-12 mb-2 billing_individual">
            <label class="form-label"><?php echo l('a-billing-name'); ?> </label>
            <input type="text" class="form-control required required-personal" name="billing_name" value="">
        </div>

        <div class="col-md-12 mb-2 billing_company d-none">
            <label class="form-label"><?php echo l('a-billing-company'); ?> </label>
            <input type="text" class="form-control required-company" name="billing_company" value="">
        </div>

        <div class="col-md-12 mb-2 billing_company d-none">
            <label class="form-label"><?php echo l('a-billing-tax-code'); ?> </label>
            <input type="text" class="form-control required-company" name="billing_tax_code" maxlength="100" value="">
        </div>

        <div class="col-md-12 mb-2 billing_company d-none">
            <label class="form-label"><?php echo l('a-billing-trade-register'); ?> </label>
            <input type="text" class="form-control required-company" name="billing_trade_register" maxlength="100" value="">
        </div>

        <div class="col-md-12 mb-2 billing_company d-none">
            <label class="form-label"><?php echo l('a-billing-company-representative'); ?> </label>
            <input type="text" class="form-control required-company" name="billing_company_representative" maxlength="100" value="">
        </div>

        <div class="col-md-12 mb-2 billing_company d-none">
            <label class="form-label"><?php echo l('a-billing-representative-function'); ?> </label>
            <input type="text" class="form-control required-company" name="billing_representative_function" maxlength="100" value="">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-address'); ?> </label>
            <input type="text" class="form-control required" name="billing_address" value="">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-district'); ?> </label>
            <select name="billing_district_id" id="billing_district_id" class="form-control select-billing-districts load-select2 required-select2" aria-label="<?php echo l('a-select-district'); ?>">
                <option value=""><?php echo l('a-select-district'); ?></option>
                <?php
                if (isset($districts)) :
                    foreach ($districts as $district) :
                        echo '<option value="' . $district["district_id"] . '">' . $district["name"] . '</option>';
                    endforeach;
                endif;
                ?>
            </select>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-city'); ?> </label>
            <select name="billing_city_id" id="billing_city_id" class="form-control select-billing-cities required-select2" aria-label="<?php echo l('a-select-city'); ?>">
                <option value=""><?php echo l('a-select-city'); ?></option>
            </select>
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-postal-code'); ?> </label>
            <input type="text" class="form-control required" name="billing_postal_code" maxlength="100" value="">
        </div>

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-billing-phone'); ?> </label>
            <input type="text" class="form-control required" name="billing_phone" maxlength="100" value="">
        </div>

        <div class="col-md-12 mb-4">
            <label class="form-label"><?php echo l('a-billing-email'); ?> </label>
            <input type="text" class="form-control required valid-email" name="billing_email" maxlength="100" value="">
        </div>

        <div class="col-md-6 mb-3">
            <div class="frame-wrap">
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="checkbox" class="custom-control-input billing" name="copy_shipping" id="copy_shipping" value="">
                    <label class="custom-control-label" for="copy_shipping"><?php echo l('a-copy-billing-to-shipping'); ?></label>
                </div>
            </div>
        </div>

        <div id="msg_form_addbillingaddress"></div>

    </div>

    <div class="modal-footer">
        <input type="hidden" name="customer_id" value="<?php echo $customer['customer_id']; ?>">
        <input type="hidden" name="reload_internal_page" id="reload_internal_page" value="1">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>