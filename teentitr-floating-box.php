<?php
/**
 * Plugin Name: TeenTitr Floating Box
 * Description: نمایش یک باکس شناور در سمت راست صفحه با عنوان، متن و لینک قابل تنظیم. با اسکرول کاربر به صورت انیمیشنی ظاهر می‌شود.
 * Version: 1.0.0
 * Author: amirhossein hosseinzadeh
 * Text Domain: teentitr-floating-box
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

define('TT_FB_VERSION', '1.0.0');
define('TT_FB_PLUGIN_FILE', __FILE__);
define('TT_FB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TT_FB_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include admin settings page
require_once TT_FB_PLUGIN_DIR . 'includes/admin-settings-page.php';

/**
 * Add meta box to post editor for marking featured floating post
 */
function tt_fb_add_metabox() {
    add_meta_box(
        'tt_fb_metabox',
        'نمایش در باکس شناور',
        'tt_fb_render_metabox',
        'post',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'tt_fb_add_metabox');

function tt_fb_render_metabox($post) {
    wp_nonce_field('tt_fb_save_metabox', 'tt_fb_metabox_nonce');
    $is_featured = get_post_meta($post->ID, 'tt_fb_featured', true) === '1';
    ?>
    <p>
        <label for="tt_fb_featured">
            <input type="checkbox" name="tt_fb_featured" id="tt_fb_featured" value="1" <?php checked($is_featured); ?> />
            این خبر در باکس شناور نمایش داده شود
        </label>
    </p>
    <p class="description">آخرین نوشته‌ای که این گزینه را دارد نمایش داده می‌شود.</p>
    <?php
}

function tt_fb_save_metabox($post_id) {
    if (!isset($_POST['tt_fb_metabox_nonce']) || !wp_verify_nonce($_POST['tt_fb_metabox_nonce'], 'tt_fb_save_metabox')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $featured = isset($_POST['tt_fb_featured']) && $_POST['tt_fb_featured'] === '1' ? '1' : '0';
    update_post_meta($post_id, 'tt_fb_featured', $featured);
    if ($featured === '1') {
        update_post_meta($post_id, 'tt_fb_featured_time', time());
    }
}
add_action('save_post_post', 'tt_fb_save_metabox');

/**
 * Register default options on activation
 */
function tt_fb_activate() {
    if (get_option('tt_fb_title') === false) {
        add_option('tt_fb_title', 'داغ داغ');
    }
    if (get_option('tt_fb_text') === false) {
        add_option('tt_fb_text', 'آخرین خبرهای فوری را اینجا بخوانید.');
    }
    if (get_option('tt_fb_url') === false) {
        add_option('tt_fb_url', '');
    }
    if (get_option('tt_fb_show_post_box') === false) {
        add_option('tt_fb_show_post_box', 1);
    }
    if (get_option('tt_fb_header_bg') === false) {
        add_option('tt_fb_header_bg', '#ffffff');
    }
    if (get_option('tt_fb_body_bg') === false) {
        add_option('tt_fb_body_bg', 'rgba(0,0,0,0.65)');
    }
    if (get_option('tt_fb_only_posts') === false) {
        add_option('tt_fb_only_posts', 1);
    }
}
register_activation_hook(TT_FB_PLUGIN_FILE, 'tt_fb_activate');

/**
 * Enqueue frontend assets
 */
function tt_fb_enqueue_assets() {
    if (is_admin()) {
        return;
    }

    $only_posts = (bool) get_option('tt_fb_only_posts', 1);
    if ($only_posts && !is_singular('post')) {
        return;
    }

    wp_register_style(
        'tt-fb-style',
        TT_FB_PLUGIN_URL . 'assets/css/tt-floating-box.css',
        [],
        TT_FB_VERSION
    );
    wp_register_script(
        'tt-fb-script',
        TT_FB_PLUGIN_URL . 'assets/js/tt-floating-box.js',
        [],
        TT_FB_VERSION,
        true
    );

    wp_enqueue_style('tt-fb-style');
    wp_enqueue_script('tt-fb-script');
}
add_action('wp_enqueue_scripts', 'tt_fb_enqueue_assets');

/**
 * Render floating box in footer
 */
function tt_fb_render_box() {
    static $tt_fb_rendered = false;
    if ($tt_fb_rendered) {
        return;
    }
    if (is_admin()) {
        return;
    }

    $only_posts = (bool) get_option('tt_fb_only_posts', 1);
    if ($only_posts && !is_singular('post')) {
        return;
    }

    // Global box options
    $title = get_option('tt_fb_title', 'داغ داغ');
    $text  = get_option('tt_fb_text', 'آخرین خبرهای فوری را اینجا بخوانید.');
    $url   = get_option('tt_fb_url', '');
    $header_bg = get_option('tt_fb_header_bg', '#ffffff');
    $body_bg = get_option('tt_fb_body_bg', 'rgba(0,0,0,0.65)');

    // Determine featured post (latest with meta), within TTL window
    $ttl_option = get_option('tt_fb_ttl', 'forever');
    $ttl_seconds_map = [
        'forever' => 0,
        '12h' => 12 * HOUR_IN_SECONDS,
        '24h' => 24 * HOUR_IN_SECONDS,
        '3d' => 3 * DAY_IN_SECONDS,
        '7d' => 7 * DAY_IN_SECONDS,
    ];
    $ttl_seconds = isset($ttl_seconds_map[$ttl_option]) ? $ttl_seconds_map[$ttl_option] : 0;
    $now = time();

    $args = [
        'post_type' => 'post',
        'posts_per_page' => 1,
        'meta_key' => 'tt_fb_featured_time',
        'orderby' => 'meta_value_num',
        'order' => 'DESC',
        'meta_query' => [
            [
                'key' => 'tt_fb_featured',
                'value' => '1',
            ],
        ],
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
        'post_status' => 'publish',
    ];

    $featured_post = null;
    $q = new WP_Query($args);
    if ($q->have_posts()) {
        $q->the_post();
        $post_id = get_the_ID();
        $marked_at = (int) get_post_meta($post_id, 'tt_fb_featured_time', true);
        if ($ttl_seconds === 0 || ($marked_at > 0 && ($now - $marked_at) <= $ttl_seconds)) {
            $featured_post = get_post($post_id);
        }
        wp_reset_postdata();
    }

    $post_box = null;
    if ($featured_post) {
        $post_box = [
            'title' => $title,
            'text'  => get_the_title($featured_post),
            'url'   => get_permalink($featured_post),
        ];
    }

    $has_url = !empty($url);

    // Basic sanitization for output
    $safe_title = esc_html($title);
    $safe_text  = wp_kses_post($text);
    $safe_url   = esc_url($url);

    // Positioning settings
    $position = get_option('tt_fb_position', 'right'); // right, left, top, bottom
    $use_custom_offsets = (bool) get_option('tt_fb_use_custom_offsets', false);
    $offset_top = (int) get_option('tt_fb_offset_top', 0);
    $offset_right = (int) get_option('tt_fb_offset_right', 50);
    $offset_bottom = (int) get_option('tt_fb_offset_bottom', 0);
    $offset_left = (int) get_option('tt_fb_offset_left', 50);

    // Device offsets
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

    $pos_class = 'tt-fb-pos-' . sanitize_html_class($position);

    // CSS vars for offsets
    // Set base and device-specific offsets
    $style_vars = sprintf(
        '--tt-top:%dpx;--tt-right:%dpx;--tt-bottom:%dpx;--tt-left:%dpx;--tt-stack-gap:%dpx;'
        . ' --tt-top-desktop:%dpx; --tt-right-desktop:%dpx; --tt-bottom-desktop:%dpx; --tt-left-desktop:%dpx;'
        . ' --tt-top-tablet:%dpx; --tt-right-tablet:%dpx; --tt-bottom-tablet:%dpx; --tt-left-tablet:%dpx;'
        . ' --tt-top-mobile:%dpx; --tt-right-mobile:%dpx; --tt-bottom-mobile:%dpx; --tt-left-mobile:%dpx;',
        $offset_top, $offset_right, $offset_bottom, $offset_left, $stack_gap,
        $offsets['desktop']['top'], $offsets['desktop']['right'], $offsets['desktop']['bottom'], $offsets['desktop']['left'],
        $offsets['tablet']['top'], $offsets['tablet']['right'], $offsets['tablet']['bottom'], $offsets['tablet']['left'],
        $offsets['mobile']['top'], $offsets['mobile']['right'], $offsets['mobile']['bottom'], $offsets['mobile']['left']
    );

    // Determine which boxes to render
    $boxes_to_render = [];

    // Global box if title or text or url is set (url optional)
    if (!empty($title) || !empty($text) || !empty($url)) {
        $boxes_to_render[] = [
            'title' => $title,
            'text'  => $text,
            'url'   => $url,
        ];
    }

    // Post-based box controlled by global toggle
    $show_post_box = (bool) get_option('tt_fb_show_post_box', 1);
    if ($show_post_box && $post_box) {
        $boxes_to_render[] = $post_box;
    }

    $stack_index = 0;
    foreach ($boxes_to_render as $box_conf) {
        $box_title = esc_html($box_conf['title']);
        $box_text  = wp_kses_post($box_conf['text']);
        $box_url   = esc_url($box_conf['url']);
        $box_has_url = !empty($box_url);
        $stack_style = $style_vars . ' --tt-stack:' . intval($stack_index) . '; --tt-header-bg:' . esc_attr($header_bg) . '; --tt-body-bg:' . esc_attr($body_bg) . ';';
        ?>
        <div class="tt-fb-container <?php echo esc_attr($pos_class); ?>" style="<?php echo esc_attr($stack_style); ?>" role="complementary" aria-label="باکس شناور اخبار">
            <div class="tt-fb-header">
                <div class="tt-fb-title"><?php echo $box_title; ?></div>
                <button type="button" class="tt-fb-close" aria-label="بستن">&times;</button>
            </div>
            <?php if ($box_has_url): ?>
                <a class="tt-fb-body tt-fb-link" href="<?php echo $box_url; ?>">
                    <div class="tt-fb-text"><?php echo $box_text; ?></div>
                </a>
            <?php else: ?>
                <div class="tt-fb-body">
                    <div class="tt-fb-text"><?php echo $box_text; ?></div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        $stack_index++;
    }
    $tt_fb_rendered = true;
    ?>
    <?php
}
add_action('wp_footer', 'tt_fb_render_box');
// Fallback for themes that don't call wp_footer early enough
add_action('wp_body_open', 'tt_fb_render_box');

