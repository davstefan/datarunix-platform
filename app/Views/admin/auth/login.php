<div class="blankpage-form-field">
    <div class="page-logo m-0 w-100 align-items-center justify-content-center rounded border-bottom-left-radius-0 border-bottom-right-radius-0 px-4">
        <a href="javascript:void(0)" class="page-logo-link press-scale-down d-flex align-items-center">
            <img src="<?php echo site_url('assets/admin/img/logo.png'); ?>" alt="Admin WebApp" aria-roledescription="logo">
            <span class="page-logo-text mr-1">Admin WebApp</span>
        </a>
    </div>
    <div class="card p-4 border-top-left-radius-0 border-top-right-radius-0">
        <?php echo form_open(site_url('admin/auth/authenticate'), 'id="login_form" data-async-login method="post"'); ?>
        <div class="form-group">
            <label class="form-label" for="username"><?php echo l('a-email'); ?></label>
            <input type="text" id="username" class="form-control required valid-email-parent" name="user[email]" placeholder="<?php echo l('a-email'); ?>" autocomplete="username">
            <span class="help-block">
                <?php echo l('a-your-email'); ?>
            </span>
        </div>
        <div class="form-group">
            <label class="form-label" for="password"><?php echo l('a-password'); ?></label>
            <input type="password" id="password" class="form-control required" name="user[password]" placeholder="<?php echo l('a-password'); ?>" autocomplete="current-password">
            <span class="help-block">
                <?php echo l('a-your-password'); ?>
            </span>
        </div>
        <div class="form-group text-left">
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="rememberme" checked>
                <label class="custom-control-label" for="rememberme"> <?php echo l('a-login-remember'); ?></label>
            </div>
        </div>
        <div id="msg_login_form"></div>
        <button type="submit" class="btn btn-default float-right"><?php echo l('a-login'); ?></button>
        <?php echo form_close(); ?>

        <?php /* Step 2: the code from the authenticator app (and, the first time, its setup) */ ?>
        <?php echo form_open(site_url('admin/auth/verify_totp'), 'id="totp_form" data-async-login method="post" style="display:none"'); ?>
        <div id="totp_setup" class="text-center mb-3" style="display:none">
            <p class="mb-2"><?php echo l('a-2fa-setup-help'); ?></p>
            <div id="totp_qr" class="d-inline-block bg-white p-2 rounded border"></div>
            <p class="mt-2 mb-1 small text-muted"><?php echo l('a-2fa-setup-key'); ?></p>
            <code id="totp_secret" class="d-inline-block p-2 bg-faded rounded" style="font-size:1rem;letter-spacing:.05em;word-break:keep-all;overflow-wrap:normal"></code>
            <p class="mt-2 mb-0 d-md-none"><a id="totp_link" href="#" class="btn btn-sm btn-primary"><?php echo l('a-2fa-open-app'); ?></a></p>
        </div>
        <div class="form-group">
            <label class="form-label" for="totp_code"><?php echo l('a-2fa-code'); ?></label>
            <input type="text" id="totp_code" class="form-control form-control-lg text-center required" name="totp_code"
                inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="123456">
            <span class="help-block" id="totp_help"><?php echo l('a-2fa-enter-code'); ?></span>
        </div>
        <input type="hidden" name="redirect" value="<?php echo esc((string)service('request')->getGet('redirect')); ?>">
        <div id="msg_totp_form"></div>
        <a href="<?php echo site_url('admin'); ?>" class="btn btn-link px-0"><?php echo l('a-2fa-back'); ?></a>
        <button type="submit" class="btn btn-default float-right"><?php echo l('a-2fa-verify'); ?></button>
        <?php echo form_close(); ?>
    </div>
</div>