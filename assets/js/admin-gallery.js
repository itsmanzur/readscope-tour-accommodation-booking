/**
 * Photo gallery box on the tour, hotel and room editor: pick, sort and remove photos.
 */
document.addEventListener('DOMContentLoaded', function () {
    const texts = window.readscopeGalleryTexts || {};

    document.querySelectorAll('.readscope-gallery-field').forEach(function (field) {
        const input = field.querySelector('input[type="hidden"]');
        const list = field.querySelector('.readscope-gallery-field__list');
        let frame = null;

        function store() {
            input.value = Array.from(list.children).map((item) => item.dataset.id).join(',');
        }

        function button(action, icon, label) {
            const el = document.createElement('button');
            el.type = 'button';
            el.dataset.action = action;
            el.setAttribute('aria-label', label);
            el.innerHTML = '<span class="dashicons dashicons-' + icon + '" aria-hidden="true"></span>';
            return el;
        }

        function addTools(item) {
            const tools = document.createElement('div');
            tools.className = 'readscope-gallery-field__tools';
            tools.append(
                button('earlier', 'arrow-left-alt2', texts.earlier || 'Move earlier'),
                button('remove', 'no-alt', texts.remove || 'Remove photo'),
                button('later', 'arrow-right-alt2', texts.later || 'Move later')
            );
            item.append(tools);
        }

        Array.from(list.children).forEach(addTools);

        list.addEventListener('click', function (e) {
            const tool = e.target.closest('button[data-action]');
            if (!tool) return;

            const item = tool.closest('li');
            if (tool.dataset.action === 'remove') {
                const next = item.nextElementSibling || item.previousElementSibling;
                item.remove();
                (next ? next.querySelector('button[data-action="remove"]') : field.querySelector('.readscope-gallery-field__add')).focus();
            } else if (tool.dataset.action === 'earlier' && item.previousElementSibling) {
                item.previousElementSibling.before(item);
                tool.focus();
            } else if (tool.dataset.action === 'later' && item.nextElementSibling) {
                item.nextElementSibling.after(item);
                tool.focus();
            }
            store();
        });

        if (window.jQuery && window.jQuery.fn.sortable) {
            window.jQuery(list).sortable({ items: 'li', cancel: 'button', tolerance: 'pointer', update: store });
        }

        field.querySelector('.readscope-gallery-field__add').addEventListener('click', function () {
            if (!frame) {
                frame = window.wp.media({
                    title: texts.title || 'Choose photos',
                    button: { text: texts.use || 'Add to gallery' },
                    library: { type: 'image' },
                    multiple: 'add',
                });
                frame.on('select', function () {
                    const known = input.value.split(',');
                    frame.state().get('selection').toJSON().forEach(function (photo) {
                        if (known.includes(String(photo.id))) return;

                        const item = document.createElement('li');
                        const img = document.createElement('img');
                        item.dataset.id = photo.id;
                        img.src = (photo.sizes && photo.sizes.thumbnail ? photo.sizes.thumbnail : photo).url;
                        img.alt = photo.alt || '';
                        item.append(img);
                        addTools(item);
                        list.append(item);
                    });
                    store();
                });
                frame.on('open', function () {
                    frame.state().get('selection').reset();
                });
            }
            frame.open();
        });
    });
});
