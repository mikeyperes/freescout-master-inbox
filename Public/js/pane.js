/* The reading pane: open a ticket beside the list, keep unsent text, answer, and go to the next one. Only a click on "Send reply" submits a customer message. */
(function ($, inbox) {
    'use strict';
    var root = inbox.root, pane = $('#mi-preview'), idle = pane.find('.mi-idle'), peek = pane.find('[data-mi-peek]');
    var shown = null, pending = null, busy = false, drafts = {}, wait;

    /** The list card of the open ticket, marked so it can be found again. */
    function mark() {
        root.find('.mi-open-card').removeClass('mi-open-card').find('.mi-ticket').removeAttr('aria-current');
        if (shown) inbox.card(shown).addClass('mi-open-card').find('.mi-ticket').attr('aria-current', 'true');
    }

    /** Keep what was typed for this ticket, so leaving it never loses an answer. */
    function keep() {
        var form = peek.find('.mi-write'), text = form.find('textarea').val();
        if (!shown || !form.length) return;
        if (text && text.trim()) drafts[shown] = {text: text, mode: form.attr('data-mode')};
        else delete drafts[shown];
    }

    /** One sentence with a way back, for a ticket that is loading or could not load. */
    function say(text) {
        peek.empty().append($('<div class="mi-say">').append($('<p role="status">').text(text),
            $('<button type="button" class="btn btn-default btn-sm" data-mi-dismiss>').text(pane.attr('data-back'))));
    }

    /** Remember the open ticket in the address, so a reload or a shared window shows it again. With "step" the list stays behind it for the browser's own back button. */
    function address(ticket, step) {
        var url = location.pathname + location.search + (ticket ? '#ticket-' + ticket : '');
        history[step ? 'pushState' : 'replaceState']({stepped: step || !!(ticket && history.state && history.state.stepped)}, '', url);
    }

    /** Fetch and show one ticket. "then" says what to do once it is there: "reply" or "note" puts the cursor in the answer box. */
    function load(ticket, then) {
        var card = inbox.card(ticket), url = card.attr('data-mi-preview') || peek.attr('data-url');
        if (!url) return;
        if (pending) pending.abort();
        var again = shown === ticket && peek.children('.mi-open').length, top = again ? peek.find('.mi-messages').scrollTop() : 0;
        keep();
        shown = ticket;
        mark();
        idle.prop('hidden', true);
        peek.prop('hidden', false).attr('data-url', url);
        root.addClass('mi-reading');
        if (!again) say(pane.attr('data-loading'));
        pending = $.get(url).done(function (html) {
            peek.html(html);
            peek.find('.mi-messages').scrollTop(top);
            var draft = drafts[ticket];
            if (draft) write(draft.mode, draft.text, false);
            if (then === 'reply' || then === 'note') write(then, null, true);
            else if (!again && inbox.oneColumn()) peek.find('[data-mi-dismiss]').focus();
        }).fail(function (_, reason) {
            if (reason !== 'abort') say(pane.attr('data-error'));
        });
    }

    /** Open a ticket in the pane. */
    inbox.open = function (ticket, then) {
        address(ticket, inbox.oneColumn() && !root.hasClass('mi-reading'));
        load(String(ticket), then);
    };

    /** Empty the pane and go back to the ticket's card. */
    function close(focus) {
        if (!shown) return;
        var ticket = shown;
        keep();
        if (pending) pending.abort();
        shown = null;
        peek.empty().prop('hidden', true);
        idle.prop('hidden', false);
        root.removeClass('mi-reading');
        mark();
        if (focus) inbox.card(ticket).find('.mi-ticket').focus();
    }
    inbox.leave = function () {
        // Going back one step closes it too (popstate below), and leaves no second copy of the list to go back through.
        if (history.state && history.state.stepped) return history.back();
        address(null, false);
        close(true);
    };
    inbox.shown = function () { return shown; };
    /** Whether any answer is written and not sent. */
    inbox.unsent = function () { keep(); return Object.keys(drafts).length > 0; };

    /** Open the box for a reply or a note, with the text it should hold. */
    function write(mode, text, focus) {
        var form = peek.find('.mi-write'), field = form.find('textarea');
        if (!form.length) return;
        if (!form.find('[data-mi-write="' + mode + '"]').length) mode = 'note';
        form.attr('data-mode', mode).addClass('mi-writing');
        form.find('[data-mi-write]').each(function () { this.setAttribute('aria-pressed', String(this.getAttribute('data-mi-write') === mode)); });
        field.attr('placeholder', field.attr('data-' + mode));
        if (text !== null) field.val(text);
        if (focus) field.focus();
    }
    inbox.write = write;

    // A click anywhere on a card opens the ticket here. The subject stays a real link for new tabs and other windows.
    root.on('click', '.mi-card', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || window.getSelection().toString()) return;
        if ($(event.target).closest('.mi-pick:has(input),.mi-acts,.mi-menu,.mi-place').length) return;
        event.preventDefault();
        inbox.open(this.getAttribute('data-ticket'));
    });
    pane.on('click', '[data-mi-dismiss]', function () { inbox.leave(); });
    pane.on('click', '[data-mi-again]', function () { load(shown); });
    pane.on('click', '[data-mi-step]', function () { step(Number(this.getAttribute('data-mi-step'))); });
    pane.on('click', '[data-mi-write]', function () { write(this.getAttribute('data-mi-write'), null, true); });
    pane.on('focus', 'textarea', function () { write(peek.find('.mi-write').attr('data-mode'), null, false); });
    pane.on('click', '[data-mi-cancel]', function () {
        peek.find('.mi-write').removeClass('mi-writing').find('textarea').val('');
        delete drafts[shown];
        peek.find('.mi-messages').focus();
    });

    /** Show the ticket above or below the open one. */
    function step(by) {
        var cards = root.find('.mi-card'), next = cards.eq(Math.max(0, cards.index(inbox.card(shown)) + by));
        if (next.length && next.attr('data-ticket') !== shown) {
            address(next.attr('data-ticket'), false);
            load(next.attr('data-ticket'));
        }
    }

    /** Follow the keyboard through the list without asking the server for every card passed on the way. */
    inbox.follow = function (ticket) {
        clearTimeout(wait);
        wait = setTimeout(function () { if (shown && shown !== ticket) { address(ticket, false); load(ticket); } }, 180);
    };

    pane.on('click', '[data-mi-older]', function () {
        var button = $(this).prop('disabled', true);
        $.get(button.attr('data-mi-older')).done(function (html) { button.replaceWith(html); }).fail(function () { button.prop('disabled', false); });
    });
    pane.on('submit', '.mi-write', function (event) { event.preventDefault(); });
    pane.on('click', '[data-mi-say]', function () {
        var form = $(this).closest('form'), operation = this.getAttribute('data-mi-say'), field = form.find('textarea'), ticket = shown;
        if (busy) return;
        if (!field.val().trim()) return field.focus();
        var data = {operation: operation, revision: form.find('[name="revision"]').val(), body: field.val()};
        if (operation === 'reply') data.send = 'yes';
        busy = true;
        form.find('button,textarea').prop('disabled', true);
        form.find('[role="alert"]').addClass('hidden');
        inbox.post(form.attr('action'), data).done(function () {
            delete drafts[ticket];
            field.val('');
            if (shown === ticket) load(ticket);
            inbox.refresh();
        }).fail(function () {
            form.find('[role="alert"]').removeClass('hidden');
        }).always(function () {
            form.find('button,textarea').prop('disabled', false);
            busy = false;
        });
    });

    // The open ticket is fetched again after a change made here. One made elsewhere only offers it, so nothing moves while someone reads.
    root.on('mi:changed', function (_, ticket) { if (String(ticket) === shown) load(shown); });
    root.on('mi:refreshed', function () {
        mark();
        var card = shown ? inbox.card(shown) : $(), open = peek.children('.mi-open');
        if (card.length && open.length && card.attr('data-stamp') !== open.attr('data-stamp')) peek.find('[data-mi-again]').removeClass('hidden');
    });

    /** The ticket named in the address. */
    function named() { return (/^#ticket-([1-9][0-9]{0,9})$/.exec(location.hash) || [])[1]; }
    window.addEventListener('popstate', function () {
        var ticket = named();
        if (ticket && inbox.card(ticket).length) load(ticket);
        else close(true);
    });
    // Text of a ticket that is no longer open would be lost with the page.
    window.addEventListener('beforeunload', function (event) {
        if (inbox.unsent()) event.preventDefault();
    });
    if (named() && inbox.card(named()).length) load(named());
})(jQuery, window.MasterInbox);
