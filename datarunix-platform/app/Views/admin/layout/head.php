<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <?php
            $router = service('router');
            $controller_name = strtolower(get_actual_controller_name($router));
            $title = get_setting('app_title');
            $title = ucwords(l($controller_name) . " | " . l($title));
        ?>
        <title><?php echo $title;?></title>
        <meta name="description" content="Privacy">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, user-scalable=no, minimal-ui">
        <!-- Call App Mode on ios devices -->
        <meta name="apple-mobile-web-app-capable" content="yes" />
        <!-- Remove Tap Highlight on Windows Phone IE -->
        <meta name="msapplication-tap-highlight" content="no">

        <!-- base css -->
        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/vendors.bundle.css'); ?>">
        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/app.bundle.css'); ?>">
        <link  rel="stylesheet" media="screen, print" href="#">
        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/skins/skin-master.css'); ?>">
        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/datagrid/datatables/datatables.bundle.css'); ?>">

        <!-- Place favicon.ico in the root directory -->
        <link rel="apple-touch-icon" sizes="180x180" href="<?php echo site_url('assets/admin/img/favicon/apple-touch-icon.png'); ?>">
        <link rel="icon" type="image/png" sizes="32x32" href="<?php echo site_url('assets/admin/img/favicon/favicon-32x32.png'); ?>">
        <link rel="mask-icon" href="<?php echo site_url('assets/admin/img/favicon/safari-pinned-tab.svg'); ?>" color="#5bbad5">

        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/formplugins/select2/select2.bundle.css'); ?>">
        <?php
        
            if(isset($custom_css) && is_array($custom_css) && count($custom_css) > 0) load_css($custom_css);
            
            $css_files = [
                'assets/admin/css/style.css'
            ];
            load_css($css_files);
        ?>
        <!-- base js -->
        <script src="<?php echo site_url('assets/admin/js/vendors.bundle.js'); ?>"></script>
        <script src="<?php echo site_url('assets/admin/js/datagrid/datatables/datatables.bundle.js'); ?>"></script>
        
        <script>
          var BASE_URL = "<?php echo base_url();?>"
          var BASE_URL_ADMIN = "<?php echo base_url('admin');?>"
          var NUM_LANG = "<?php echo count(get_languages()); ?>"

        </script>
        
    </head>
    <body class="mod-bg-1 mod-nav-link">
    <?php if(!empty($langs)) { echo $langs; };?>
      <!-- DOC: script to save and load page settings -->
        <script>
            /**
             *	This script should be placed right after the body tag for fast execution 
             *	Note: the script is written in pure javascript and does not depend on thirdparty library
             **/
            'use strict';

            var classHolder = document.getElementsByTagName("BODY")[0],
                /** 
                 * Load from localstorage
                 **/
                themeSettings = (localStorage.getItem('themeSettings')) ? JSON.parse(localStorage.getItem('themeSettings')) :
                {},
                themeURL = themeSettings.themeURL || '',
                themeOptions = themeSettings.themeOptions || '';
            /** 
             * Load theme options
             **/
            if (themeSettings.themeOptions)
            {
                classHolder.className = themeSettings.themeOptions;
                console.log("%c✔ Theme settings loaded", "color: #148f32");
            }
            else
            {
                console.log("%c✔ Heads up! Theme settings is empty or does not exist, loading default settings...", "color: #ed1c24");
            }
            if (themeSettings.themeURL && !document.getElementById('mytheme'))
            {
                var cssfile = document.createElement('link');
                cssfile.id = 'mytheme';
                cssfile.rel = 'stylesheet';
                cssfile.href = themeURL;
                document.getElementsByTagName('head')[0].appendChild(cssfile);

            }
            else if (themeSettings.themeURL && document.getElementById('mytheme'))
            {
                document.getElementById('mytheme').href = themeSettings.themeURL;
            }
            /** 
             * Save to localstorage 
             **/
            var saveSettings = function()
            {
                themeSettings.themeOptions = String(classHolder.className).split(/[^\w-]+/).filter(function(item)
                {
                    return /^(nav|header|footer|mod|display)-/i.test(item);
                }).join(' ');
                if (document.getElementById('mytheme'))
                {
                    themeSettings.themeURL = document.getElementById('mytheme').getAttribute("href");
                };
                localStorage.setItem('themeSettings', JSON.stringify(themeSettings));
            }
            /** 
             * Reset settings
             **/
            var resetSettings = function()
            {
                localStorage.setItem("themeSettings", "");
            }

        </script>
      
        <!-- BEGIN Page Wrapper -->
        <div class="page-wrapper">
            <div class="page-inner">