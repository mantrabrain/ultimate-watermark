<?php

namespace MantraBrain\UltimateWatermark\Admin;

use MantraBrain\UltimateWatermark\Admin\Components\Layout;

/**
 * "Get Pro" page of the free plugin: what Pro adds, Free vs Pro, pricing.
 *
 * Everything is generated from Upsell::features(), so this page, the upgrade
 * modal and the in-context previews always describe Pro the same way.
 * Hidden when Pro is active.
 *
 * @package UltimateWatermark
 * @since 2.0.0
 */
class ProFeaturesPage
{
    public static function render(): void
    {
        Layout::render(
            __('Get Pro', 'ultimate-watermark'),
            [self::class, 'renderContent'],
            ['subtitle' => __('Everything Ultimate Watermark Pro adds, side by side with the free version', 'ultimate-watermark')]
        );
    }

    public static function renderContent(): void
    {
        $features = Upsell::features();
        // Support is a plan benefit, not a feature card: it is listed under the plans.
        $support = $features['support'] ?? null;
        unset($features['support']);
        $pricing  = Upsell::pricing();
        $count    = Upsell::protectedImageCount();
        ?>
        <div class="ulwm-pro-features-page">
            <div class="ulwm-pro-hero">
                <span class="ulwm-pro-eyebrow"><?php esc_html_e('Ultimate Watermark Pro', 'ultimate-watermark'); ?></span>
                <h2 class="ulwm-pro-hero-title"><?php esc_html_e('Protect every image the way your business needs', 'ultimate-watermark'); ?></h2>
                <p class="ulwm-pro-subtitle">
                    <?php
                    if ($count > 0) {
                        printf(
                            /* translators: %s: number of images */
                            esc_html(_n('You have already protected %s image with the free version. Pro adds the control professionals ask for: more watermarks, smarter rules, dynamic text and watermarks that never touch your originals.', 'You have already protected %s images with the free version. Pro adds the control professionals ask for: more watermarks, smarter rules, dynamic text and watermarks that never touch your originals.', $count, 'ultimate-watermark')),
                            esc_html(number_format_i18n($count))
                        );
                    } else {
                        esc_html_e('Pro adds the control professionals ask for: more watermarks, smarter rules, dynamic text and watermarks that never touch your originals.', 'ultimate-watermark');
                    }
                    ?>
                </p>
                <div class="ulwm-pro-hero-actions">
                    <a href="<?php echo esc_url(Upsell::url('get-pro-hero')); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero uw-pro-cta"><?php esc_html_e('See plans and pricing', 'ultimate-watermark'); ?></a>
                    <a href="#ulwm-compare" class="button button-hero"><?php esc_html_e('Compare Free and Pro', 'ultimate-watermark'); ?></a>
                </div>
            </div>

            <div class="ulwm-pro-features-grid">
                <?php foreach ($features as $key => $feature) : ?>
                    <div class="ulwm-pro-feature-card" id="ulwm-pro-<?php echo esc_attr($key); ?>">
                        <div class="ulwm-pro-feature-icon">
                            <span class="dashicons <?php echo esc_attr($feature['icon']); ?>" aria-hidden="true"></span>
                        </div>
                        <h3><?php echo esc_html($feature['title']); ?></h3>
                        <p><?php echo esc_html($feature['summary']); ?></p>
                        <?php if (!empty($feature['points'])) : ?>
                            <ul>
                                <?php foreach ($feature['points'] as $point) : ?>
                                    <li><?php echo esc_html($point); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="ulwm-pro-comparison" id="ulwm-compare">
                <h2><?php esc_html_e('Free vs Pro', 'ultimate-watermark'); ?></h2>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e('Feature', 'ultimate-watermark'); ?></th>
                            <th scope="col"><?php esc_html_e('Free', 'ultimate-watermark'); ?></th>
                            <th scope="col"><?php esc_html_e('Pro', 'ultimate-watermark'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (Upsell::comparisonRows() as $row) : ?>
                            <tr>
                                <td><?php echo esc_html($row[0]); ?></td>
                                <td><?php self::cell($row[1]); ?></td>
                                <td><?php self::cell($row[2]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="ulwm-pro-cta">
                <h2><?php esc_html_e('Plans', 'ultimate-watermark'); ?></h2>
                <div class="ulwm-pro-plans">
                    <?php foreach (['yearly', 'lifetime'] as $plan) : ?>
                        <?php if (empty($pricing[$plan])) { continue; } ?>
                        <div class="ulwm-pro-plan<?php echo $plan === 'lifetime' ? ' ulwm-pro-plan--best' : ''; ?>">
                            <h3><?php echo esc_html($pricing[$plan]['label']); ?></h3>
                            <p class="ulwm-pro-plan-price"><?php echo esc_html($pricing[$plan]['price']); ?></p>
                            <p class="ulwm-pro-plan-period"><?php echo esc_html($pricing[$plan]['period']); ?></p>
                            <a href="<?php echo esc_url(Upsell::url('get-pro-' . $plan)); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary uw-pro-cta"><?php esc_html_e('Get Pro', 'ultimate-watermark'); ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($support) : ?>
                    <p class="ulwm-pro-plan-includes"><span class="dashicons <?php echo esc_attr($support['icon']); ?>" aria-hidden="true"></span> <?php echo esc_html(sprintf(
                        /* translators: %s: support benefit, e.g. "Priority support and automatic updates" */
                        __('Every plan includes: %s.', 'ultimate-watermark'),
                        $support['title']
                    )); ?></p>
                <?php endif; ?>
                <?php if (!empty($pricing['guarantee'])) : ?>
                    <p class="ulwm-pro-guarantee"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span> <?php echo esc_html($pricing['guarantee']); ?></p>
                <?php endif; ?>
            </div>

            <div class="ulwm-pro-faq">
                <h2><?php esc_html_e('Questions', 'ultimate-watermark'); ?></h2>
                <details>
                    <summary><?php esc_html_e('Do I keep the free plugin?', 'ultimate-watermark'); ?></summary>
                    <p><?php esc_html_e('Yes. Pro is an add-on: install it next to this plugin. Your watermarks, settings and backups stay exactly as they are.', 'ultimate-watermark'); ?></p>
                </details>
                <details>
                    <summary><?php esc_html_e('What happens if my license expires?', 'ultimate-watermark'); ?></summary>
                    <p><?php esc_html_e('Pro keeps working. You only stop receiving updates and support until you renew. Images you watermarked stay watermarked.', 'ultimate-watermark'); ?></p>
                </details>
                <details>
                    <summary><?php esc_html_e('Is my data sent anywhere?', 'ultimate-watermark'); ?></summary>
                    <p><?php esc_html_e('No. All image processing happens on your server. Pro only contacts MantraBrain to check your license and updates.', 'ultimate-watermark'); ?></p>
                </details>
            </div>
        </div>
        <?php
    }

    /**
     * Comparison cell: true/false as icons, strings as text.
     *
     * @param bool|string $value
     */
    private static function cell($value): void
    {
        if ($value === true) {
            echo '<span class="ulwm-check ulwm-check--yes dashicons dashicons-yes-alt" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__('Included', 'ultimate-watermark') . '</span>';
        } elseif ($value === false) {
            echo '<span class="ulwm-check ulwm-check--no dashicons dashicons-minus" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__('Not included', 'ultimate-watermark') . '</span>';
        } else {
            echo esc_html((string) $value);
        }
    }
}
