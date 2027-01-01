/* Runs in FreeScout's own ticket page while it stands in the reading pane, and connects it with the inbox around it.
   Everything about the ticket stays FreeScout's work. This presses its buttons, asks it to save, and tells the inbox what happened. */
(function ($) {
    'use strict';
    var inbox = null;
    try { inbox = window.parent !== window && window.parent.MasterInbox; } catch (foreign) {}

    /** An address without what only the pane needs. */
    function whole(address) {
        var url = new URL(address, location.href);
        Array.from(url.searchParams.keys()).forEach(function (name) { if (/^x_/.test(name)) url.searchParams.delete(name); });
        return url;
    }
    // Opened on its own, as from a copied address, this is the ticket's full page.
    if (!inbox) return location.replace(whole(location.href).href);

    var ticket = $('#mi-ticket'), id = ticket.attr('data-ticket'), marks = new URLSearchParams(location.search), sent = false;

    /** The ticket an address leads to, or nothing. */
    function named(address) {
        var url = new URL(address, location.href);
        return url.origin === location.origin && (/\/conversation\/([1-9][0-9]{0,9})$/.exec(url.pathname) || [])[1];
    }

    // ---- Saving: FreeScout's own draft and note, asked for before the page goes ----

    /** The box for an answer, when it is open. */
    function box() { return $('.conv-reply-block:not(.hidden)'); }
    /** A change FreeScout notes only a moment after it was typed. */
    function fresh() { return !!window.fs_editor_change_timeout && window.fs_editor_change_timeout !== -1; }
    /** Hand the text on the screen to the form that FreeScout saves. */
    function settle() {
        // Summary: gives the form the very last words before a save.
        // Issue: the editor hands its text over only a quarter of a second after the last key, so going to another ticket right after typing
        // saved a draft without its last word.
        // Solution: the text is compared and handed over here, whenever the inbox asks about it.
        // Test: Tests/browser.mjs, "FreeScout saves the draft first".
        var body = $('#body'), now = body.summernote('code');
        if (now === body.val()) return;
        body.val(now);
        window.fs_reply_changed = true;
    }
    /** Text that only this page holds: an answer or note not saved, a file on its way, or a sent message being edited. */
    function dirty() {
        if (sent) return false;
        if (window.upload_in_progress || $('.thread-editor-container').length) return true;
        if (!box().length) return false;
        settle();
        if (isNote()) { rememberNote(); return false; }
        // FreeScout keeps no draft of an answer with nothing in it, so there is nothing to lose.
        if (!$('#body').val() && !box().find('[name="thread_id"]').val() && !$('.attachments-upload .attachment-loaded').length) return false;
        return fresh() || window.fs_reply_changed || window.fs_processing_save_draft;
    }
    /** Have FreeScout save what is written. The promise fails when it could not, and the inbox then keeps this page. */
    function save() {
        var done = $.Deferred(), asked = false, until = Date.now() + 20000;
        (function look() {
            if (!dirty()) return done.resolve();
            if ($('.thread-editor-container').length || Date.now() > until) return done.reject();
            if (!window.upload_in_progress && !window.fs_processing_save_draft && !fresh()) {
                if (asked) return done.reject();
                asked = true;
                saveDraft(false, true, true);
            }
            setTimeout(look, 60);
        })();
        return done.promise();
    }

    // ---- What the inbox asks of this page ----

    var page = window.MasterInboxTicket = {
        ticket: id, stamp: ticket.attr('data-stamp'), assignable: ticket.attr('data-assignable'), dirty: dirty, save: save,
        /** Whether this person has just changed the ticket here, so a new stamp in the list is no news. */
        own: false,
        /** Whether an answer or a note is open. */
        writing: function () { return box().length > 0; },
        /** Open FreeScout's reply, note or forward. While one is open FreeScout allows no other, so the cursor goes back to it. */
        write: function (mode) {
            if (box().length) return $('#body').summernote('focus');
            var button = $('#conv-toolbar').find({reply: '.conv-reply', note: '.conv-add-note', forward: '.conv-forward'}[mode]).first();
            (button.length ? button : $('#conv-toolbar .conv-add-note').first()).trigger('click');
        },
        /** Offer the latest version. Nothing moves while someone reads. */
        news: function () { $('.mi-news').prop('hidden', false); },
        /** Read the ticket again, without reopening a draft that Undo brought back. */
        again: function () { save().always(function () { location.replace(stay('')); }); },
        /** Close FreeScout's menus, for a click in the inbox around this page. */
        closeMenus: function () { $('.dropdown.open, .btn-group.open').removeClass('open'); }
    };

    // ---- Where FreeScout's answers lead ----

    var READS = ['load_draft', 'load_attachments', 'load_customer_info', 'load_edit_thread', 'merge_search', 'conversations_pagination'];
    /**
     * An address FreeScout may go to without a new step in the browser's history.
     *
     * Summary: keeps the way back to the list one step long.
     * Issue: a page in a frame adds its steps to those of the window. After a note or a new status the Back button of a phone led to an
     * older state of the ticket, not to the list.
     * Solution: a browser adds no step for an address that is there already, so this page takes the address first.
     * Test: Tests/browser.mjs, "back leads to the list after all of that".
     */
    function stay(hash) {
        var url = new URL(location.href);
        url.searchParams.delete('show_draft');
        url.hash = hash;
        history.replaceState(null, '', url.href);
        return url.href;
    }
    /** Leave this page to the inbox. FreeScout must save no draft of what it has just sent. */
    function gone(where) {
        sent = true;
        setTimeout(function () {
            window.fs_processing_send_reply = true;
            inbox[where]();
        }, 0);
        // It names a place in this page, so nothing is loaded here.
        return stay('gone');
    }
    $.ajaxPrefilter(function (options) {
        if (!/\/conversation\//.test(options.url)) return;
        // FreeScout itself hands on only x_embed. With ours every address in its answer stays one for the pane.
        ['x_inbox', 'x_list'].forEach(function (name) {
            if (marks.get(name) && options.url.indexOf(name + '=') < 0) options.url = addQueryParam(name, marks.get(name), options.url);
        });
        var fields = new URLSearchParams(typeof options.data === 'string' ? options.data : ''), action = fields.get('action');
        if (!action || options.dataType !== 'json') return;
        // Summary: "send and next" opens the next ticket of the list on the screen, and leaving a ticket leads back to that list.
        // Issue: FreeScout answers with the next ticket of its own mailbox folder, or with the page of that folder, which has no place in the pane.
        // Solution: its answer is read before FreeScout acts on it. A ticket stays FreeScout's to open; everything else is the inbox's.
        // Test: Tests/browser.mjs, "next active follows the list".
        options.dataFilter = function (text) {
            var answer;
            try { answer = JSON.parse(text); } catch (broken) { return text; }
            if (answer.status !== 'success') return text;
            if (READS.indexOf(action) < 0) {
                page.own = true;
                // A draft that saves itself every few seconds is no reason to ask for the list each time.
                if (action !== 'save_draft') setTimeout(function () { inbox.refresh(); }, 0);
            }
            if (!answer.redirect_url) return text;
            var other = named(answer.redirect_url);
            if (action === 'send_reply' && fields.get('after_send') === ticket.attr('data-next')) answer.redirect_url = gone('next');
            else if (!other) answer.redirect_url = gone('left');
            else if (other === id) answer.redirect_url = stay('');
            return JSON.stringify(answer);
        };
    });

    // ---- Links, menus and keys ----

    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('a[href]'), href = link && link.getAttribute('href');
        if (!link) return;
        // A link somebody wrote in a message never opens in here, also in a message that arrived while the page was open.
        if (link.closest('.thread-content,.thread-original')) {
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            return;
        }
        // A place in this page and Undo, which leads back to this ticket with its draft open, take no step in the history either.
        if (/^#thread-/.test(href) || /\/conversation\/undo-reply\//.test(link.pathname)) {
            event.preventDefault();
            return location.replace(link.href);
        }
        if (!href || href.charAt(0) === '#' || link.getAttribute('data-trigger') === 'modal' || link.hasAttribute('download')
            || link.matches('[data-toggle]:not([data-toggle="tooltip"])') || !/^https?:$/.test(link.protocol)) return;
        if (link.origin !== location.origin) { link.target = '_blank'; return; }
        var other = named(link.href), url = whole(link.href);
        if (other && !link.target && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            event.preventDefault();
            return inbox.open(other);
        }
        link.href = url.href;
        if (link.target !== '_blank') link.target = '_top';
    }, true);
    // Summary: keeps a link that only starts something from taking a step in the history.
    // Issue: FreeScout lets its "Delete" go on to "#" after asking. On a phone the way back then led to that step, and the deleted ticket stayed on the screen.
    // Solution: FreeScout's own work on the click is done by now, so the rest of it is stopped here for every such link.
    // Test: Tests/browser.mjs, "Delete asks first, then leads back to the list".
    document.addEventListener('click', function (event) {
        if (event.target.closest && event.target.closest('a[href="#"]')) event.preventDefault();
    });
    document.addEventListener('mousedown', function () { inbox.closeMenus(); }, true);
    // The keys of the inbox work in here too. It leaves alone whatever is typed into a field.
    document.addEventListener('keydown', function (event) {
        // Summary: hands a key pressed in the ticket to the inbox.
        // Issue: after a press on a button of the editor, such as Link, the cursor stays on that button until the dialog is there. A word typed
        // at once began with "o", which stands for the full ticket, and the answer was left.
        // Solution: nothing pressed inside an answer or a dialog is a key of the inbox, whatever has the cursor.
        // Test: Tests/browser.mjs, "typing in the editor triggers no key".
        if (inbox.key && !event.target.closest('.conv-reply-block,.thread-editor-container,.modal')) inbox.key(event);
    });

    $(document).on('click', '[data-mi-do]', function () { inbox.act(this.getAttribute('data-mi-do'), id, this.value); });
    $(document).on('click', '[data-mi-pick]', function () { inbox.pick(this.getAttribute('data-mi-pick'), id, inbox.anchor(this)); });
    $(document).on('click', '[data-mi-write]', function () { page.write(this.getAttribute('data-mi-write')); });
    $(document).on('click', '[data-mi-step]', function () { inbox.step(Number(this.getAttribute('data-mi-step'))); });
    $(document).on('click', '[data-mi-leave]', function () { inbox.leave(); });
    $(document).on('click', '[data-mi-again]', function () { page.again(); });
    $(document).on('click', '[data-mi-hide-flag]', function (event) {
        event.preventDefault();
        var entry = $(this).closest('li');
        inbox.post(this.getAttribute('data-mi-hide-flag'), {}).done(function () {
            entry.remove();
            inbox.say(inbox.words.hidden);
            inbox.refresh();
        }).fail(function () { inbox.fail('hide'); });
    });

    // ---- The answer stands under the newest message, in the one scroll of the page ----

    /** Mark the page while an answer is open, and bring the answer into view with the end of the message above it. */
    function show() {
        var at = box();
        document.body.classList.toggle('mi-writing', at.length > 0);
        if (!at.length) return;
        requestAnimationFrame(function () {
            // FreeScout has just begun to scroll, for a page without a bar that stays on top.
            $('html, body').stop(true);
            // Not scrollTo: FreeScout has a function of its own by that name.
            document.scrollingElement.scrollTop = Math.max(0, at.offset().top - $('.conv-actions').outerHeight() - (window.innerWidth > 500 ? Math.min(240, window.innerHeight * 0.26) : 0));
        });
    }
    $('.conv-reply-block').each(function () { new MutationObserver(show).observe(this, {attributes: true, attributeFilter: ['class']}); });

    // Ready after FreeScout's own start: its handlers for this moment were added before this one.
    $(function () {
        var earlier = $('.collapse-conv-prev').removeClass('in'), count = earlier.find('.sidebar-block-list li').length;
        if (count) $('.conv-sidebar-block .panel-heading a').first().find('.caret').before($('<span class="mi-many">').text(count));
        // Under the thumb each icon of FreeScout's bar shows a word. The menu's own name is too long for that.
        $('#conv-toolbar .conv-action[aria-label]').each(function () { this.setAttribute('data-word', $(this).is('.dropdown-toggle') ? ticket.attr('data-more') : this.getAttribute('aria-label')); });
        // FreeScout gives the arrow beside Send no name, which leaves a screen reader without one.
        $('.btn-send-menu:not([aria-label])').attr('aria-label', ticket.attr('data-more'));
        document.body.classList.add('mi-ready');
        show();
        inbox.arrived(window);
    });
})(jQuery);
