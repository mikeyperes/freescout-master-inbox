{{-- Keep the submitted selection stable and use only visible ticket numbers in the result. --}}
(function ($) {
    // A refresh can replace the available targets or insert the bar on an empty list.
    $(document).on('mi:bulk', bindBulk);
    bindBulk();

    // Bind controls once per rendered bar.
    function bindBulk() {
    var busy = false, bar = $('#mi-bulk'), apply = bar.find('[data-mi-apply]'), operation = bar.find('[data-mi-operation]');
    if (!apply.length) return;

    // Require a destination only for actions that need one.
    function sync() {
        var action = operation.val(), target = bar.find('[data-mi-target]').addClass('hidden')
            .filter('[data-mi-target="' + action + '"]').removeClass('hidden');
        apply.prop('disabled', busy || !action || (target.length && !target.find('select').val()));
    }
    bar.on('change', 'select', sync);
    sync();

    // Submit the existing checkbox list and display partial success before refreshing.
    apply.on('click', function () {
        var tickets = {}, ids = [];
        $('#master-inbox input[name="ids[]"]:checked').each(function () {
            tickets[this.value] = $(this).closest('tr').attr('data-number');
            ids.push(this.value);
        });
        var payload = {
            ids: ids, operation: operation.val(), _token: bar.find('[name="_token"]').val(),
            assignee: bar.find('[data-mi-assignee]').val(), destination: bar.find('[data-mi-destination]').val()
        };
        busy = true;
        apply.prop('disabled', true);
        $.post(apply.attr('data-mi-apply'), payload, null, 'json').done(function (result) {
            var answer = bar.find('[data-mi-answer]').removeClass('hidden'), lines = answer.find('ul').empty();
            ['done', 'refused', 'failed'].forEach(function (key) {
                if (result[key].length) {
                    $('<li>').addClass('mi-answer-' + key).append($('<b>').text(apply.attr('data-' + key)), ' ', document.createTextNode(result[key].map(function (id) {
                        return '#' + tickets[id];
                    }).join(', '))).appendTo(lines);
                }
            });
            // The list behind the bar is out of date now, so the only way on is a fresh one.
            bar.addClass('mi-answered');
            $('#master-inbox input[name="ids[]"], #master-inbox [data-mi-all]').prop('disabled', true);
            answer.find('[data-mi-reload]').focus().on('click', function () { window.location.reload(); });
        }).fail(function () {
            showFloatingAlert('error', apply.attr('data-error'), true);
            busy = false;
            sync();
        });
    });
    }
})(jQuery);
