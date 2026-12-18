<?php

/**
 * The provider's signature strip (Documents tab): preview, on/off, upload / replace / delete.
 *
 * @var bool $has
 * @var bool $on
 * @var int $version  file time, so the preview is not cached after a change
 * @var bool $can_write
 */
?>
<div class="doc-signature">
    <div class="doc-signature-preview" style="flex: 0 0 120px; height: 56px; overflow: hidden;">
        <?php if ($has) : ?>
            <img src="<?php echo site_url('admin/contracts/signature_image') . '?v=' . (int)$version; ?>" alt=""
                style="max-width: 112px; max-height: 50px; width: auto; height: auto;">
        <?php else : ?>
            <i class="fal fa-signature"></i>
        <?php endif; ?>
    </div>
    <div class="doc-signature-text">
        <div class="font-weight-bold"><?php echo l('a-sig-title'); ?></div>
        <div class="text-muted small"><?php echo !$has ? l('a-sig-none') : ($on ? l('a-sig-hint') : l('a-sig-hint-off')); ?></div>
    </div>
    <?php if ($can_write) : ?>
        <div class="doc-signature-actions text-nowrap">
            <?php if ($has) : ?>
                <div class="custom-control custom-switch d-inline-block mr-3 align-middle">
                    <input type="checkbox" class="custom-control-input doc-signature-toggle" id="doc_signature_on" <?php echo $on ? 'checked' : ''; ?>
                        data-url="<?php echo site_url('admin/contracts/signature_toggle'); ?>">
                    <label class="custom-control-label" for="doc_signature_on"><?php echo l('a-sig-on'); ?></label>
                </div>
            <?php endif; ?>
            <a class="btn btn-<?php echo $has ? 'outline-primary' : 'primary'; ?> btn-xs btn-modal-remote" href="#"
                data-remote="<?php echo site_url('admin/contracts/signature_form'); ?>" data-target="#modal-remote" data-toggle="modal">
                <i class="fal fa-upload"></i> <?php echo $has ? l('a-sig-replace') : l('a-sig-upload'); ?>
            </a>
            <?php if ($has) : ?>
                <button type="button" class="btn btn-outline-danger btn-xs doc-signature-delete ml-1"
                    data-url="<?php echo site_url('admin/contracts/signature_delete'); ?>" title="<?php echo l('a-simple-delete'); ?>">
                    <i class="fal fa-trash-alt"></i>
                </button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>