/* Ticked tickets: one, a range with Shift, or the whole page, and the bar that acts on them. */
(function ($, inbox) {
    'use strict';
    var root = inbox.root, last = null, busy = false;

    /** Every tick box of the list, in the order it is read. */
    function boxes() { return root.find('.mi-card input[name="ids[]"]'); }

    /** Show the bar only while tickets are ticked, with how many. */
    function sync() {
        var all = boxes(), ticked = all.filter(':checked').length, at = $(document.activeElement).closest('.mi-bar');
        root.toggleClass('mi-selecting', ticked > 0).find('[data-mi-ticked]').text(ticked);
        root.find('[data-mi-all]').prop('checked', ticked > 0 && ticked === all.length).prop('indeterminate', ticked > 0 && ticked < all.length);
        all.each(function () { $(this).closest('.mi-card').toggleClass('mi-ticked', this.checked); });
        // One bar takes the other's place, so the keyboard's place moves to the same box in the bar now shown.
        if (at.length && !at.is(':visible')) root.find('[data-mi-all]:visible').focus();
    }

    /** Tick or clear every ticket from the last one touched to this one. */
    function range(from, to, on) {
        var all = boxes(), a = all.index(from), b = all.index(to);
        if (a < 0 || b < 0) return;
        all.slice(Math.min(a, b), Math.max(a, b) + 1).prop('checked', on);
    }
    inbox.select = {
        /** Tick or clear one ticket. */
        toggle: function (card) {
            var box = card.find('input[name="ids[]"]');
            box.prop('checked', !box.prop('checked'));
            last = box[0];
            sync();
        },
        /** Tick the ticket gone from and the one gone to, so holding Shift grows the range. */
        extend: function (from, to) {
            range(from.find('input[name="ids[]"]')[0], to.find('input[name="ids[]"]')[0], true);
            last = to.find('input[name="ids[]"]')[0];
            sync();
        },
        /** Clear all ticks. */
        clear: function () { boxes().prop('checked', false); last = null; sync(); },
        /** How many are ticked. */
        count: function () { return boxes().filter(':checked').length; }
    };

    // Shift selects text on the page in between, which nobody wants here.
    root.on('mousedown', '.mi-pick', function (event) { if (event.shiftKey) event.preventDefault(); });
    root.on('click', 'input[name="ids[]"]', function (event) {
        if (event.shiftKey && last && last.isConnected) range(last, this, this.checked);
        last = this;
        sync();
    });
    // Firefox does not pass a click with Shift from a label to its box, so it is done here for every browser.
    root.on('click', '.mi-pick', function (event) {
        var box = $(this).find('input')[0];
        if (!event.shiftKey || !box || event.target === box) return;
        event.preventDefault();
        box.checked = !box.checked;
        if (last && last.isConnected) range(last, box, box.checked);
        last = box;
        sync();
    });
    root.on('change', '[data-mi-all]', function () {
        boxes().prop('checked', this.checked);
        sync();
    });
    root.on('click', '[data-mi-clear]', function () { inbox.select.clear(); });
    root.on('mi:refreshed', sync);
    // Going back in the browser restores ticks without a change event.
    $(window).on('pageshow', sync);

    // Send the ticked tickets and say what happened to each, by the numbers the list shows.
    root.on('mi:selected', function (_, operation, value) {
        var answer = root.find('[data-mi-answer]'), numbers = {}, ids = [];
        boxes().filter(':checked').each(function () {
            numbers[this.value] = $(this).closest('.mi-card').attr('data-number');
            ids.push(this.value);
        });
        if (busy || !ids.length) return;
        busy = true;
        inbox.post(answer.attr('data-url'), {ids: ids, operation: operation, assignee: value, destination: value}).done(function (result) {
            var lines = answer.find('ul').empty();
            ['done', 'refused', 'failed'].forEach(function (outcome) {
                if (!result[outcome].length) return;
                $('<li>').addClass('mi-answer-' + outcome).append($('<b>').text(inbox.words[outcome === 'failed' ? 'undone' : outcome]), ' ',
                    document.createTextNode(result[outcome].map(function (id) { return '#' + numbers[id]; }).join(', '))).appendTo(lines);
            });
            inbox.select.clear();
            ids.forEach(function (id) { root.trigger('mi:changed', [id]); });
            // All done needs one line that leaves by itself. Anything refused stays until it has been read.
            if (result.refused.length || result.failed.length) answer.removeClass('hidden').find('button').focus();
            else inbox.say(lines.text());
            inbox.refresh();
        }).fail(function () { inbox.fail(); }).always(function () { busy = false; });
    });
    root.on('click', '[data-mi-answered]', function () { root.find('[data-mi-answer]').addClass('hidden'); });
})(jQuery, window.MasterInbox);
