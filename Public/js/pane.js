/* The reading pane: shows FreeScout's own ticket page beside the list, one frame for each open ticket, and goes to the next one.
   js/ticket.js runs in that page. A frame leaves only after FreeScout has saved what was written in it. */
(function ($, inbox) {
    'use strict';
    var root = inbox.root, pane = $('#mi-preview'), idle = pane.find('.mi-idle'), peek = pane.find('[data-mi-peek]');
    var frames = {}, shown = null, wish = {}, wait, leaving;

    /** The list card of the open ticket, marked so it can be found again. */
    function mark() {
        root.find('.mi-open-card').removeClass('mi-open-card').find('.mi-ticket').removeAttr('aria-current');
        if (shown) inbox.card(shown).addClass('mi-open-card').find('.mi-ticket').attr('aria-current', 'true');
    }

    /** The ticket page in a frame, once it is there. */
    function page(frame) {
        try { return (frame && frame.contentWindow && frame.contentWindow.MasterInboxTicket) || null; } catch (foreign) { return null; }
    }
    /** The open ticket's page. */
    function current() { return page(frames[shown]); }

    /** One sentence in place of the ticket: it is loading, or it could not be shown. */
    function say(text, back) {
        peek.find('.mi-say').remove();
        if (!text) return;
        var words = $('<div class="mi-say">').append($('<p role="status">').text(text)).appendTo(peek);
        if (back) $('<button type="button" class="btn btn-default btn-sm" data-mi-dismiss>').text(pane.attr('data-back')).appendTo(words);
    }

    /** Remember the open ticket in the address, so a reload or a shared window shows it again. With "step" the list stays behind it for the browser's own back button. */
    function address(ticket, step) {
        var url = location.pathname + location.search + (ticket ? '#ticket-' + ticket : '');
        history[step ? 'pushState' : 'replaceState']({stepped: step || !!(ticket && history.state && history.state.stepped)}, '', url);
    }

    /** Take a ticket out of sight. Its page is let go once everything in it is saved; one that cannot save stays, and opens again as it was. */
    function aside(ticket) {
        var frame = frames[ticket], open = page(frame);
        if (!frame) return;
        /** Let the page go, unless the ticket was opened again meanwhile. */
        function drop() {
            if (shown === ticket || frames[ticket] !== frame) return;
            delete frames[ticket];
            $(frame).remove();
        }
        $(frame).addClass('mi-frame-off').attr('tabindex', '-1');
        if (!open) return drop();
        if (!open.dirty()) return drop();
        open.save().done(drop).fail(function () {
            if (shown !== ticket) showFloatingAlert('error', inbox.words.unsaved + ' #' + (inbox.card(ticket).attr('data-number') || ticket), true);
        });
    }

    /** Show one ticket. "ask" says what to do once it is there: write "reply", "note" or "forward", or put the keyboard into it. */
    function load(ticket, ask, url) {
        ticket = String(ticket);
        wish = ask || {};
        var before = shown;
        shown = ticket;
        if (before && before !== ticket) aside(before);
        mark();
        idle.prop('hidden', true);
        peek.prop('hidden', false).attr('data-mi-open', ticket).removeAttr('data-assignable');
        root.addClass('mi-reading');
        if (frames[ticket] && !url) return page(frames[ticket]) ? arrive(ticket) : say(pane.attr('data-loading'));
        say(pane.attr('data-loading'));
        if (frames[ticket]) $(frames[ticket]).remove();
        frames[ticket] = $('<iframe class="mi-frame mi-frame-off">').attr('title', pane.attr('data-name'))
            .attr('src', url || inbox.card(ticket).attr('data-mi-preview') || root.attr('data-ticket-url').replace('TICKET', ticket))
            .on('load', function () { landed(this); }).appendTo(peek)[0];
    }

    /** Show the page of the open ticket and do what was asked for. */
    function arrive(ticket) {
        var open = page(frames[ticket]), ask = wish;
        wish = {};
        say('');
        $(frames[ticket]).removeClass('mi-frame-off').removeAttr('tabindex');
        peek.attr('data-assignable', open.assignable);
        if (ask.write) open.write(ask.write);
        else if (ask.focus) frames[ticket].contentWindow.focus();
    }

    /** A ticket page says it is ready. FreeScout may have led on to another ticket, as after a merge. */
    inbox.arrived = function (win) {
        var from = Object.keys(frames).filter(function (key) { return frames[key].contentWindow === win; })[0], ticket = page(frames[from]).ticket;
        if (from !== ticket) {
            if (frames[ticket]) $(frames[ticket]).remove();
            frames[ticket] = frames[from];
            delete frames[from];
            if (shown === from) {
                shown = ticket;
                peek.attr('data-mi-open', ticket);
                address(ticket, false);
                mark();
            }
        }
        if (shown === ticket) arrive(ticket);
    };

    /** A page that is no ticket came into a frame: signed out, an error, or a page of the help desk that has no place here. */
    function landed(frame) {
        var ticket = Object.keys(frames).filter(function (key) { return frames[key] === frame; })[0], place, path;
        try { place = frame.contentWindow.location; path = place.pathname; } catch (foreign) { path = ''; }
        if (!ticket || page(frame) || (place && place.href === 'about:blank')) return;
        // The whole window asks for the sign-in, and comes back to the inbox.
        if (/\/login$/.test(path)) return window.location.reload();
        var error = !/\/(mailbox|master-inbox)(\/|$)/.test(path);
        delete frames[ticket];
        $(frame).remove();
        if (ticket !== shown) return;
        if (error) return say(pane.attr('data-error'), true);
        inbox.left();
        inbox.refresh();
    }

    /** Open a ticket in the pane, from the list or by its ID alone. "then" opens an answer in it. */
    inbox.open = function (ticket, then) {
        address(ticket, inbox.oneColumn() && !root.hasClass('mi-reading'));
        load(ticket, then ? {write: then} : {focus: true});
    };
    /** Read the open ticket again after a change made from the list. While something is being written it is only offered. */
    function again() {
        var open = current();
        if (!open) return;
        open.own = true;
        if (open.writing() || open.dirty()) open.news();
        else open.again();
    }

    /** Empty the pane and go back to the ticket's card. */
    function close(focus) {
        clearTimeout(leaving);
        if (!shown) return;
        var ticket = shown;
        shown = null;
        aside(ticket);
        say('');
        peek.prop('hidden', true).removeAttr('data-mi-open data-assignable');
        idle.prop('hidden', false);
        root.removeClass('mi-reading');
        mark();
        if (focus) inbox.card(ticket).find('.mi-ticket').focus();
    }
    inbox.leave = function () {
        // Going back one step closes it too (popstate below), and leaves no second copy of the list to go back through.
        /** Go back without the browser's history. */
        function directly() {
            address(null, false);
            close(true);
        }
        if (!history.state || !history.state.stepped) return directly();
        history.back();
        // A step that something in the ticket took on its own would be gone back first, and the ticket would stay.
        leaving = setTimeout(directly, 400);
    };
    inbox.shown = function () { return shown; };
    /** Whether any answer is written and not saved. */
    inbox.unsent = function () { return Object.keys(frames).some(function (key) { var open = page(frames[key]); return !!open && open.dirty(); }); };

    // ---- After an answer was sent ----

    /** The ticket is done with: back to the list, with what FreeScout has to say about it. */
    inbox.left = function () {
        inbox.leave();
        $.get(root.attr('data-notices')).done(function (html) {
            $(document.body).append(html);
            fsFloatingAlertsInit();
        });
    };
    /** "Send and next": the next active ticket below the open one, else the nearest above it, else back to the list. FreeScout's message shows in the ticket that opens. */
    inbox.next = function () {
        var cards = root.find('.mi-card'), at = cards.index(inbox.card(shown));
        /** Active tickets only, as FreeScout does it. */
        function active() { return this.getAttribute('data-status') === root.attr('data-active'); }
        var next = cards.slice(at + 1).filter(active).first();
        if (!next.length && at > 0) next = cards.slice(0, at).filter(active).last();
        if (!next.length) return inbox.left();
        address(next.attr('data-ticket'), false);
        load(next.attr('data-ticket'), {focus: true});
    };
    // Undo and View in that message lead to a ticket, which opens in the pane.
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('.alert-floating a[href*="x_inbox=1"]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        var ticket = (/\/conversation\/([1-9][0-9]{0,9})$/.exec(link.pathname) || [])[1];
        $(link).closest('.alert-floating').remove();
        if (ticket) return inbox.open(ticket);
        // Undo names the message, not the ticket. The page that opens says which one it is.
        load('0', {}, link.href);
    });

    // A click anywhere on a card opens the ticket here. The subject stays a real link for new tabs and other windows.
    root.on('click', '.mi-card', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || window.getSelection().toString()) return;
        if ($(event.target).closest('.mi-pick:has(input),.mi-acts,.mi-menu,.mi-place').length) return;
        event.preventDefault();
        inbox.open(this.getAttribute('data-ticket'));
    });
    pane.on('click', '[data-mi-dismiss]', function () { inbox.leave(); });
    // A click in the inbox closes a menu that is open in the ticket.
    document.addEventListener('mousedown', function () { var open = current(); if (open) open.closeMenus(); }, true);

    /** Show the ticket above or below the open one. */
    inbox.step = function (by) {
        var cards = root.find('.mi-card'), next = cards.eq(Math.max(0, cards.index(inbox.card(shown)) + by));
        if (next.length && next.attr('data-ticket') !== shown) {
            address(next.attr('data-ticket'), false);
            load(next.attr('data-ticket'));
        }
    };

    /** Follow the keyboard through the list without asking the server for every card passed on the way. */
    inbox.follow = function (ticket) {
        clearTimeout(wait);
        wait = setTimeout(function () { if (shown && shown !== ticket) { address(ticket, false); load(ticket); } }, 180);
    };

    // The open ticket is read again after a change made here. One made elsewhere only offers it, so nothing moves while someone reads.
    root.on('mi:changed', function (_, ticket) { if (String(ticket) === shown) again(); });
    root.on('mi:refreshed', function () {
        mark();
        var stamp = shown && inbox.card(shown).attr('data-stamp'), open = current();
        if (!stamp || !open || !open.stamp) return;
        if (stamp !== open.stamp && !open.own) return open.news();
        open.stamp = stamp;
        open.own = false;
    });

    /** Something inside the ticket's page as a place beside which a menu of the inbox can open. */
    inbox.anchor = function (element) {
        var frame = frames[shown];
        return {
            /** Its place in this window. */
            getBoundingClientRect: function () {
                var a = element.getBoundingClientRect(), b = frame.getBoundingClientRect();
                return {left: a.left + b.left, right: a.right + b.left, top: a.top + b.top, bottom: a.bottom + b.top};
            },
            setAttribute: function (name, value) { element.setAttribute(name, value); },
            get isConnected() { return frame.isConnected && element.isConnected; },
            focus: function () { element.focus(); }
        };
    };

    /** The ticket named in the address. */
    function named() { return (/^#ticket-([1-9][0-9]{0,9})$/.exec(location.hash) || [])[1]; }
    window.addEventListener('popstate', function () {
        var ticket = named();
        if (ticket) load(ticket);
        else close(true);
    });
    // What is not saved yet is on its way when the browser asks, so staying a moment is enough.
    window.addEventListener('beforeunload', function (event) {
        if (!inbox.unsent()) return;
        Object.keys(frames).forEach(function (key) { var open = page(frames[key]); if (open && open.dirty()) open.save(); });
        event.preventDefault();
    });
    if (named()) load(named());
})(jQuery, window.MasterInbox);
