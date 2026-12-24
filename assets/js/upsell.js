/**
 * Ultimate Watermark - Pro previews.
 *
 * Any element with data-uw-upsell="<feature>" opens a short explanation of
 * that Pro feature. Optional data-uw-placement="<where>" tags the store link.
 * Loaded only when Pro is not active. Contains no Pro functionality.
 */
(function ($) {
    'use strict';

    var data = window.uwUpsell || null;
    if (!data) {
        return;
    }

    var lastFocus = null;

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function storeUrl(placement) {
        return String(data.urlBase).replace('utm_medium=uwplacement', 'utm_medium=' + encodeURIComponent(placement || 'modal'));
    }

    function close() {
        $('.uw-upsell-overlay').remove();
        $(document).off('keydown.uwUpsell');
        if (lastFocus && lastFocus.focus) {
            lastFocus.focus();
        }
    }

    function open(featureKey, placement) {
        var f = data.features[featureKey] || data.features.unlimited;
        var p = data.pricing || {};
        var i18n = data.i18n;
        lastFocus = document.activeElement;
        close();

        var points = (f.points || []).map(function (pt) {
            return '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span>' + esc(pt) + '</li>';
        }).join('');

        var price = '';
        if (p.yearly && p.lifetime) {
            price = '<p class="uw-upsell-price">' + esc(i18n.from) + ' <strong>' + esc(p.yearly.price) + '</strong> ' + esc(p.yearly.period) +
                ' ' + esc(i18n.or) + ' <strong>' + esc(p.lifetime.price) + '</strong> ' + esc(p.lifetime.period) +
                (p.guarantee ? '<br><span>' + esc(p.guarantee) + '</span>' : '') + '</p>';
        }

        var html =
            '<div class="uw-upsell-overlay" role="presentation">' +
            '<div class="uw-upsell-modal" role="dialog" aria-modal="true" aria-labelledby="uw-upsell-title">' +
            '<button type="button" class="uw-upsell-close" aria-label="' + esc(i18n.close) + '">&times;</button>' +
            '<div class="uw-upsell-icon"><span class="dashicons ' + esc(f.icon) + '" aria-hidden="true"></span></div>' +
            '<span class="uw-upsell-eyebrow">' + esc(i18n.proLabel) + '</span>' +
            '<h2 id="uw-upsell-title">' + esc(f.title) + '</h2>' +
            '<p class="uw-upsell-summary">' + esc(f.summary) + '</p>' +
            (points ? '<ul class="uw-upsell-points">' + points + '</ul>' : '') +
            price +
            '<div class="uw-upsell-actions">' +
            '<a class="button button-primary uw-pro-cta uw-upsell-cta" target="_blank" rel="noopener noreferrer" href="' + esc(storeUrl(placement || featureKey)) + '">' + esc(i18n.upgrade) + '</a>' +
            '<a class="button uw-upsell-compare" href="' + esc(data.compareUrl) + '">' + esc(i18n.compare) + '</a>' +
            '</div>' +
            '</div></div>';

        $('body').append(html);
        var $modal = $('.uw-upsell-modal');
        $modal.find('.uw-upsell-cta').trigger('focus');

        $(document).on('keydown.uwUpsell', function (e) {
            if (e.key === 'Escape') {
                close();
            } else if (e.key === 'Tab') {
                // Keep focus inside the dialog.
                var $f = $modal.find('a, button');
                var first = $f.get(0), last = $f.get($f.length - 1);
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }

    $(document).on('click', '[data-uw-upsell]', function (e) {
        e.preventDefault();
        open($(this).data('uw-upsell'), $(this).data('uw-placement'));
    });
    $(document).on('click', '.uw-upsell-close', close);
    $(document).on('click', '.uw-upsell-overlay', function (e) {
        if (e.target === this) { close(); }
    });

    // A disabled Pro <option> cannot be clicked: catch the select instead.
    $(document).on('change', 'select', function () {
        var $opt = $(this).find('option:selected');
        if ($opt.data('uw-upsell')) {
            var prev = $(this).data('uw-prev');
            $(this).val(prev !== undefined ? prev : '').trigger('change');
            open($opt.data('uw-upsell'), $opt.data('uw-placement'));
        } else {
            $(this).data('uw-prev', $(this).val());
        }
    });

    /* ---- Font family: show the Google Fonts that Pro adds ---- */
    function addFontPreview() {
        var $font = $('#watermark_font_family');
        if (!$font.length || $font.find('optgroup.uw-pro-fonts').length) {
            return;
        }
        var fonts = ['Roboto', 'Open Sans', 'Montserrat', 'Lato', 'Playfair Display', 'Oswald', 'Bebas Neue', 'Pacifico', 'Dancing Script', 'Merriweather'];
        var group = $('<optgroup class="uw-pro-fonts"></optgroup>').attr('label', data.features.fonts.title + ' (Pro)');
        fonts.forEach(function (name) {
            group.append($('<option></option>').val('uw-pro-font-' + name).text(name + '  🔒')
                .attr('data-uw-upsell', 'fonts').attr('data-uw-placement', 'font-select'));
        });
        $font.append(group).data('uw-prev', $font.val());
    }

    $(addFontPreview);

    window.UWUpsell = { open: open, close: close };
})(jQuery);
