<?php

namespace App\Libraries;

class Language_lib
{
    public function get_langs()
    {
        return [
            'a-cancel',
            'a-license-type-trial',
            'a-doc-generating',
            'a-card-delete-confirm',
            'a-sig-delete-confirm',
            'a-sign-request-cancel-confirm',
            'a-sign-request-cancel',
            'a-simple-delete',
            'a-error',
            'a-delete',
            'a-required-fields',
            'a-please-wait',
            'a-information-updated',
            'a-message-delete',
            'a-confirm-delete',
            'a-message-delete-category',
            'a-message-update-to-db',
            'a-confirm-update-to-db',
            'a-update-to-db',
            'a-success-title',
            'a-error-title',
            'a-confirm-activate',
            'a-select-one-review',
            'a-activate-comments',
            'a-activate-comments',
            'a-confirm-delete-comments',
            'a-delete-comments',
            'a-message-careful',
            'a-activate-reviews',
            'a-delete-reviews',
            'a-message-success',
            'a-language-en',
            'a-language-ro',
            'a-menu-type-top',
            'a-menu-type-sidebar',
            'a-invalid-email-address',
            'a-select-attribute',
            'a-select-variant',
            'a-attribute-position',
            'a-yes',
            'a-no',
            'a-valid',
            'a-warning',
            'a-expired',
            'a-choose-application-first',
            'a-no-results',
            'a-copied',
            'a-generate-annex-instead',
            'a-annex',
            'a-generate-annex',
            'a-billing-confirm-cancel',
            'a-billing-confirm-retry',
            'a-billing-confirm-efactura',
            'a-billing-request-failed',
            'a-billing-btn-dismiss',
            'a-billing-btn-cancel-proforma',
            'a-billing-btn-retry',
            'a-billing-spv-retry',
            'a-billing-quote-net',
            'a-billing-quote-vat',
            'a-billing-quote-total',
            'a-billing-quote-failed',
            'a-billing-currency-ron'
        ];
    }


    public function get_langs_frontend()
    {
        return [
            'f-required-fields',
            'f-error-invalid-email',
            'f-informations-updated',
            'f-error-review-empty-star',
            'f-1-stars',
            'f-2-stars',
            'f-3-stars',
            'f-4-stars',
            'f-5-stars',
            'f-ajax-load-error',
            'f-no-reviews-after-filters',
            'f-please-wait',
            'f-register-error-accept-terms',
            'f-save-order-successfully',
            'f-select-district',
            'f-select-city',
            'f-empty-cart',
            'f-bborder-request-failed'
        ];
    }
}
