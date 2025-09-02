<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add settings page under Settings menu
 */
function tt_fb_admin_menu() {
    add_options_page(
        'تنظیمات باکس شناور',
        'باکس شناور',
        'manage_options',
        'tt-floating-box-settings',
        'tt_fb_render_settings_page'
    );
}
add_action('admin_menu', 'tt_fb_admin_menu');

/**
 * Register settings
 */
function tt_fb_register_settings() {
    // Helper sanitizer to accept Persian/Arabic digits
    if (!function_exists('tt_fb_sanitize_int')) {
        function tt_fb_sanitize_int($v) {
            if (is_string($v)) {
                $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
                $latin   = ['0','1','2','3','4','5','6','7','8','9'];
                $v = str_replace($persian, $latin, $v);
                $v = str_replace($arabic, $latin, $v);
            }
            return intval($v);
        }
    }
    register_setting('tt_fb_settings_group', 'tt_fb_title', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => 'داغ داغ',
    ]);

    register_setting('tt_fb_settings_group', 'tt_fb_text', [
        'type' => 'string',
        'sanitize_callback' => function($value) {
            // Allow basic HTML
            return wp_kses_post($value);
        },
        'default' => 'آخرین خبرهای فوری را اینجا بخوانید.',
    ]);

    register_setting('tt_fb_settings_group', 'tt_fb_url', [
        'type' => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default' => '',
    ]);

    // TTL setting
    register_setting('tt_fb_settings_group', 'tt_fb_ttl', [
        'type' => 'string',
        'sanitize_callback' => function($v){
            $allowed = ['forever','12h','24h','3d','7d'];
            return in_array($v, $allowed, true) ? $v : 'forever';
        },
        'default' => 'forever',
    ]);

    // Position and offsets
    register_setting('tt_fb_settings_group', 'tt_fb_position', [
        'type' => 'string',
        'sanitize_callback' => function($v){
            $allowed = ['right','left','top','bottom'];
            return in_array($v, $allowed, true) ? $v : 'right';
        },
        'default' => 'right',
    ]);
    register_setting('tt_fb_settings_group', 'tt_fb_use_custom_offsets', [
        'type' => 'boolean',
        'sanitize_callback' => function($v){ return (bool)$v; },
        'default' => false,
    ]);
    register_setting('tt_fb_settings_group', 'tt_fb_offset_top', [
        'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => 0,
    ]);
    register_setting('tt_fb_settings_group', 'tt_fb_offset_right', [
        'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => 50,
    ]);
    register_setting('tt_fb_settings_group', 'tt_fb_offset_bottom', [
        'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => 0,
    ]);
    register_setting('tt_fb_settings_group', 'tt_fb_offset_left', [
        'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => 50,
    ]);

    // Device-specific offsets (desktop/tablet/mobile)
    foreach (['desktop','tablet','mobile'] as $device) {
        register_setting('tt_fb_settings_group', 'tt_fb_offset_top_' . $device, [
            'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => 0,
        ]);
        register_setting('tt_fb_settings_group', 'tt_fb_offset_right_' . $device, [
            'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => ($device==='mobile'?16:($device==='tablet'?24:50)),
        ]);
        register_setting('tt_fb_settings_group', 'tt_fb_offset_bottom_' . $device, [
            'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => 0,
        ]);
        register_setting('tt_fb_settings_group', 'tt_fb_offset_left_' . $device, [
            'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => ($device==='mobile'?16:($device==='tablet'?24:50)),
        ]);
    }

    // Stack gap
    register_setting('tt_fb_settings_group', 'tt_fb_stack_gap', [
        'type' => 'integer', 'sanitize_callback' => 'tt_fb_sanitize_int', 'default' => 140,
    ]);

    // Toggle for showing post-based box
    register_setting('tt_fb_settings_group', 'tt_fb_show_post_box', [
        'type' => 'boolean',
        'sanitize_callback' => function($v){ return (bool)$v; },
        'default' => 1,
    ]);

    // Colors
    register_setting('tt_fb_settings_group', 'tt_fb_header_bg', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '#ffffff',
    ]);
    register_setting('tt_fb_settings_group', 'tt_fb_body_bg', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => 'rgba(0,0,0,0.65)',
    ]);
    // Show only on posts
    register_setting('tt_fb_settings_group', 'tt_fb_only_posts', [
        'type' => 'boolean',
        'sanitize_callback' => function($v){ return (bool)$v; },
        'default' => 1,
    ]);
}
add_action('admin_init', 'tt_fb_register_settings');

/**
 * Render settings page
 */
function tt_fb_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $title = get_option('tt_fb_title', 'داغ داغ');
    $text  = get_option('tt_fb_text', 'آخرین خبرهای فوری را اینجا بخوانید.');
    $url   = get_option('tt_fb_url', '');
    $ttl   = get_option('tt_fb_ttl', 'forever');
    $position = get_option('tt_fb_position', 'right');
    $use_custom_offsets = (bool) get_option('tt_fb_use_custom_offsets', false);
    $offset_top = (int) get_option('tt_fb_offset_top', 0);
    $offset_right = (int) get_option('tt_fb_offset_right', 50);
    $offset_bottom = (int) get_option('tt_fb_offset_bottom', 0);
    $offset_left = (int) get_option('tt_fb_offset_left', 50);
    $offsets = [
        'desktop' => [
            'top' => (int) get_option('tt_fb_offset_top_desktop', 0),
            'right' => (int) get_option('tt_fb_offset_right_desktop', 50),
            'bottom' => (int) get_option('tt_fb_offset_bottom_desktop', 0),
            'left' => (int) get_option('tt_fb_offset_left_desktop', 50),
        ],
        'tablet' => [
            'top' => (int) get_option('tt_fb_offset_top_tablet', 0),
            'right' => (int) get_option('tt_fb_offset_right_tablet', 24),
            'bottom' => (int) get_option('tt_fb_offset_bottom_tablet', 0),
            'left' => (int) get_option('tt_fb_offset_left_tablet', 24),
        ],
        'mobile' => [
            'top' => (int) get_option('tt_fb_offset_top_mobile', 0),
            'right' => (int) get_option('tt_fb_offset_right_mobile', 16),
            'bottom' => (int) get_option('tt_fb_offset_bottom_mobile', 0),
            'left' => (int) get_option('tt_fb_offset_left_mobile', 16),
        ],
    ];
    $stack_gap = (int) get_option('tt_fb_stack_gap', 140);
    $show_post_box = (bool) get_option('tt_fb_show_post_box', 1);
    $header_bg = get_option('tt_fb_header_bg', '#ffffff');
    $body_bg = get_option('tt_fb_body_bg', 'rgba(0,0,0,0.65)');
    $only_posts = (bool) get_option('tt_fb_only_posts', 1);
    ?>
    <div class="wrap">
        <h1>تنظیمات باکس شناور</h1>
        <h2 class="nav-tab-wrapper" id="ttfb-main-tabs">
            <a href="#ttfb-tab-general" class="nav-tab nav-tab-active">عمومی</a>
            <a href="#ttfb-tab-display" class="nav-tab">نمایش</a>
            <a href="#ttfb-tab-spacing" class="nav-tab">فاصله ها</a>
            <a href="#ttfb-tab-colors" class="nav-tab">رنگ ها</a>
        </h2>
        <form method="post" action="options.php">
            <?php settings_fields('tt_fb_settings_group'); ?>

            <div id="ttfb-tab-general" class="ttfb-tab-panel" style="display:block">
                <table class="form-table" role="presentation"><tbody>
                    <tr>
                        <th scope="row"><label for="tt_fb_title">عنوان باکس</label></th>
                        <td>
                            <input type="text" id="tt_fb_title" name="tt_fb_title" value="<?php echo esc_attr($title); ?>" class="regular-text" />
                            <p class="description">مثال: داغ داغ، اخبار فوری، خبر داغ</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tt_fb_text">متن باکس</label></th>
                        <td>
                            <textarea id="tt_fb_text" name="tt_fb_text" rows="4" class="large-text"><?php echo esc_textarea($text); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tt_fb_url">آدرس لینک</label></th>
                        <td>
                            <input type="url" id="tt_fb_url" name="tt_fb_url" value="<?php echo esc_attr($url); ?>" class="regular-text ltr" />
                            <p class="description">در صورت تکمیل، بخش متن باکس قابل کلیک است.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tt_fb_ttl">مدت نمایش خبر انتخاب‌شده</label></th>
                        <td>
                            <select id="tt_fb_ttl" name="tt_fb_ttl">
                                <option value="forever" <?php selected($ttl, 'forever'); ?>>ابدی</option>
                                <option value="12h" <?php selected($ttl, '12h'); ?>>12 ساعت</option>
                                <option value="24h" <?php selected($ttl, '24h'); ?>>24 ساعت</option>
                                <option value="3d" <?php selected($ttl, '3d'); ?>>3 روز</option>
                                <option value="7d" <?php selected($ttl, '7d'); ?>>7 روز</option>
                            </select>
                        </td>
                    </tr>
                </tbody></table>
            </div>

            <div id="ttfb-tab-display" class="ttfb-tab-panel" style="display:none">
                <table class="form-table" role="presentation"><tbody>
                    <tr>
                        <th scope="row">نمایش فقط در نوشته‌ها</th>
                        <td>
                            <label>
                                <input type="checkbox" name="tt_fb_only_posts" value="1" <?php checked($only_posts); ?> />
                                فقط در صفحهٔ نوشته‌ها نمایش داده شود (نه صفحهٔ اصلی/برگه‌ها)
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">نمایش باکس نوشته‌ها</th>
                        <td>
                            <label><input type="checkbox" name="tt_fb_show_post_box" value="1" <?php checked($show_post_box); ?> /> فعال باشد</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tt_fb_position">جهت/موقعیت باکس</label></th>
                        <td>
                            <select id="tt_fb_position" name="tt_fb_position">
                                <option value="right" <?php selected($position, 'right'); ?>>سمت راست</option>
                                <option value="left" <?php selected($position, 'left'); ?>>سمت چپ</option>
                                <option value="top" <?php selected($position, 'top'); ?>>بالا</option>
                                <option value="bottom" <?php selected($position, 'bottom'); ?>>پایین</option>
                            </select>
                        </td>
                    </tr>
                </tbody></table>
            </div>

            <div id="ttfb-tab-spacing" class="ttfb-tab-panel" style="display:none">
                <table class="form-table" role="presentation"><tbody>
                    <tr>
                        <th scope="row">شخصی‌سازی فاصله‌ها (پیکسل)</th>
                        <td>
                            <label>
                                <input type="checkbox" name="tt_fb_use_custom_offsets" value="1" <?php checked($use_custom_offsets); ?> /> فعال‌سازی شخصی‌سازی
                            </label>
                            <div style="margin-top:8px">
                                <label style="margin-left:12px">بالا: <input type="number" name="tt_fb_offset_top" value="<?php echo esc_attr($offset_top); ?>" class="small-text" /></label>
                                <label style="margin-left:12px">راست: <input type="number" name="tt_fb_offset_right" value="<?php echo esc_attr($offset_right); ?>" class="small-text" /></label>
                                <label style="margin-left:12px">پایین: <input type="number" name="tt_fb_offset_bottom" value="<?php echo esc_attr($offset_bottom); ?>" class="small-text" /></label>
                                <label style="margin-left:12px">چپ: <input type="number" name="tt_fb_offset_left" value="<?php echo esc_attr($offset_left); ?>" class="small-text" /></label>
                            </div>
                            <div style="margin-top:16px">
                                <strong>مقادیر دستگاهی</strong>
                                <h3 class="nav-tab-wrapper" id="ttfb-spacing-tabs" style="margin-top:8px">
                                    <a href="#ttfb-spacing-desktop" class="nav-tab nav-tab-active">دسکتاپ</a>
                                    <a href="#ttfb-spacing-tablet" class="nav-tab">تبلت</a>
                                    <a href="#ttfb-spacing-mobile" class="nav-tab">موبایل</a>
                                </h3>
                                <div id="ttfb-spacing-desktop" class="ttfb-subtab" style="display:block;margin-top:8px">
                                    بالا: <input type="number" name="tt_fb_offset_top_desktop" value="<?php echo esc_attr($offsets['desktop']['top']); ?>" class="small-text" />
                                    راست: <input type="number" name="tt_fb_offset_right_desktop" value="<?php echo esc_attr($offsets['desktop']['right']); ?>" class="small-text" />
                                    پایین: <input type="number" name="tt_fb_offset_bottom_desktop" value="<?php echo esc_attr($offsets['desktop']['bottom']); ?>" class="small-text" />
                                    چپ: <input type="number" name="tt_fb_offset_left_desktop" value="<?php echo esc_attr($offsets['desktop']['left']); ?>" class="small-text" />
                                </div>
                                <div id="ttfb-spacing-tablet" class="ttfb-subtab" style="display:none;margin-top:8px">
                                    بالا: <input type="number" name="tt_fb_offset_top_tablet" value="<?php echo esc_attr($offsets['tablet']['top']); ?>" class="small-text" />
                                    راست: <input type="number" name="tt_fb_offset_right_tablet" value="<?php echo esc_attr($offsets['tablet']['right']); ?>" class="small-text" />
                                    پایین: <input type="number" name="tt_fb_offset_bottom_tablet" value="<?php echo esc_attr($offsets['tablet']['bottom']); ?>" class="small-text" />
                                    چپ: <input type="number" name="tt_fb_offset_left_tablet" value="<?php echo esc_attr($offsets['tablet']['left']); ?>" class="small-text" />
                                </div>
                                <div id="ttfb-spacing-mobile" class="ttfb-subtab" style="display:none;margin-top:8px">
                                    بالا: <input type="number" name="tt_fb_offset_top_mobile" value="<?php echo esc_attr($offsets['mobile']['top']); ?>" class="small-text" />
                                    راست: <input type="number" name="tt_fb_offset_right_mobile" value="<?php echo esc_attr($offsets['mobile']['right']); ?>" class="small-text" />
                                    پایین: <input type="number" name="tt_fb_offset_bottom_mobile" value="<?php echo esc_attr($offsets['mobile']['bottom']); ?>" class="small-text" />
                                    چپ: <input type="number" name="tt_fb_offset_left_mobile" value="<?php echo esc_attr($offsets['mobile']['left']); ?>" class="small-text" />
                                </div>
                            </div>
                            <div style="margin-top:12px">
                                <label>فاصله بین باکس‌ها (Stack gap): <input type="number" name="tt_fb_stack_gap" value="<?php echo esc_attr($stack_gap); ?>" class="small-text" /> px</label>
                            </div>
                        </td>
                    </tr>
                </tbody></table>
            </div>

            <div id="ttfb-tab-colors" class="ttfb-tab-panel" style="display:none">
                <table class="form-table" role="presentation"><tbody>
                    <tr>
                        <th scope="row">رنگ‌ها</th>
                        <td>
                            <label style="display:block;margin-bottom:6px">رنگ پس‌زمینه عنوان: <input type="text" name="tt_fb_header_bg" value="<?php echo esc_attr($header_bg); ?>" class="regular-text ltr" placeholder="#ffffff" /></label>
                            <label style="display:block">رنگ پس‌زمینه متن (rgba): <input type="text" name="tt_fb_body_bg" value="<?php echo esc_attr($body_bg); ?>" class="regular-text ltr" placeholder="rgba(0,0,0,0.65)" /></label>
                            <p class="description">برای افکت شیشه‌ای بهتر از rgba نیمه‌شفاف استفاده کنید.</p>
                        </td>
                    </tr>
                </tbody></table>
            </div>

            <?php submit_button('ذخیره تغییرات'); ?>
        </form>
    </div>
    <script>
    (function(){
      var tabs = document.querySelectorAll('#ttfb-main-tabs .nav-tab');
      var panels = {
        '#ttfb-tab-general': document.getElementById('ttfb-tab-general'),
        '#ttfb-tab-display': document.getElementById('ttfb-tab-display'),
        '#ttfb-tab-spacing': document.getElementById('ttfb-tab-spacing'),
        '#ttfb-tab-colors': document.getElementById('ttfb-tab-colors')
      };
      function activate(hash){
        tabs.forEach(function(t){ t.classList.toggle('nav-tab-active', t.getAttribute('href')===hash); });
        Object.keys(panels).forEach(function(k){ panels[k].style.display = (k===hash? 'block':'none'); });
      }
      tabs.forEach(function(t){ t.addEventListener('click', function(e){ e.preventDefault(); var h=this.getAttribute('href'); history.replaceState(null,'',h); activate(h); }); });
      if (location.hash && panels[location.hash]) { activate(location.hash); }

      // Subtabs for spacing device groups
      var subTabs = document.querySelectorAll('#ttfb-spacing-tabs .nav-tab');
      var subPanels = {
        '#ttfb-spacing-desktop': document.getElementById('ttfb-spacing-desktop'),
        '#ttfb-spacing-tablet': document.getElementById('ttfb-spacing-tablet'),
        '#ttfb-spacing-mobile': document.getElementById('ttfb-spacing-mobile')
      };
      function activateSub(hash){
        subTabs.forEach(function(t){ t.classList.toggle('nav-tab-active', t.getAttribute('href')===hash); });
        Object.keys(subPanels).forEach(function(k){ subPanels[k].style.display = (k===hash? 'block':'none'); });
      }
      subTabs.forEach(function(t){ t.addEventListener('click', function(e){ e.preventDefault(); var h=this.getAttribute('href'); activateSub(h); }); });
      activateSub('#ttfb-spacing-desktop');
    })();
    </script>
    <?php
}

