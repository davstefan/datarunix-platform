<aside class="page-sidebar">
    <div class="page-logo" style="">
        <a href="<?php echo site_url('admin/dashboard'); ?>" class="page-logo-link press-scale-down d-flex align-items-center position-relative">
            <img src="<?php echo site_url('assets/admin/img/logo.png'); ?>" alt="<?php echo get_setting("app_title"); ?>" aria-roledescription="logo">
            <span class="page-logo-text mr-1"><?php echo get_setting("app_title"); ?></span>
        </a>
    </div>
    <nav id="js-primary-nav" class="primary-nav" role="navigation">
        <?php $uri = current_url(true); ?>

        <ul id="js-nav-menu" class="nav-menu">

            <!--  Home -->
            <li <?php echo ($uri->getSegment(1) == 'admin' && $uri->getSegment(2) == '') ? 'class="active"' : ''; ?>>
                <a href="<?php echo site_url('admin/dashboard'); ?>" title="<?php echo l('a-home'); ?>" data-filter-tags="home">
                    <i class="fal fa-house-user"></i>
                    <span class="nav-link-text" data-i18n="nav.home"><?php echo l('a-home'); ?></span>
                </a>
            </li>

            <!-- Menu -->
            <?php if (verify_read($roles, 'menu')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'menu') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/menu'); ?>" title="<?php echo l('a-menu'); ?>" data-filter-tags="menu">
                        <i class="fal fa-bars"></i>
                        <span class="nav-link-text" data-i18n="nav.menu"><?php echo l('a-menu'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Banners -->
            <?php if (verify_read($roles, 'banners')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'banners') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/banners'); ?>" title="<?php echo l('a-banners'); ?>" data-filter-tags="banners">
                        <i class="fal fa-scroll"></i>
                        <span class="nav-link-text" data-i18n="nav.banners"><?php echo l('a-banners'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Orders -->
            <?php if (verify_read($roles, 'orders')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'orders') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/orders'); ?>" title="<?php echo l('a-orders'); ?>" data-filter-tags="orders">
                        <i class="fal fa-receipt"></i>
                        <span class="nav-link-text" data-i18n="nav.orders"><?php echo l('a-orders'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  BackupBot billing: proformas, payments, invoices, e-Factura -->
            <?php if (verify_read($roles, 'invoices')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'billing') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/billing'); ?>" title="<?php echo l('a-billing-title'); ?>" data-filter-tags="billing">
                        <i class="fal fa-file-invoice"></i>
                        <span class="nav-link-text"><?php echo l('a-billing-title'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Invoices -->
            <?php if (verify_read($roles, 'invoices')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'invoices') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/invoices/index'); ?>" title="<?php echo l('a-invoices'); ?>" data-filter-tags="invoices">
                        <i class="fal fa-receipt"></i>
                        <span class="nav-link-text" data-i18n="nav.invoices"><?php echo l('a-invoices'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Customers -->
            <?php if (verify_read($roles, 'customers')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'customers') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/customers'); ?>" title="<?php echo l('a-customers'); ?>" data-filter-tags="customers">
                        <i class="fal fa-user-cog"></i>
                        <span class="nav-link-text" data-i18n="nav.customers"><?php echo l('a-customers'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Customers applications-->
            <?php if (verify_read($roles, 'customers')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'customers_applications') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/customers_applications'); ?>" title="<?php echo l('a-customers-applications'); ?>" data-filter-tags="customers applications">
                        <i class="fal fa-user-cog"></i>
                        <span class="nav-link-text" data-i18n="nav.customers_applications"><?php echo l('a-customers-applications'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  BackupBot trials -->
            <?php if (verify_read($roles, 'customers')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'backupbot_trials') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/backupbot_trials'); ?>" title="<?php echo l('a-backupbot-trials'); ?>" data-filter-tags="backupbot trials">
                        <i class="fal fa-hourglass-half"></i>
                        <span class="nav-link-text" data-i18n="nav.backupbot_trials"><?php echo l('a-backupbot-trials'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Electronic business card -->
            <?php if (verify_read($roles, 'customers')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'business_card') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/business_card'); ?>" title="<?php echo l('a-card-menu'); ?>" data-filter-tags="business card qr">
                        <i class="fal fa-id-card"></i>
                        <span class="nav-link-text" data-i18n="nav.business_card"><?php echo l('a-card-menu'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Applications -->
            <?php if (verify_read($roles, 'applications')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'applications') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/applications'); ?>" title="<?php echo l('a-applications'); ?>" data-filter-tags="applications">
                        <i class="fal fa-grip-vertical"></i>
                        <span class="nav-link-text" data-i18n="nav.applications"><?php echo l('a-applications'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Products -->
            <?php if (verify_read($roles, 'products')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'products') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/products'); ?>" title="<?php echo l('a-products'); ?>" data-filter-tags="products">
                        <i class="fal fa-grip-vertical"></i>
                        <span class="nav-link-text" data-i18n="nav.products"><?php echo l('a-products'); ?></span>
                    </a>
                </li>
            <?php endif; ?>



            <!--  Posts -->
            <!-- <?php if (verify_read($roles, 'posts')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'posts') ? 'class="active open"' : ''; ?>>
                    <a href="#" title="<?php echo l('a-posts'); ?>" data-filter-tags="posts">
                        <i class="fal fa-book"></i>
                        <span class="nav-link-text" data-i18n="nav.posts"><?php echo l('a-posts'); ?></span>
                    </a>
                    <ul>
                        <?php if (verify_read($roles, 'posts')) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(3) === 'posts') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/posts'); ?>" title="<?php echo l('a-articles'); ?>" data-filter-tags="posts articles">
                                    <span class="nav-link-text" data-i18n="nav.posts_articles"><?php echo l('a-articles'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                        <?php if (verify_read($roles, 'posts')) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'posts_categories') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/posts/posts_categories'); ?>" title="<?php echo l('a-postcategories'); ?>" data-filter-tags="posts categories">
                                    <span class="nav-link-text" data-i18n="nav.posts_categories"><?php echo l('a-postcategories'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </li>
            <?php endif; ?> -->

            <!--  Pages -->
            <?php if (verify_read($roles, 'pages')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'pages') ? 'class="active open"' : ''; ?>>
                    <a href="#" title="<?php echo l('a-pages'); ?>" data-filter-tags="pages">
                        <i class="fal fa-file-alt"></i>
                        <span class="nav-link-text" data-i18n="nav.pages"><?php echo l('a-pages'); ?></span>
                    </a>
                    <ul>
                        <?php if (verify_read($roles, 'pages')) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(3) === 'pages') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/pages'); ?>" title="<?php echo l('a-pages'); ?>" data-filter-tags="pages">
                                    <span class="nav-link-text" data-i18n="nav.pages"><?php echo l('a-pages'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                        <?php if (verify_read($roles, 'pages')) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'pages_categories') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/pages/pages_categories'); ?>" title="<?php echo l('a-pagecategories'); ?>" data-filter-tags="pages categories">
                                    <span class="nav-link-text" data-i18n="nav.pages_categories"><?php echo l('a-pagecategories'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </li>
            <?php endif; ?>

            <!--  Customers -->
            <?php if (verify_read($roles, 'faqs')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'faqs') ? 'class="active"' : ''; ?>>
                    <a href="<?php echo site_url('admin/faqs'); ?>" title="<?php echo l('a-faqs'); ?>" data-filter-tags="faqs">
                        <i class="fal fa-file-alt"></i>
                        <span class="nav-link-text" data-i18n="nav.faqs"><?php echo l('a-faqs'); ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <!--  Comments -->
            <!-- <?php if (verify_read($roles, 'comments')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'comments') ? 'class="active open"' : ''; ?>>
                    <a href="#" title="<?php echo l('a-posts'); ?>" data-filter-tags="comments">
                        <i class="fal fa-comments"></i>
                        <span class="nav-link-text" data-i18n="nav.posts"><?php echo l('a-comments'); ?></span>
                    </a>
                    <ul>
                        <?php if (verify_read($roles, 'comments')) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'comments' && $uri->getSegment(3) !== 'reviews') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/comments'); ?>" title="<?php echo l('a-comments'); ?>" data-filter-tags="posts comments">
                                    <span class="nav-link-text" data-i18n="nav.posts_comments"><?php echo l('a-comments'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                        <?php if (verify_read($roles, 'comments')) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'reviews') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/comments/reviews'); ?>" title="<?php echo l('a-reviews'); ?>" data-filter-tags="reviews">
                                    <span class="nav-link-text" data-i18n="nav.reviews"><?php echo l('a-reviews'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </li>
            <?php endif; ?> -->

            <!-- Configurations -->
            <?php if (verify_read($roles, 'configurations')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'configurations') ? 'class="active open"' : ''; ?>>
                    <a href="#" title="<?php echo l('a-configurations'); ?>" data-filter-tags="configurations">
                        <i class="fal fa-cogs"></i>
                        <span class="nav-link-text" data-i18n="nav.configurations"><?php echo l('a-configurations'); ?></span>
                    </a>
                    <ul>
                        <?php if ($roles['configurations_tab_1']['permission_r'] == 1) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'emailtemplates') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/configurations/emailtemplates'); ?>" title="<?php echo l('a-emailtemplates'); ?>" data-filter-tags="configurations emailtemplates">
                                    <span class="nav-link-text" data-i18n="nav.configurations_emailtemplates"><?php echo l('a-emailtemplates'); ?></span>
                                </a>
                            </li>
                        <?php } ?>

                    </ul>
                </li>
            <?php endif; ?>

            <!-- Settings -->
            <?php if (verify_read($roles, 'settings')) : ?>
                <li <?php echo ($uri->getTotalSegments() >= 2 && $uri->getSegment(2) === 'settings') ? 'class="active open"' : ''; ?>>
                    <a href="#" title="<?php echo l('a-settings'); ?>" data-filter-tags="settings">
                        <i class="fal fa-cog"></i>
                        <span class="nav-link-text" data-i18n="nav.settings"><?php echo l('a-settings'); ?></span>
                    </a>
                    <ul>
                        <?php if ($roles['settings_tab_1']['permission_r'] == 1) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'dictionaries') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/settings/dictionaries'); ?>" title="<?php echo l('a-dictionary'); ?>" data-filter-tags="settings dictionaries">
                                    <span class="nav-link-text" data-i18n="nav.settings_dictionaries"><?php echo l('a-dictionary'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                        <?php if ($roles['settings_tab_2']['permission_r'] == 1) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'users') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/settings/users'); ?>" title="<?php echo l('a-users'); ?>" data-filter-tags="settings users">
                                    <span class="nav-link-text" data-i18n="nav.settings_users"><?php echo l('a-users'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                        <?php if ($roles['settings_tab_3']['permission_r'] == 1) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'roles') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/settings/roles'); ?>" title="<?php echo l('a-roles'); ?>" data-filter-tags="settings roles">
                                    <span class="nav-link-text" data-i18n="nav.settings_roles"><?php echo l('a-roles'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                        <?php if ($roles['settings']['permission_r'] == 1) { ?>
                            <li <?php echo ($uri->getTotalSegments() >= 3 && $uri->getSegment(3) === 'settings') ? 'class="active"' : ''; ?>>
                                <a href="<?php echo site_url('admin/settings/settings'); ?>" title="<?php echo l('a-settings'); ?>" data-filter-tags="settings settings">
                                    <span class="nav-link-text" data-i18n="nav.settings_settings"><?php echo l('a-settings'); ?></span>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </li>
            <?php endif; ?>
        </ul>

        <div class="filter-message js-filter-message bg-success-600"></div>
    </nav>
    <!-- END PRIMARY NAVIGATION -->
</aside>

<?php echo $topright; ?>