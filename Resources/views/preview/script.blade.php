{{-- Only an explicit click on Send reply submits a customer message. --}}
(function ($) {
    var root = $('#master-inbox'), panel = $('#mi-preview'), side = panel.parent(), pending, busy = false;
    var standalone = side.children().length === 1;

    // Leave other registered panels in place.
    function hide() {
        if (busy || (panel.find('textarea').val() && !window.confirm(panel.attr('data-discard')))) return false;
        if (pending) pending.abort();
        panel.empty();
        if (standalone) {
            side.addClass('hidden');
            root.find('.mi-body').removeClass('mi-with-panel');
        }
        return true;
    }
    hide();
    panel.on('click', '[data-mi-dismiss]', hide);
    root.on('click', '[data-mi-preview]', function (_, compose) {
        if (!hide()) return;
        side.removeClass('hidden');
        root.find('.mi-body').addClass('mi-with-panel');
        pending = $.get($(this).attr('data-mi-preview')).done(function (html) {
            panel.html(html);
            if (compose) panel.find('textarea').focus();
            else panel[0].scrollIntoView({block:'nearest'});
        }).fail(function (_, reason) {
            if (reason !== 'abort') panel.text(panel.attr('data-error'));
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
