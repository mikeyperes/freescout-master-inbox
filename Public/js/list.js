/* The list of cards: how many chips fit, the attention flag, the dates of the filters, and how close together the cards are. */
(function ($, inbox) {
    'use strict';
    var root = inbox.root;

    /** Count the chips that did not fit on a card's line and name them, so no chip is ever cut in half. */
    function fit() {
        root.find('.mi-card-end').each(function () {
            var chips = this.querySelector('.mi-chips'), plus = this.querySelector('.mi-plus');
            if (!chips || !plus) return;
            var hidden = [];
            // The number itself takes room, so the line is counted again once it is there.
            for (var round = 0; round < 2; round++) {
                hidden = Array.prototype.filter.call(chips.children, function (chip) { return chip.offsetTop - chips.offsetTop > 4; });
                plus.hidden = !hidden.length;
                plus.textContent = '+' + hidden.length;
            }
            plus.title = hidden.map(function (chip) { return chip.title || chip.textContent.trim(); }).join(', ');
        });
    }
    fit();
    root.on('mi:refreshed mi:density', fit);
    if (window.ResizeObserver) new ResizeObserver(fit).observe(root.find('.mi-list')[0]);
    if (document.fonts) document.fonts.ready.then(fit);

    // Hide only this person's attention flag, once the server confirms it.
    root.on('click', '.mi-hide-flag-btn', function () {
        var button = $(this).prop('disabled', true);
        inbox.post(button.attr('data-url'), {}).done(function () {
            inbox.closeMenus();
            inbox.say(inbox.words.hidden);
            inbox.refresh();
        }).fail(function () {
            button.prop('disabled', false);
            inbox.fail('hide');
        });
    });

    // The new density shows at once. The server keeps it for the next visit.
    root.on('click', '[data-mi-density] button', function () {
        var choice = $(this), all = choice.siblings().addBack(), before = all.filter('[aria-pressed="true"]');
        /** Show one density on the list and on its buttons. */
        function show(button) {
            all.attr('aria-pressed', 'false');
            button.attr('aria-pressed', 'true');
            root.removeClass(all.map(function () { return 'mi-density-' + this.value; }).get().join(' ')).addClass('mi-density-' + button.val()).trigger('mi:density');
        }
        show(choice);
        inbox.post(choice.parent().attr('data-mi-density'), {density: choice.val()}).fail(function () {
            show(before);
            inbox.fail('density');
        });
    });

    // Keep both date fields in range while the server checks the dates on its own.
    var first = $('#mi-filter-from'), last = $('#mi-filter-through');
    /** Each calendar can include the other's day. */
    function range() {
        first.attr('max', last.val() || null);
        last.attr('min', first.val() || null);
    }
    first.add(last).on('change', range);
    range();
})(jQuery, window.MasterInbox);
