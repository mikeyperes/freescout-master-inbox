{{-- What the list does in the browser: open a row, hide a flag, choose a person, and keep the bulk bar in step with the ticks. --}}
(function ($) {
    var page = $('#master-inbox');

    // A click anywhere on a row opens its ticket. The subject stays a real link for the keyboard and for new tabs.
    page.on('click', 'tr[data-ticket]', function (event) {
        if ($(event.target).closest('a,button,input,select,form,textarea,.mi-cell-select').length || window.getSelection().toString()) return;
        var link = this.querySelector('.mi-ticket');
        if (link) window.location.href = link.href;
    });

    // Hide only this person's attention flag, once the server confirms it.
    page.on('click', '.mi-hide-flag-btn', function () {
        var button = $(this).prop('disabled', true);
        $.ajax({
            url: button.data('url'),
            method: 'POST',
            headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}
        }).done(function () {
            button.closest('tr').removeClass('mi-row-attention').find('.mi-attention-badge').remove();
            button.replaceWith($('<small class="mi-soft">').text('{{ __('Hidden for 5 days') }}'));
        }).fail(function () {
            button.prop('disabled', false);
            showFloatingAlert('error', '{{ __('Unable to hide the flag. Reload the inbox and check your access.') }}', true);
        });
    });

    // Choosing a person under View As applies at once.
    page.on('change', '#mi-as', function () { this.form.submit(); });

    // Show the bulk bar only while tickets are ticked, with how many.
    function syncBulk() {
        var boxes = page.find('.mi-table input[name="ids[]"]'), ticked = boxes.filter(':checked').length;
        $('#mi-bulk').toggleClass('mi-open', ticked > 0).find('[data-mi-ticked]').text(ticked);
        page.toggleClass('mi-selecting', ticked > 0);
        page.find('[data-mi-all]').prop('checked', ticked > 0 && ticked === boxes.length).prop('indeterminate', ticked > 0 && ticked < boxes.length);
    }
    page.on('change', 'input[name="ids[]"]', syncBulk);
    page.on('change', '[data-mi-all]', function () {
        page.find('.mi-table input[name="ids[]"]').prop('checked', this.checked);
        syncBulk();
    });
    page.on('click', '[data-mi-clear]', function () {
        page.find('.mi-table input[name="ids[]"]').prop('checked', false);
        syncBulk();
    });
    // Going back in the browser restores ticks without a change event.
    $(window).on('pageshow', syncBulk);
})(jQuery);
