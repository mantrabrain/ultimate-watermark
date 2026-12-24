<?php

namespace MantraBrain\UltimateWatermark\Admin;

/**
 * Single source of truth for everything the free plugin says about Pro.
 *
 * - The feature catalog drives the Get Pro page, the comparison table, the
 *   upgrade modal and the contextual "Pro" previews, so they never disagree.
 * - Every link carries a placement tag, so the store can tell which screen
 *   a purchase came from. Nothing is sent from this site: the tag is only
 *   part of the link the admin chooses to click.
 * - No Pro functionality lives here. Previews are labels and disabled
 *   options that open an explanation; the features themselves ship only in
 *   the separate Pro plugin (wordpress.org guideline 5).
 *
 * @package UltimateWatermark
 * @since 2.3.0
 */
class Upsell
{
    public const STORE_URL = 'https://mantrabrain.com/plugins/ultimate-watermark/';

    /**
     * Whether the Pro add-on is active. Every upsell surface checks this.
     */
    public static function isPro(): bool
    {
        return defined('ULTIMATE_WATERMARK_PRO_VERSION');
    }

    /**
     * Pricing link for a placement, e.g. url('rules-modal').
     */
    public static function url(string $placement = 'plugin', string $anchor = 'pricing'): string
    {
        $url = add_query_arg([
            'utm_source'   => 'ultimate-watermark-free',
            'utm_medium'   => sanitize_key($placement),
            'utm_campaign' => 'upgrade',
            'utm_content'  => ULTIMATE_WATERMARK_VERSION,
        ], self::STORE_URL);

        /**
         * Filter the upgrade link (e.g. to point at a partner or coupon page).
         *
         * @param string $url       Link with placement tags.
         * @param string $placement Where the link is shown.
         */
        $url = (string) apply_filters('ultimate_watermark_upgrade_url', $url, $placement);

        return $anchor !== '' ? $url . '#' . $anchor : $url;
    }

    /**
     * URL of the in-plugin Free vs Pro page.
     */
    public static function comparePageUrl(): string
    {
        return admin_url('admin.php?page=ultimate-watermark-get-pro');
    }

    /**
     * Current prices as shown on the store. Filterable so a sale or a price
     * change never needs a plugin release.
     */
    public static function pricing(): array
    {
        return (array) apply_filters('ultimate_watermark_pricing', [
            'yearly'   => ['label' => __('Pro', 'ultimate-watermark'), 'price' => '$79', 'period' => __('per year, 1 site', 'ultimate-watermark')],
            'lifetime' => ['label' => __('Lifetime', 'ultimate-watermark'), 'price' => '$149', 'period' => __('one-time, 1 site', 'ultimate-watermark')],
            'guarantee' => __('14-day money-back guarantee', 'ultimate-watermark'),
        ]);
    }

    /**
     * Pro feature catalog. Keys are used as data-uw-upsell values.
     */
    public static function features(): array
    {
        $features = [
            'unlimited' => [
                'icon'    => 'dashicons-images-alt2',
                'title'   => __('Unlimited watermarks', 'ultimate-watermark'),
                'summary' => __('Use a different watermark per image size, post type, product category or author.', 'ultimate-watermark'),
                'points'  => [
                    __('A small logo on thumbnails and a tiled pattern on full-size images', 'ultimate-watermark'),
                    __('One watermark per brand, vendor or product line', 'ultimate-watermark'),
                    __('Several watermarks on the same image, each with its own rules', 'ultimate-watermark'),
                ],
                'free'    => __('1 watermark', 'ultimate-watermark'),
                'pro'     => __('Unlimited', 'ultimate-watermark'),
            ],
            'rules' => [
                'icon'    => 'dashicons-filter',
                'title'   => __('11 more rule conditions', 'ultimate-watermark'),
                'summary' => __('Watermark exactly the images that need it, and nothing else.', 'ultimate-watermark'),
                'points'  => [
                    __('Image width, height, orientation, aspect ratio, file type and file size', 'ultimate-watermark'),
                    __('Upload date, uploader role and post category', 'ultimate-watermark'),
                    __('WooCommerce product category and product tag', 'ultimate-watermark'),
                ],
                'free'    => __('Image size, post type', 'ultimate-watermark'),
                'pro'     => __('+ 11 conditions', 'ultimate-watermark'),
            ],
            'placeholders' => [
                'icon'    => 'dashicons-editor-code',
                'title'   => __('Dynamic text and EXIF placeholders', 'ultimate-watermark'),
                'summary' => __('Text that fills itself in for every image: 45+ placeholders.', 'ultimate-watermark'),
                'points'  => [
                    __('{{site_name}}, {{copyright_year}}, {{image_title}}, {{post_title}}, {{user_display_name}}', 'ultimate-watermark'),
                    __('Camera credits: {{camera_model}} · {{aperture}} · ISO {{iso}}', 'ultimate-watermark'),
                    __('Dates, custom fields, categories and more', 'ultimate-watermark'),
                ],
                'free'    => __('Fixed text', 'ultimate-watermark'),
                'pro'     => __('45+ placeholders', 'ultimate-watermark'),
            ],
            'fonts' => [
                'icon'    => 'dashicons-editor-textcolor',
                'title'   => __('30 Google Fonts', 'ultimate-watermark'),
                'summary' => __('Match your brand typography, downloaded once and served from your own server.', 'ultimate-watermark'),
                'points'  => [
                    __('Roboto, Montserrat, Playfair Display, Bebas Neue, Pacifico and more', 'ultimate-watermark'),
                    __('Searchable picker with a preview of each font', 'ultimate-watermark'),
                ],
                'free'    => __('6 system fonts', 'ultimate-watermark'),
                'pro'     => __('+ 30 Google Fonts', 'ultimate-watermark'),
            ],
            'woocommerce' => [
                'icon'    => 'dashicons-cart',
                'title'   => __('Per-product and per-category watermarks', 'ultimate-watermark'),
                'summary' => __('Choose a watermark on a single product or a whole category, and watermark the whole catalogue in one click.', 'ultimate-watermark'),
                'points'  => [
                    __('Product → Category → Global cascade', 'ultimate-watermark'),
                    __('"Watermark All Products" bulk action with progress', 'ultimate-watermark'),
                    __('Works with Dokan vendor products', 'ultimate-watermark'),
                ],
                'free'    => __('Automatic product images', 'ultimate-watermark'),
                'pro'     => __('+ per product / category', 'ultimate-watermark'),
            ],
            'otf' => [
                'icon'    => 'dashicons-visibility',
                'title'   => __('On-the-fly display watermarks', 'ultimate-watermark'),
                'summary' => __('Visitors see watermarked copies while the files in your Media Library stay untouched.', 'ultimate-watermark'),
                'points'  => [
                    __('Change or remove the watermark at any time without touching originals', 'ultimate-watermark'),
                    __('Chosen roles (e.g. customers who bought) see the clean image', 'ultimate-watermark'),
                    __('Cached copies for speed, also in WooCommerce galleries', 'ultimate-watermark'),
                ],
                'free'    => false,
                'pro'     => true,
            ],
            'batch' => [
                'icon'    => 'dashicons-update',
                'title'   => __('Batch processing for your whole library', 'ultimate-watermark'),
                'summary' => __('Apply, replace or remove watermarks on thousands of existing images in the background.', 'ultimate-watermark'),
                'points'  => [
                    __('Filter by upload date, file size, width and post type', 'ultimate-watermark'),
                    __('Live progress, cancel and resume; continues via WP-Cron', 'ultimate-watermark'),
                ],
                'free'    => __('Bulk select in Media Library', 'ultimate-watermark'),
                'pro'     => __('+ background batches', 'ultimate-watermark'),
            ],
            'metadata' => [
                'icon'    => 'dashicons-shield',
                'title'   => __('Copyright metadata and AI-training opt-out', 'ultimate-watermark'),
                'summary' => __('Write your copyright into every watermarked JPEG and tell AI crawlers your images are not training data.', 'ultimate-watermark'),
                'points'  => [
                    __('IPTC/XMP Creator, Copyright, Credit and Rights URL in each file', 'ultimate-watermark'),
                    __('IPTC "Data Mining: prohibited for AI/ML training" in each file', 'ultimate-watermark'),
                    __('Site-wide TDM reservation header and robots.txt rules for AI crawlers', 'ultimate-watermark'),
                ],
                'free'    => false,
                'pro'     => true,
            ],
            'support' => [
                'icon'    => 'dashicons-sos',
                'title'   => __('Priority support and automatic updates', 'ultimate-watermark'),
                'summary' => __('Direct email support from the developers who build the plugin.', 'ultimate-watermark'),
                'points'  => [],
                'free'    => __('Community forum', 'ultimate-watermark'),
                'pro'     => __('Priority email', 'ultimate-watermark'),
            ],
        ];

        return (array) apply_filters('ultimate_watermark_pro_features', $features);
    }

    /**
     * Rows for the Free vs Pro table: [label, free, pro]. true/false render as icons.
     */
    public static function comparisonRows(): array
    {
        $rows = [
            [__('Text and image watermarks, 9 positions, opacity, rotation', 'ultimate-watermark'), true, true],
            [__('Repeat (tiled) pattern', 'ultimate-watermark'), true, true],
            [__('Automatic, bulk, manual and front-end watermarking', 'ultimate-watermark'), true, true],
            [__('Quick-start presets', 'ultimate-watermark'), true, true],
            [__('WooCommerce and Dokan product images', 'ultimate-watermark'), true, true],
            [__('Backups and one-click restore', 'ultimate-watermark'), true, true],
            [__('Right-click and drag protection', 'ultimate-watermark'), true, true],
        ];
        foreach (self::features() as $feature) {
            $rows[] = [$feature['title'], $feature['free'], $feature['pro']];
        }
        return $rows;
    }

    /**
     * Small "PRO" pill. Clicking it opens the upgrade modal for $feature.
     */
    public static function badge(string $feature, string $label = 'PRO'): string
    {
        if (self::isPro()) {
            return '';
        }
        return sprintf(
            '<button type="button" class="uw-pro-badge" data-uw-upsell="%1$s" aria-label="%2$s">%3$s</button>',
            esc_attr($feature),
            esc_attr__('Available in Ultimate Watermark Pro: learn more', 'ultimate-watermark'),
            esc_html($label)
        );
    }

    /**
     * Data for assets/js/upsell.js.
     */
    public static function scriptData(): array
    {
        return [
            'features'   => self::features(),
            'pricing'    => self::pricing(),
            'compareUrl' => self::comparePageUrl(),
            'urls'       => [
                'default' => self::url('modal'),
            ],
            'urlBase'    => self::url('uwplacement'),
            'i18n'       => [
                'upgrade'  => __('Upgrade to Pro', 'ultimate-watermark'),
                'compare'  => __('Compare Free and Pro', 'ultimate-watermark'),
                'close'    => __('Close', 'ultimate-watermark'),
                'proLabel' => __('Pro feature', 'ultimate-watermark'),
                'from'     => __('From', 'ultimate-watermark'),
                'or'       => __('or', 'ultimate-watermark'),
            ],
        ];
    }

    /**
     * Enqueue the modal on the plugin's own screens (free only).
     */
    public static function enqueue(): void
    {
        if (self::isPro()) {
            return;
        }
        wp_enqueue_style('ultimate-watermark-upsell', ULTIMATE_WATERMARK_URL . 'assets/css/upsell.css', [], ULTIMATE_WATERMARK_VERSION);
        wp_enqueue_script('ultimate-watermark-upsell', ULTIMATE_WATERMARK_URL . 'assets/js/upsell.js', ['jquery'], ULTIMATE_WATERMARK_VERSION, true);
        wp_localize_script('ultimate-watermark-upsell', 'uwUpsell', self::scriptData());
    }

    /**
     * Number of images this site has protected. Cached: used for value-moment notices.
     */
    public static function protectedImageCount(): int
    {
        $cached = get_transient('ulwm_protected_count');
        if ($cached !== false) {
            return (int) $cached;
        }
        global $wpdb;
        $count = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT p.ID)
               FROM {$wpdb->posts} p
               INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
              WHERE p.post_type = 'attachment'
                AND (
                    (m.meta_key = 'applied_watermarks' AND m.meta_value NOT IN ('', 'a:0:{}'))
                    OR (m.meta_key = '_ulwm_watermarked' AND m.meta_value IN ('1', 'true', 'b:1;'))
                    OR (m.meta_key = 'ulwm-is-watermarked' AND m.meta_value = '1')
                )"
        );
        set_transient('ulwm_protected_count', $count, 6 * HOUR_IN_SECONDS);
        return $count;
    }
}
