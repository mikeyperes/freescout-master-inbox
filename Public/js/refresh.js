/* Keep the list current without loading the page: one request at a time, pausing while the tab is hidden or someone is choosing or typing. */
(function ($, inbox) {
    'use strict';
    var root = inbox.root, known = JSON.parse(root.attr('data-since')), running = false, again = false;
    var delay = Number(root.attr('data-interval')) * 1000, timer;

    /** Leave the page alone while someone is typing, choosing from a menu or working on a selection. */
    function paused() {
        return document.hidden || $('.modal.in').length || document.querySelector('.mi-menu:popover-open') || root.find('.mi-card input:checked').length ||
            $(document.activeElement).is('input:not([type="checkbox"]),select,textarea,[contenteditable]');
    }

    /** Put only the changed parts in place, so an unchanged card keeps its focus and whatever another module did to it. */
    function patch(result, own) {
        var parts = result.parts, cards = {}, order = [];
        root.find('[data-ticket]').each(function () {
            order.push(this.getAttribute('data-ticket'));
            cards['r' + order[order.length - 1]] = this;
        });
        var focused = inbox.ticketOf(document.activeElement), inList = $(document.activeElement).closest('.mi-card').length;
        var list = root.find('.mi-cards'), top = list.scrollTop();
        ['title', 'menu', 'bulk', 'frame'].forEach(function (name) {
            if (name in parts) $('[data-mi-part="' + name + '"]').html(parts[name]);
        });
        list = root.find('.mi-cards');
        var current = (parts.order || order).map(String);
        if (parts.order || parts.frame) {
            list.children().detach();
            var stay = current.map(function (id) { return 'r' + id; });
            Object.keys(known).forEach(function (key) { if (/^r/.test(key) && stay.indexOf(key) < 0) delete known[key]; });
        }
        current.forEach(function (id) {
            var key = 'r' + id;
            if (parts.order || parts.frame) list.append(parts[key] || cards[key]);
            else if (parts[key]) $(cards[key]).replaceWith(parts[key]);
        });
        list.scrollTop(top);
        $.extend(known, result.versions);
        root.trigger('mi:refreshed');
        // A replaced card took the keyboard's place with it.
        if (inList && !document.activeElement.closest('.mi-card')) inbox.card(focused).find('.mi-ticket').focus();
    }

    /** Ask once. "own" is a change this person just made, which is shown even while a field has the cursor. */
    function poll(own) {
        if (running) { again = again || own; return; }
        if (!own && paused()) return schedule();
        running = true;
        $.ajax({url: root.attr('data-refresh'), dataType: 'json', headers: {'X-MI-Since': JSON.stringify(known)}})
            .done(function (result) { if (result && (own || !paused())) patch(result, own); })
            .always(function (answer, state) {
                running = false;
                if (again) { again = false; return poll(true); }
                // The inbox was updated under this open page. It loads itself again, but never over text nobody has sent.
                if (state === 'error' && answer.status === 409 && !paused() && !(inbox.unsent && inbox.unsent())) return window.location.reload();
                if (state !== 'error' || [401, 403, 404, 422].indexOf(answer.status) < 0) schedule();
            });
    }
    inbox.refresh = function () { poll(true); };

    /** Wait the set time in a visible tab. A hidden one asks nothing until it is looked at again. */
    function schedule() {
        clearTimeout(timer);
        if (!document.hidden && !running) timer = setTimeout(poll, delay);
    }
    document.addEventListener('visibilitychange', schedule);
    schedule();
})(jQuery, window.MasterInbox);
