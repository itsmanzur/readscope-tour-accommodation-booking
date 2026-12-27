/**
 * Block editor side of the Readscope blocks: settings in the sidebar, a live server-rendered preview.
 * Titles, icons, attributes and the front-end output all come from PHP (BlockManager).
 */
(function (blocks, element, components, blockEditor, ServerSideRender, config) {
    'use strict';

    if (!blocks || !element || !components || !blockEditor || !ServerSideRender) {
        return;
    }

    const el = element.createElement;
    const t = (config && config.i18n) || {};

    const number = (name, label, min, max) => (props) => el(components.RangeControl, {
        key: name,
        label: label,
        min: min,
        max: max,
        value: props.attributes[name],
        onChange: (value) => props.setAttributes({ [name]: value }),
    });

    const text = (name, label) => (props) => el(components.TextControl, {
        key: name,
        label: label,
        value: props.attributes[name] || '',
        onChange: (value) => props.setAttributes({ [name]: value.trim() }),
    });

    const select = (name, label, options) => (props) => el(components.SelectControl, {
        key: name,
        label: label,
        value: props.attributes[name],
        options: options,
        onChange: (value) => props.setAttributes({ [name]: value }),
    });

    const postId = (name, label) => (props) => el(components.TextControl, {
        key: name,
        type: 'number',
        min: 0,
        label: label,
        value: String(props.attributes[name] || 0),
        onChange: (value) => props.setAttributes({ [name]: Math.max(0, parseInt(value, 10) || 0) }),
    });

    const showStats = (props) => el(components.ToggleControl, {
        key: 'show_stats',
        label: t.showStats,
        checked: props.attributes.show_stats !== 'no',
        onChange: (on) => props.setAttributes({ show_stats: on ? 'yes' : 'no' }),
    });

    const controls = {
        'readscope/tour-grid': [number('count', t.count, 1, 24), number('columns', t.columns, 1, 4), text('destination', t.destination), text('activity', t.activity)],
        'readscope/hotel-grid': [number('count', t.count, 1, 24), number('columns', t.columns, 1, 4), text('destination', t.destination)],
        'readscope/search-bar': [],
        'readscope/filter-search': [
            select('type', t.type, [{ label: t.tours, value: 'tour' }, { label: t.hotels, value: 'hotel' }]),
            number('columns', t.columns, 1, 4),
        ],
        'readscope/booking-panel': [
            postId('item_id', t.itemId),
            select('item_type', t.itemType, [{ label: t.tour, value: 'tour' }, { label: t.room, value: 'room' }]),
        ],
        'readscope/booking-lookup': [],
        'readscope/wishlist': [number('columns', t.columns, 1, 4)],
        'readscope/destination-tiles': [number('count', t.count, 1, 24)],
        'readscope/room-grid': [number('count', t.count, 1, 24), number('columns', t.columns, 1, 4), postId('hotel', t.hotelId)],
        'readscope/contact-form': [],
        'readscope/my-bookings': [number('per_page', t.perPage, 1, 50), showStats],
    };

    Object.keys(controls).forEach((name) => {
        blocks.registerBlockType(name, {
            edit: function (props) {
                const blockProps = blockEditor.useBlockProps();
                const fields = controls[name].map((render) => render(props));

                return el(
                    'div',
                    blockProps,
                    fields.length
                        ? el(blockEditor.InspectorControls, null, el(components.PanelBody, { title: t.settings }, fields))
                        : null,
                    // Disabled: a click in the preview selects the block instead of following a link.
                    el(components.Disabled, null, el(ServerSideRender, {
                        block: name,
                        attributes: props.attributes,
                        EmptyResponsePlaceholder: () => el(components.Placeholder, { label: t.empty }),
                    }))
                );
            },
            save: () => null,
        });
    });
}(window.wp && window.wp.blocks, window.wp && window.wp.element, window.wp && window.wp.components, window.wp && window.wp.blockEditor, window.wp && window.wp.serverSideRender, window.readscopeBlocks));
