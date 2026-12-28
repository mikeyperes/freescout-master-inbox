{{-- One page at a time, pausing while hidden, selecting or editing. --}}
(function ($) {
    var root = $('#master-inbox'), known = JSON.parse(root.attr('data-since')), running = false;
    var delay = Number(root.attr('data-interval')) * 1000, timer;

    // Keep the DOM intact while someone is typing or acting on a selection.
    function paused() {
        return document.hidden || $('.modal.in').length || root.find('input:checked, .mi-snooze span:not(.hidden)').length ||
            $(document.activeElement).is('input,select,textarea,[contenteditable]');
    }

    // Preserve unchanged row nodes, including their focus and extension controls.
    function patch(result) {
        var p = result.parts, rows = {}, order = [];
        root.find('tr[data-ticket]').each(function () {
            order.push(this.getAttribute('data-ticket'));
            rows['r' + order[order.length - 1]] = this;
        });
        if ('title' in p) root.find('.mi-title').replaceWith(p.title);
        if ('menu' in p) $('.mi-folders').replaceWith(p.menu);
        if ('bulk' in p) {
            root.find('#mi-bulk').remove();
            root.find('.mi-body').before(p.bulk);
            $(document).trigger('mi:bulk');
        }
        if (p.frame) root.find('.mi-list').replaceWith(p.frame);
        var body = root.find('.mi-table tbody'), current = p.order || order;
        if (p.order || p.frame) {
            body.children().detach();
            var keep = current.map(function (id) { return 'r' + id; });
            Object.keys(known).forEach(function (key) { if (/^r/.test(key) && keep.indexOf(key) < 0) delete known[key]; });
        }
        current.forEach(function (id) {
            var key = 'r' + id;
            if (p.order || p.frame) body.append(p[key] || rows[key]);
            else if (p[key]) $(rows[key]).replaceWith(p[key]);
        });
        $.extend(known, result.versions);
        root.trigger('mi:refreshed');
    }

    // Never overlap requests and never open a ticket to refresh its viewer indicator.
    function poll() {
        if (running || document.hidden) return;
        if (paused()) return schedule();
        running = true;
        $.ajax({url: root.attr('data-refresh'), dataType: 'json', headers: {'X-MI-Since': JSON.stringify(known)}})
            .done(function (result) { if (result && !paused()) patch(result); })
            .always(function (_, state, response) {
                running = false;
                if (state !== 'error' || ![401,403,404,422].includes(_.status)) schedule();
            });
    }

    // Stop the timer in a hidden tab, resuming only after the configured minimum.
    function schedule() {
        clearTimeout(timer);
        if (!document.hidden && !running) timer = setTimeout(poll, delay);
    }
    document.addEventListener('visibilitychange', schedule);
    schedule();
})(jQuery);
