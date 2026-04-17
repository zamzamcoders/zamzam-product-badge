(function ($) {
    'use strict';

    function initColorPickers(context) {
        $(context).find('.zzpb-color-picker').wpColorPicker();
    }

    function initProductSearch(context) {
        $(context).find('.wc-product-search').filter(':not(.enhanced)').each(function () {
            $(this)
                .addClass('enhanced')
                .wc_product_search();
        });
    }

    function toggleConditionalFields() {
        $('[data-condition-field]').each(function () {
            const $field = $(this);
            const watchedField = $('#' + $field.data('condition-field'));
            const expected = String($field.data('condition-value'));
            const current = watchedField.is(':checkbox') ? (watchedField.is(':checked') ? 'yes' : 'no') : String(watchedField.val());

            $field.toggleClass('is-hidden', current !== expected);
        });
    }

    function updateEmptyState() {
        const $container = $('.zzpb-badges');
        const hasItems = $container.find('[data-badge-item]').length > 0;
        let $empty = $container.find('.zzpb-empty-state');

        if (!hasItems && !$empty.length) {
            $empty = $('<div class="zzpb-empty-state" />').text($container.data('empty-text'));
            $container.append($empty);
        }

        if (hasItems) {
            $empty.remove();
        }
    }

    function updateBadgeTitle($box) {
        const value = $.trim($box.find('.zzpb-badge-name-input').val());
        $box.find('.zzpb-badge-box__title').text(value || 'New Badge');
    }

    function addBadge() {
        const $container = $('.zzpb-badges');
        const index = parseInt(String(zzpbAdmin.badgeCount), 10) || 0;
        const template = String(zzpbAdmin.badgeTemplate || '').replace(/__index__/g, index);
        const $badge = $(template);

        zzpbAdmin.badgeCount = index + 1;
        $container.append($badge);
        initColorPickers($badge);
        initProductSearch($badge);
        updateBadgeTitle($badge);
        updateEmptyState();
    }

    function activateTab(tabName) {
        $('.zzpb-tab').each(function () {
            const isActive = $(this).data('tab-target') === tabName;
            $(this).toggleClass('is-active', isActive).attr('aria-selected', isActive ? 'true' : 'false');
        });

        $('.zzpb-tab-panel').each(function () {
            const isActive = $(this).data('tab-panel') === tabName;
            $(this).toggleClass('is-active', isActive).prop('hidden', !isActive);
        });
    }

    $(function () {
        initColorPickers(document);
        initProductSearch(document);
        toggleConditionalFields();
        updateEmptyState();
        activateTab('general');

        $(document).on('click', '.zzpb-add-badge', addBadge);

        $(document).on('click', '.zzpb-tab', function () {
            activateTab(String($(this).data('tab-target')));
        });

        $(document).on('click', '.zzpb-remove-badge', function () {
            $(this).closest('[data-badge-item]').remove();
            updateEmptyState();
        });

        $(document).on('input', '.zzpb-badge-name-input', function () {
            updateBadgeTitle($(this).closest('[data-badge-item]'));
        });

        $(document).on('click', '.zzpb-badge-toggle', function () {
            const $box = $(this).closest('[data-badge-item]');
            const collapsed = $box.toggleClass('is-collapsed').hasClass('is-collapsed');
            $(this).text(collapsed ? 'Expand' : 'Collapse');
        });

        $(document).on('change', '#hide_theme_badges', toggleConditionalFields);
    });
}(jQuery));
