<?php

/**
 * Contract package of one application (loaded in the customer's Documents tab):
 * contract + annexes 1-4, each with its latest version, its state and what can be done next.
 *
 * @var int $customer_id
 * @var int $application_id
 * @var array $templates  Contracts::TEMPLATES
 * @var array $docs       latest document per template
 * @var array|null $main  main contract
 * @var int $licenses_count
 * @var bool $can_add
 * @var bool $can_write
 */
$hasContract = !empty($main);
?>
<div class="doc-package">
    <div class="doc-package-head">
        <div>
            <div class="doc-package-licenses">
                <?php echo l('a-doc-licenses-in-force'); ?> <strong><?php echo (int)$licenses_count; ?></strong>
                <?php if (!empty($discounts)) : ?>
                    <span class="doc-discount-badge"><i class="fal fa-percent"></i>
                        <?php echo l('a-doc-col-discount'); ?>:
                        <?php echo count($discounts) === 1 ? rtrim(rtrim(number_format($discounts[0], 2, ',', ''), '0'), ',') . '%' : l('a-doc-discount-mixed'); ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="text-muted small"><?php echo l('a-doc-package-hint'); ?></div>
        </div>
        <div class="text-nowrap">
            <?php if ($can_write && $docs) : ?>
                <a class="btn btn-primary btn-sm btn-modal-remote" href="#"
                    data-remote="<?php echo site_url('admin/contracts/signrequest_form/' . $customer_id . '/' . $application_id); ?>" data-target="#modal-remote" data-toggle="modal">
                    <i class="fal fa-file-signature"></i> <?php echo l('a-sign-request'); ?>
                </a>
                <a class="btn btn-outline-primary btn-sm btn-modal-remote ml-1" href="#"
                    data-remote="<?php echo site_url('admin/contracts/sendemail/' . $customer_id . '/' . $application_id); ?>" data-target="#modal-remote" data-toggle="modal">
                    <i class="fal fa-paper-plane"></i> <?php echo l('a-doc-send-email'); ?>
                </a>
            <?php endif; ?>
            <?php if ($can_write && $licenses_count) : ?>
                <a class="btn btn-outline-primary btn-sm btn-modal-remote ml-1" href="#"
                    data-remote="<?php echo site_url('admin/contracts/discount_form/' . $customer_id . '/' . $application_id); ?>" data-target="#modal-remote" data-toggle="modal">
                    <i class="fal fa-percent"></i> <?php echo l('a-doc-col-discount'); ?>
                </a>
            <?php endif; ?>
            <?php if ($can_add) : ?>
                <button type="button" class="btn btn-success btn-sm doc-generate-package ml-1" <?php echo $licenses_count ? '' : 'disabled'; ?>
                    data-url="<?php echo site_url('admin/contracts/generate_package/' . $customer_id . '/' . $application_id); ?>">
                    <i class="fal fa-layer-group"></i> <?php echo l('a-doc-generate-package'); ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($open_request)) : ?>
        <div class="doc-sign-pending">
            <i class="fal fa-hourglass-half"></i>
            <div class="flex-grow-1">
                <?php echo str_replace(
                    ['{email}', '{date}', '{expires}'],
                    ['<strong>' . esc($open_request['email']) . '</strong>', esc(date('d.m.Y H:i', strtotime($open_request['created_at']))), esc(date('d.m.Y', strtotime($open_request['expires_at'])))],
                    l('a-sign-request-pending')
                ); ?>
            </div>
            <?php if ($can_write) : ?>
                <button type="button" class="btn btn-outline-danger btn-xs doc-sign-cancel" data-url="<?php echo site_url('admin/contracts/signrequest_cancel'); ?>"
                    data-item_id="<?php echo (int)$open_request['sign_request_id']; ?>"><?php echo l('a-sign-request-cancel'); ?></button>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="doc-package-list">
        <?php foreach ($templates as $name => $tpl) :
            $doc = $docs[$name] ?? null;
            $isContract = $tpl['type'] === 'contract';
            $viewUrl = $doc ? site_url('admin/contracts/download/' . $doc['contract_id']) : '';
            $legacy = $doc && empty($doc['template']); // the contract made in Word, before the PDF templates
            if (!$doc) {
                $state = '<span class="doc-state doc-state-none">' . l('a-doc-not-generated') . '</span>';
                $icon = 'fa-circle';
            } elseif ($legacy) {
                $state = '<span class="doc-state doc-state-none">' . l('a-doc-state-legacy') . '</span>';
                $icon = 'fa-file-word';
            } elseif (!empty($doc['signed_file'])) {
                $state = '<span class="doc-state doc-state-signed">' . l(($doc['signed_method'] ?? '') === 'online' ? 'a-doc-state-signed-online' : 'a-doc-state-signed') . '</span>';
                $icon = 'fa-check-circle';
            } else {
                $state = '<span class="doc-state doc-state-generated">' . l('a-doc-state-generated') . '</span>';
                $icon = 'fa-pen-nib';
            }
            // every document can get a new version (the contract keeps its number); an annex needs the contract
            $canGenerate = $can_add && $licenses_count && ($isContract || $hasContract);
        ?>
            <div class="doc-package-item">
                <i class="fal <?php echo $icon; ?> doc-package-icon <?php echo $doc ? (!empty($doc['signed_file']) ? 'text-success' : 'text-warning') : 'text-muted'; ?>"></i>
                <div class="doc-package-name">
                    <div class="font-weight-bold"><?php echo l($tpl['label']); ?></div>
                    <div class="text-muted small">
                        <?php if ($doc) : ?>
                            <?php echo custom_date_format($doc['contract_date']); ?>
                            <?php if ($isContract) : ?> · <?php echo esc($doc['contract_number']); ?><?php endif; ?>
                                <?php if (!empty($doc['sent_at'])) : ?>
                                    · <span title="<?php echo esc($doc['sent_to']); ?>"><i class="fal fa-paper-plane"></i> <?php echo l('a-doc-sent'); ?> <?php echo custom_date_format(substr($doc['sent_at'], 0, 10)); ?></span>
                                <?php endif; ?>
                            <?php else : ?>
                                &nbsp;
                            <?php endif; ?>
                    </div>
                </div>
                <div class="doc-package-state"><?php echo $state; ?></div>
                <div class="doc-package-actions text-nowrap">
                    <?php if ($doc) : ?>
                        <a class="btn btn-outline-secondary btn-xs" href="<?php echo $viewUrl; ?>" target="_blank" title="<?php echo l('a-simple-view'); ?>">
                            <i class="fal fa-eye"></i> <?php echo $legacy ? 'Word' : 'PDF'; ?>
                        </a>
                        <?php if (!empty($doc['signed_file'])) : ?>
                            <a class="btn btn-outline-success btn-xs" href="<?php echo $viewUrl; ?>?signed=1" target="_blank" title="<?php echo l('a-download-signed'); ?>">
                                <i class="fal fa-file-signature"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($can_write && !$legacy) : ?>
                            <a class="btn btn-<?php echo empty($doc['signed_file']) ? 'primary' : 'outline-primary'; ?> btn-xs btn-modal-remote" href="#"
                                data-remote="<?php echo site_url('admin/contracts/uploadsigned/' . $doc['contract_id']); ?>" data-target="#modal-remote" data-toggle="modal">
                                <i class="fal fa-upload"></i> <?php echo l('a-upload-signed'); ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($canGenerate) : ?>
                        <button type="button" class="btn btn-<?php echo $doc ? 'outline-success' : 'success'; ?> btn-xs doc-generate"
                            data-url="<?php echo site_url('admin/contracts/generate/' . $name . '/' . $customer_id . '/' . $application_id); ?>">
                            <i class="fal fa-file-pdf"></i> <?php echo $doc ? l('a-doc-regenerate') : l('a-doc-generate'); ?>
                        </button>
                    <?php elseif (!$isContract && !$hasContract && $can_add) : ?>
                        <span class="text-muted small"><?php echo l('a-doc-need-contract'); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>