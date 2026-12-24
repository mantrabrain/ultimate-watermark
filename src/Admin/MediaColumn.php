<?php

namespace MantraBrain\UltimateWatermark\Admin;

/**
 * "Watermark" column in Media → Library (list view): shows at a glance which
 * images are protected, by which watermark, and whether the original is
 * backed up. Reads post meta only (no file system access per row).
 *
 * @package UltimateWatermark
 * @since 2.3.0
 */
class MediaColumn
{
    private const COLUMN = 'ulwm_status';

    /** @var array<int,string> Watermark titles, loaded once per request. */
    private $titles = [];

    public function init(): void
    {
        add_filter('manage_media_columns', [$this, 'addColumn']);
        add_action('manage_media_custom_column', [$this, 'renderColumn'], 10, 2);
        add_action('admin_head-upload.php', [$this, 'printStyles']);
    }

    public function addColumn(array $columns): array
    {
        if (!current_user_can('upload_files')) {
            return $columns;
        }
        $new = [];
        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ($key === 'title') {
                $new[self::COLUMN] = __('Watermark', 'ultimate-watermark');
            }
        }
        if (!isset($new[self::COLUMN])) {
            $new[self::COLUMN] = __('Watermark', 'ultimate-watermark');
        }
        return $new;
    }

    public function renderColumn(string $column, int $post_id): void
    {
        if ($column !== self::COLUMN) {
            return;
        }
        if (!wp_attachment_is_image($post_id)) {
            echo '<span class="ulwm-col ulwm-col--na" aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__('Not an image', 'ultimate-watermark') . '</span>';
            return;
        }

        $applied = get_post_meta($post_id, 'applied_watermarks', true);
        $ids = is_array($applied) ? array_filter(array_map('intval', $applied)) : [];
        $legacy = get_post_meta($post_id, 'ulwm-is-watermarked', true) === '1';
        $has_backup = (string) get_post_meta($post_id, '_ultimate_watermark_backup_path', true) !== '';

        if (empty($ids) && !$legacy) {
            echo '<span class="ulwm-col ulwm-col--none">' . esc_html__('Not watermarked', 'ultimate-watermark') . '</span>';
            return;
        }

        $names = [];
        foreach ($ids as $id) {
            $names[] = $this->title($id);
        }
        echo '<span class="ulwm-col ulwm-col--yes"><span class="dashicons dashicons-shield" aria-hidden="true"></span>' . esc_html__('Watermarked', 'ultimate-watermark') . '</span>';
        if ($names) {
            echo '<br><small>' . esc_html(implode(', ', array_filter($names))) . '</small>';
        }
        echo '<br><small class="ulwm-col-backup">' . ($has_backup
            ? esc_html__('Original backed up', 'ultimate-watermark')
            : esc_html__('No backup', 'ultimate-watermark')) . '</small>';
    }

    private function title(int $id): string
    {
        if (!isset($this->titles[$id])) {
            $post = get_post($id);
            $this->titles[$id] = $post ? wp_strip_all_tags(get_the_title($post)) : '';
        }
        return $this->titles[$id];
    }

    public function printStyles(): void
    {
        echo '<style>.column-ulwm_status{width:150px}.ulwm-col{display:inline-flex;align-items:center;gap:3px;font-weight:600}.ulwm-col--yes{color:#15803d}.ulwm-col--yes .dashicons{font-size:16px;width:16px;height:16px}.ulwm-col--none,.ulwm-col-backup{color:#64748b;font-weight:400}</style>';
    }
}
