/* The keyboard. Each key does what the icon beside it does, on the chosen card or on the ticked ones. No key sends a message. */
(function ($, inbox) {
    'use strict';
    var root = inbox.root, chosen = null;

    /** Leave typing, open menus and dialogs, and every other shortcut alone. */
    function taken(event) {
        var at = event.target;
        if (event.defaultPrevented || event.isComposing || event.ctrlKey || event.altKey || event.metaKey || !event.key) return true;
        // The key may come from the ticket's own page in the pane, whose menus and dialogs count too.
        if (at.isContentEditable || $('.modal.in,.dropdown.open').length || document.querySelector('.mi-menu:popover-open')) return true;
        if (at.ownerDocument !== document && at.ownerDocument.querySelector('.modal.in,.dropdown.open,.btn-group.open,.featherlight')) return true;
        if ($(at).closest('textarea,select,input:not([type="checkbox"]),[contenteditable],[role="textbox"],[role="combobox"],.note-editable').length) return true;
        // A button or link keeps the keys that press it.
        return event.key === ' ' || (event.key === 'Enter' && !!at.closest('a,button,summary,input'));
    }

    /** The chosen card: the one the keys last moved to, else the one with the focus, else the one being read. */
    function current() {
        var focused = $(document.activeElement).closest('.mi-card');
        if (focused.length) chosen = focused.attr('data-ticket');
        var card = inbox.card(chosen);
        return card.length || !inbox.shown ? card : inbox.card(inbox.shown());
    }

    /** Mark the chosen card and bring it into view. */
    function choose(card) {
        chosen = card.attr('data-ticket');
        show();
        card.attr('tabindex', '-1').focus();
        card[0].scrollIntoView({block: 'nearest'});
    }
    /** Mark it again after the list was redrawn. */
    function show() {
        root.find('.mi-current').removeClass('mi-current');
        inbox.card(chosen).addClass('mi-current');
    }
    root.on('mi:refreshed', show);

    /** Go to the next or previous card. With Shift the cards passed are ticked. */
    function move(by, shift) {
        var cards = root.find('.mi-card'), card = current();
        if (!cards.length) return;
        var at = card.length ? cards.index(card) + by : (by > 0 ? 0 : cards.length - 1);
        var next = cards.eq(Math.max(0, Math.min(at, cards.length - 1)));
        if (shift && inbox.select) inbox.select.extend(card.length ? card : next, next);
        choose(next);
        if (!shift && inbox.shown && inbox.shown() && !inbox.oneColumn()) inbox.follow(chosen);
    }

    /** Answer or forward in the pane, or on the ticket's own page where the pane is switched off. A note has no way in from there. */
    function answer(card, mode) {
        var ticket = card.attr('data-ticket');
        if (inbox.open) {
            return inbox.open(ticket, mode);
        }
        if (mode !== 'note') go(card, mode);
    }
    /** Open the ticket's own page, with its reply or forward box open when asked for. */
    function go(card, compose) {
        var link = new URL(card.find('.mi-ticket')[0].href);
        if (compose) link.hash = 'mi-' + compose;
        window.location.assign(link.href);
    }

    /** Keys that act on tickets, by the name of the action. */
    var DO = {m: 'mine', e: 'close', c: 'close', '!': 'spam'}, PICK = {a: 'assign', v: 'move', b: 'snooze'};

    /** Do what one key stands for. js/ticket.js hands on the keys pressed inside the ticket's page. */
    inbox.key = function (event) {
        if (taken(event)) return;
        // A key pressed in the open ticket is meant for that ticket.
        var inside = event.target.ownerDocument !== document;
        if (inside) chosen = inbox.shown();
        var key = event.key.length === 1 ? event.key.toLowerCase() : event.key, card = current(), several = inbox.select && inbox.select.count() > 0;
        if (event.repeat && key !== 'j' && key !== 'k') return;
        if (key === '?') $('#mi-keys').modal('show');
        else if (key === '/') $('#mi-search').focus().select();
        else if (key === 'j' || key === 'k') move(key === 'j' ? 1 : -1, event.shiftKey);
        else if (key === 'Escape' && several) inbox.select.clear();
        else if ((key === 'u' || key === 'Escape') && inbox.shown && inbox.shown()) inbox.leave();
        else if (key === 'Enter' && card.length) { if (inbox.open) inbox.open(card.attr('data-ticket')); else if (!inbox.readonly) go(card); else return; }
        else if (inbox.readonly) return;
        // A ticket opened by a link may stand on no card.
        else if (inside && 'rnf'.indexOf(key) >= 0) inbox.open(chosen, {r: 'reply', n: 'note', f: 'forward'}[key]);
        else if (several && (key in DO || (key in PICK && key !== 'b'))) {
            // The bar's own icon does the work, so the keyboard can never do more than the pointer.
            var name = DO[key] || PICK[key], icon = root.find('#mi-bulk').find('[data-mi-do="' + name + '"],[data-mi-pick="' + name + '"]');
            if (!icon.length) return;
            icon[0].click();
        }
        else if (!card.length || several) { if (key === 'x' && card.length && inbox.select) inbox.select.toggle(card); else return; }
        else if (key === 'x' && inbox.select) inbox.select.toggle(card);
        else if (key === 'o') go(card);
        else if (key === 'r' || key === 'n' || key === 'f') answer(card, {r: 'reply', n: 'note', f: 'forward'}[key]);
        else if (key in DO && inbox.can(DO[key])) inbox.act(DO[key], card.attr('data-ticket'));
        else if (key in PICK && inbox.can(PICK[key])) inbox.pick(PICK[key], card.attr('data-ticket'), card.find('.mi-acts > .mi-ib').last()[0]);
        else return;
        event.preventDefault();
    };
    document.addEventListener('keydown', inbox.key);
})(jQuery, window.MasterInbox);
