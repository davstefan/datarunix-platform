<div class="page-content-wrapper">
    <!-- BEGIN Page Header -->
    <header class="page-header" role="banner">

        <!-- DOC: nav menu layout change shortcut -->
        <div class="hidden-md-down dropdown-icon-menu position-relative">
            <a href="#" class="header-btn btn js-waves-off" data-action="toggle" data-class="nav-function-hidden" title="<?php echo l('a-hide-navigation'); ?>">
                <i class="ni ni-menu"></i>
            </a>
            <ul>
                <li>
                    <a href="#" class="btn js-waves-off" data-action="toggle" data-class="nav-function-minify" title="<?php echo l('a-minify-navigation'); ?>">
                        <i class="ni ni-minify-nav"></i>
                    </a>
                </li>
                <li>
                    <a href="#" class="btn js-waves-off" data-action="toggle" data-class="nav-function-fixed" title="<?php echo l('a-lock-navigation'); ?>">
                        <i class="ni ni-lock-nav"></i>
                    </a>
                </li>
            </ul>
        </div>
        <!-- DOC: mobile button appears during mobile width -->
        <div class="hidden-lg-up">
            <a href="#" class="header-btn btn press-scale-down" data-action="toggle" data-class="mobile-nav-on" title="<?php echo l('a-menu'); ?>" aria-label="<?php echo l('a-menu'); ?>">
                <i class="ni ni-menu"></i>
            </a>
        </div>
        <a href="<?php echo site_url('admin/dashboard'); ?>" class="hidden-lg-up d-flex align-items-center ml-2 admin-mobile-logo">
            <img src="<?php echo site_url('assets/admin/img/logo.png'); ?>" alt="<?php echo esc(get_setting('app_title')); ?>" height="28">
        </a>

        <div class="ml-auto d-flex">
            <div class="hidden-md-down">
                <a href="#" class="header-icon" data-toggle="modal" data-target=".js-modal-settings">
                    <i class="fal fa-cog"></i>
                </a>
            </div>
            <!-- app user menu -->
            <div>

                <a href="#" data-toggle="dropdown" title="<?php echo takeCookie('username'); ?>" class="header-icon d-flex align-items-center justify-content-center ml-2">
                    <span class="ml-1 mr-3 text-truncate"><strong><?php echo takeCookie('displayname'); ?></strong></span>
                    <span><img src="<?php echo takeCookie('user_image'); ?>" class="profile-image rounded-circle" alt="<?php echo takeCookie('displayname'); ?>"></span>

                    <!--you can also add username next to the avatar with the codes below:
                  									<span class="ml-1 mr-1 text-truncate text-truncate-header hidden-xs-down">Me</span>
                  									<i class="ni ni-chevron-down hidden-xs-down"></i> -->
                </a>
                <div class="dropdown-menu dropdown-menu-animated dropdown-lg">
                    <div class="dropdown-header bg-trans-gradient d-flex flex-row py-4 rounded-top">
                        <div class="d-flex flex-row align-items-center mt-1 mb-1 color-white">
                            <span class="mr-2">
                                <img src="<?php echo takeCookie('user_image'); ?>" class="rounded-circle profile-image" alt="<?php echo takeCookie('displayname'); ?>">
                            </span>
                            <div class="info-card-text">
                                <div class="fs-lg text-truncate text-truncate-lg"><?php echo takeCookie('displayname'); ?></div>
                                <span class="text-truncate text-truncate-md opacity-80"><?php echo takeCookie('username'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown-divider m-0"></div>

                    <div class="dropdown-divider m-0"></div>
                    <a href="#" class="dropdown-item fw-500 inputs-modal-clean btn-modal-remote" data-remote="<?php echo site_url('admin/settings/edituser/' . takeCookie('user_id')); ?>" data-target="#modal-remote" data-toggle="modal" data-modal_title="<?php echo l('a-user-profile'); ?>" data-reload_internal_page="1">
                        <span><?php echo l('a-user-profile'); ?></span>
                    </a>
                    <a href="#" class="dropdown-item fw-500" data-action="app-fullscreen">
                        <span data-i18n="drpdwn.fullscreen"><?php echo l('a-fullscreen'); ?></span>
                        <i class="float-right text-muted fw-n">F11</i>
                    </a>
                    <a href="#" class="dropdown-item fw-500" data-action="app-print">
                        <span data-i18n="drpdwn.print"><?php echo l('a-print'); ?></span>
                        <i class="float-right text-muted fw-n">Ctrl + P</i>
                    </a>
                    <div class="dropdown-divider m-0"></div>
                    <a class="dropdown-item fw-500 pt-3 pb-3" href="<?php echo site_url('admin/logout'); ?>">
                        <span><?php echo l('a-logout'); ?></span>
                    </a>
                </div>
            </div>
        </div>
    </header>