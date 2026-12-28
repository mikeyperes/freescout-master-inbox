{{-- Only an explicit click on Send reply submits a customer message. --}}
(function ($) {
    var root = $('#master-inbox'), panel = $('#mi-preview'), side = panel.parent(), pending, busy = false, shown = null;
    var standalone = side.children().length === 1;

    // The row of the ticket shown here, found by its ID because a refresh can replace the row.
    function row(ticket) {
        return root.find('tr[data-ticket]').filter(function () { return ticket !== null && this.getAttribute('data-ticket') === ticket; });
    }

    // Keep the open ticket marked in the list.
    function mark() {
        root.find('.mi-row-open').removeClass('mi-row-open');
        row(shown).addClass('mi-row-open');
    }
    root.on('mi:refreshed', mark);

    // One sentence with a way out, for a ticket that is loading or could not load: on a phone the panel covers the page.
    function say(text) {
        panel.empty().append($('<p class="mi-peek-say">').text(text),
            $('<button type="button" class="btn btn-default btn-sm" data-mi-dismiss>').text(panel.attr('data-close')));
    }

    // Leave other registered panels in place.
    function hide() {
        if (busy || (panel.find('textarea').val() && !window.confirm(panel.attr('data-discard')))) return false;
        if (pending) pending.abort();
        panel.empty();
        shown = null;
        mark();
        root.removeClass('mi-previewing');
        if (standalone) {
            side.addClass('hidden');
            root.find('.mi-body').removeClass('mi-with-panel');
        }
        return true;
    }
    hide();
    // Closing returns to the ticket it was opened from.
    panel.on('click', '[data-mi-dismiss]', function () {
        var ticket = shown;
        if (hide()) row(ticket).find('[data-mi-preview]').focus();
    });
    root.on('click', '[data-mi-preview]', function (_, compose) {
        if (!hide()) return;
        shown = $(this).closest('tr').attr('data-ticket');
        mark();
        side.removeClass('hidden');
        root.addClass('mi-previewing').find('.mi-body').addClass('mi-with-panel');
        // A theme that fixes a bar to the top of the window leaves room for it above the page. The panel stays below that bar.
        side[0].style.setProperty('--_top', $('#app').css('padding-top') || '0px');
        say(panel.attr('data-loading'));
        pending = $.get($(this).attr('data-mi-preview')).done(function (html) {
            panel.html(html);
            if (compose) panel.find('textarea').focus();
            else panel[0].scrollIntoView({block:'nearest'});
        }).fail(function (_, reason) {
            if (reason !== 'abort') say(panel.attr('data-error'));
        });
    });
    panel.on('click', '[data-mi-older]', function () {
        var button = $(this).prop('disabled', true);
        $.get(button.attr('data-mi-older')).done(function (html) {
            button.replaceWith(html);
        }).fail(function () { button.prop('disabled', false); });
    });
    panel.on('submit', 'form', function (event) { event.preventDefault(); });
    panel.on('click', '[data-mi-do]', function () {
        if (busy) return;
        var form = $(this).closest('form'), operation = $(this).attr('data-mi-do');
        var message = operation === 'reply' || operation === 'note';
        if (message && !form.find('textarea').val().trim()) return form.find('textarea').focus();
        if (!message && form.find('textarea').val() && !window.confirm(panel.attr('data-discard'))) return;
        var data = form.find('input,select').serializeArray();
        data.push({name:'operation', value:operation});
        if (message) data.push({name:'body', value:form.find('textarea').val()});
        if (operation === 'reply') data.push({name:'send', value:'yes'});
        busy = true;
        form.find('button,textarea').prop('disabled', true);
        $.post(form.attr('action'), data, null, 'json').done(function () {
            window.location.reload();
        }).fail(function () {
            form.find('[role="alert"]').removeClass('hidden');
            form.find('button,textarea').prop('disabled', false);
            busy = false;
        });
    });
})(jQuery);
