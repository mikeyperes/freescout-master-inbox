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
            var lines = [];
            ['done', 'refused', 'failed'].forEach(function (key) {
                if (result[key].length) {
                    lines.push(apply.attr('data-' + key) + ': ' + result[key].map(function (id) {
                        return '#' + tickets[id];
                    }).join(', '));
                }
            });
            window.alert(lines.join('\n'));
            window.location.reload();
        }).fail(function () {
            window.alert(apply.attr('data-error'));
            busy = false;
            sync();
        });
    });
    }
})(jQuery);
