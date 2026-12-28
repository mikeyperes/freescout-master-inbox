{{-- Submit the fields as currently displayed, including edits made since the last search. --}}
(function ($) {
    var dialog = $('#mi-view-dialog'), form = dialog.find('form'), toolbar = $('#master-inbox .mi-toolbar');

    // Name what will be kept from the same fields that are submitted, so the list is never out of date.
    dialog.on('show.bs.modal', function () {
        var kept = dialog.find('[data-mi-kept]');
        kept.find('.mi-kept-field').remove();
        toolbar.find('.form-control').each(function () {
            if (!this.value) return;
            var value = $(this).is('select') ? $(this).find('option:selected').text() : this.value;
            $('<li class="mi-kept-field">').append(
                $('<span>').text(this.id === 'mi-search' ? '{{ __('Search') }}' : toolbar.find('label[for="' + this.id + '"]').text()), ' ', $('<b>').text(value)
            ).appendTo(kept);
        });
    });

    // Focus the label field only after Bootstrap has shown the dialog.
    dialog.on('shown.bs.modal', function () {
        form.find('[name="name"]').focus();
    });

    // Keep failed requests in the dialog so the user can correct the input.
    form.on('submit', function (event) {
        event.preventDefault();
        var fields = form.serializeArray(), save = form.find('[type="submit"]');
        if (form.find('[name="name"]').length) {
            fields = fields.concat(toolbar.serializeArray());
        }
        save.prop('disabled', true);
        $.post(form.attr('action'), fields, null, 'json').done(function (result) {
            window.location.assign(result.url);
        }).fail(function () {
            form.find('[role="alert"]').removeClass('hidden');
            save.prop('disabled', false);
        });
    });
})(jQuery);
