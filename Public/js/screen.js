/* What every script of the Master Inbox shares: the page's data, one way to ask the server, the menus, and the folder column. */
window.MasterInbox = (function ($) {
    'use strict';
    var root = $('#master-inbox');
    var words = JSON.parse(root.attr('data-words') || '{}');

    var inbox = {
        root: root,
        words: words,
        readonly: root.attr('data-readonly') === '1',

        /** One ticket's card, found by its ID because a refresh can replace the card. */
        card: function (id) {
            return root.find('[data-ticket]').filter(function () { return this.getAttribute('data-ticket') === String(id); });
        },

        /** The ticket something belongs to: its card's, or the one in the reading pane. Null in the bar for ticked tickets. */
        ticketOf: function (element) {
            var place = $(element).closest('[data-ticket],[data-mi-open]');
            return place.attr('data-ticket') || place.attr('data-mi-open') || null;
        },

        /** Whether the list and the reading pane take turns in one column. The style sheet decides at which width. */
        oneColumn: function () {
            return getComputedStyle(root[0]).getPropertyValue('--_one').trim() === '1';
        },

        /** Send a change with this page's token and get the server's answer. */
        post: function (url, data) {
            return $.ajax({url: url, method: 'POST', dataType: 'json', data: data, headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}});
        },

        /** Say in one sentence that something did not work. */
        fail: function (word) { showFloatingAlert('error', words[word] || words.failed, true); },

        /** Say in one sentence that something is done. */
        say: function (text) { showFloatingAlert('success', text); },

        /** Bring the list up to date after a change. refresh.js does it in place; without it the page is loaded again. */
        refresh: function () { window.location.reload(); }
    };

    // ---- Menus: the browser's own popovers, set beside the button that opened them ----

    var opener = null;

    /** Put an open menu under its button, or above it when there is no room, and always inside the window. */
    function place(menu, button) {
        var at = button.getBoundingClientRect(), width = menu.offsetWidth, height = menu.offsetHeight, edge = 8;
        var left = at.left + width > innerWidth - edge ? at.right - width : at.left;
        var top = at.bottom + 4 + height > innerHeight - edge ? at.top - height - 4 : at.bottom + 4;
        menu.style.left = Math.max(edge, Math.min(left, innerWidth - width - edge)) + 'px';
        menu.style.top = Math.max(edge, Math.min(top, innerHeight - height - edge)) + 'px';
    }

    /** Open a menu from a button by script, as for the lists shared by all cards. */
    inbox.menu = function (id, button) {
        var menu = document.getElementById(id);
        if (!menu) return null;
        opener = button;
        if (menu.matches(':popover-open')) menu.hidePopover();
        menu.showPopover();
        return menu;
    };
    /** Close whatever menu is open. */
    inbox.closeMenus = function () {
        document.querySelectorAll('.mi-menu:popover-open').forEach(function (menu) { menu.hidePopover(); });
    };
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[popovertarget]');
        if (button) opener = button;
    }, true);
    // The event does not bubble, so it is caught on its way down.
    document.addEventListener('toggle', function (event) {
        var menu = event.target;
        if (!menu.classList || !menu.classList.contains('mi-menu')) return;
        if (event.newState === 'open' && opener) {
            menu._opener = opener;
            opener.setAttribute('aria-expanded', 'true');
            place(menu, opener);
            var first = menu.querySelector('.mi-on, a, button, select, input');
            if (first) first.focus();
        } else if (event.newState === 'closed' && menu._opener) {
            menu._opener.setAttribute('aria-expanded', 'false');
            // Back to the button, unless the person has gone somewhere else already.
            if (menu._opener.isConnected && (document.activeElement === document.body || menu.contains(document.activeElement))) menu._opener.focus();
        }
    }, true);
    // The arrows walk through a menu's entries. In a field they keep their own meaning.
    document.addEventListener('keydown', function (event) {
        var menu = event.target.closest && event.target.closest('.mi-menu');
        if (!menu || (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') || event.target.matches('input,select')) return;
        var entries = Array.prototype.filter.call(menu.querySelectorAll('a,button'), function (entry) { return entry.offsetParent; });
        var next = entries.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1);
        entries[(next + entries.length) % entries.length].focus();
        event.preventDefault();
    });
    window.addEventListener('resize', inbox.closeMenus);
    // A dialog and a menu are never open together.
    $(document).on('click', '.mi-menu [data-toggle="modal"]', inbox.closeMenus);

    // ---- The folder column ----

    var FOLDED = 'mi-folded', SHOWN = 'mi-side-shown', HIDDEN = 'mi-side-hidden', body = $(document.body);

    /** Read or keep a small choice on this device. A browser that refuses storage simply forgets it. */
    function kept(key, value) {
        try {
            if (value === undefined) return localStorage.getItem(key) || '';
            localStorage.setItem(key, value);
        } catch (refused) {}
        return '';
    }

    /** Whether the column lies over the page in this window instead of standing beside the list. */
    function isDrawer() { return getComputedStyle(document.getElementById('mi-side')).position === 'absolute'; }

    /** Show the folders someone folded away before, after each redraw of the column. */
    function fold() {
        var folded = kept(FOLDED).split(',');
        $('.mi-group').each(function () { this.open = folded.indexOf(this.getAttribute('data-mi-group')) < 0; });
    }
    if (kept(HIDDEN) === '1') body.addClass(HIDDEN);
    fold();
    root.on('mi:refreshed', fold);
    document.addEventListener('toggle', function (event) {
        if (!event.target.matches || !event.target.matches('.mi-group')) return;
        kept(FOLDED, $('.mi-group').filter(function () { return !this.open; }).map(function () { return this.getAttribute('data-mi-group'); }).get().join(','));
    }, true);
    /** Open or close the column where it lies over the page. What it covers takes no key or click until it is closed. */
    function drawer(open) {
        body.toggleClass(SHOWN, open);
        root.closest('.content-2col').prop('inert', open);
        (open ? $('#mi-side').find('[data-mi-side]') : root.find('.mi-side-open')).focus();
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && body.hasClass(SHOWN) && !document.querySelector('.mi-menu:popover-open')) drawer(false);
    });
    // A dialog opened from the folders takes their place.
    $(document).on('click', '#mi-side [data-toggle="modal"]', function () { if (body.hasClass(SHOWN)) drawer(false); });
    // In a window made wide the column stands beside the list again.
    window.addEventListener('resize', function () { if (body.hasClass(SHOWN) && !isDrawer()) drawer(false); });
    $(document).on('click', '[data-mi-side]', function () {
        if (isDrawer()) drawer(!body.hasClass(SHOWN));
        else {
            body.toggleClass(HIDDEN);
            kept(HIDDEN, body.hasClass(HIDDEN) ? '1' : '');
            (body.hasClass(HIDDEN) ? root.find('.mi-side-open') : $('#mi-side').find('[data-mi-side]')).focus();
        }
    });

    // ---- The help desk's own menu ----

    /** Name each icon of the strip when it is pointed at. The words stay in the menu for screen readers. An entry without an icon of its own shows its first letters. */
    $('.navbar .navbar-nav > li > a').each(function () {
        var words = $(this).text().replace(/\s+/g, ' ').trim();
        if (!this.title) this.title = words;
        if (!$(this).children('i,img,svg').length) this.setAttribute('data-letters', words.split(' ').slice(0, 2).map(function (word) { return word.charAt(0).toUpperCase(); }).join(''));
    });
    /** Keep the number on the inbox entry the same as the folder it counts. */
    function badge() {
        var count = $('.mi-folder-waiting_us .mi-folder-count, .mi-folder-inbox .mi-folder-count').last().text();
        $('.mi-strip-inbox > a').attr('data-count', count);
    }
    badge();
    root.on('mi:refreshed', badge);
    $(document).on('click', 'a[href$="#mi-new"]', function (event) {
        event.preventDefault();
        inbox.menu('mi-new', this);
    });
    return inbox;
})(jQuery);
