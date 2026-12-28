{{-- Shortcuts invoke the same links and buttons as a pointer. --}}
(function ($) {
    var root = $('#master-inbox'), help = $('#mi-keys'), selected = null, busy = false;
    if (help.attr('data-enabled') !== '1') return;

    // Never intercept typing, assistive widgets, composition or another shortcut.
    function editable(event) {
        return event.defaultPrevented || event.repeat || event.isComposing || event.ctrlKey || event.altKey || event.metaKey ||
            event.target.isContentEditable || $(event.target).closest('input,textarea,select,button,[contenteditable],[role="textbox"],[role="combobox"],[role="searchbox"],.note-editable').length ||
            $('.modal.in,.dropdown.open').length || root.find('input:checked').length;
    }

    // Carry selection by ticket identity, never by a row position that can change.
    function current() {
        return root.find('tr[data-ticket]').filter(function () { return this.getAttribute('data-ticket') === selected; });
    }

    // Keep the keyboard target and its actions visible after a delta refresh.
    function highlight() {
        root.find('tr[data-ticket]').removeClass('active').find('[data-mi-quick]').addClass('hidden');
        var row = current().addClass('active');
        if (!row.length) selected = null;
        row.find('[data-mi-quick]').removeClass('hidden');
        return row;
    }
    root.on('mi:refreshed', highlight);
    root.on('click', '[data-mi-key]', function () {
        if (busy || root.attr('data-readonly') === '1') return;
        busy = true;
        $.post($(this).parent().attr('data-mi-quick'), {
            operation: $(this).attr('data-mi-key'), _token: help.find('[name="_token"]').val()
        }, null, 'json').done(function () { window.location.reload(); }).fail(function () {
            busy = false;
            showFloatingAlert('error', help.attr('data-error'), true);
        });
    });

    // Only navigation may choose a new target. No key sends a message.
    document.addEventListener('keydown', function (event) {
        if (busy || editable(event) || !event.key) return;
        var key = event.key.toLowerCase(), rows = root.find('tr[data-ticket]'), row = current();
        if (key === '?') help.modal('show');
        else if (key === '/') root.find('#mi-search').focus();
        else if ((key === 'j' || key === 'k') && rows.length) {
            var index = row.length ? rows.index(row) + (key === 'j' ? 1 : -1) : (key === 'j' ? 0 : rows.length - 1);
            selected = rows.eq(Math.max(0, Math.min(index, rows.length - 1))).attr('data-ticket');
            row = highlight();
            row.attr('tabindex', '-1').focus();
            row[0].scrollIntoView({block:'nearest'});
        } else if (!row.length || root.attr('data-readonly') === '1') return;
        else if (key === 'o') row.find('.mi-ticket')[0].click();
        else if (key === 'm' || key === 'c') row.find('[data-mi-key="' + (key === 'm' ? 'mine' : 'close') + '"]').trigger('click');
        else if (key === 'r') {
            var preview = row.find('[data-mi-preview]');
            if (preview.length) preview.trigger('click', [true]);
            else {
                var link = new URL(row.find('.mi-ticket')[0].href);
                link.searchParams.set('mi_compose', '1');
                window.location.assign(link.href);
            }
        } else return;
        event.preventDefault();
    });
})(jQuery);
