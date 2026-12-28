{{-- Submit only the selected ticket and reload after the state change. --}}
(function ($) {
    $('#master-inbox').on('click', '[data-mi-snooze]', function () {
        $(this).siblings('span').toggleClass('hidden').find('input').focus();
    }).on('submit', '.mi-snooze', function (event) {
        event.preventDefault();
        var form = $(this);
        $.post(form.attr('action'), form.serialize(), null, 'json').done(function () {
            window.location.reload();
        }).fail(function () { showFloatingAlert('error', form.attr('data-error'), true); });
    });
})(jQuery);
