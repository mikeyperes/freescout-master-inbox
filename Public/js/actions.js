/* The action icons. Each one posts to the existing guarded route the server named for it, for one ticket or for the ticked ones. */
(function ($, inbox) {
    'use strict';
    var root = inbox.root, actions = JSON.parse(root.attr('data-actions') || '{}'), busy = false, target = null;

    /** Carry out one action on one ticket. "value" is the chosen person, mailbox, status or time. */
    inbox.act = function (name, ticket, value) {
        var action = actions[name];
        if (!action || busy) return;
        busy = true;
        var data = $.extend({}, action.data);
        if (action.field) data[action.field] = value;
        if (action.ids) data.ids = [ticket];
        inbox.post(action.url.replace('TICKET', ticket), data).done(function (answer) {
            // The bulk route answers for each ticket, so a refusal arrives as a success.
            if (action.ids && answer.done.map(String).indexOf(String(ticket)) < 0) return inbox.fail();
            root.trigger('mi:changed', [ticket]);
            inbox.refresh();
        }).fail(function () {
            inbox.fail(name === 'snooze' ? 'date' : 'failed');
        }).always(function () { busy = false; });
    };

    /** Whether an action is there for this person. */
    inbox.can = function (name) { return !!actions[name]; };

    /** Do an action where it was asked for: on the ticked tickets from their bar, else on the ticket. */
    function run(name, where, value) {
        inbox.closeMenus();
        if (where === null) root.trigger('mi:selected', [name, value]);
        else inbox.act(name, where, value);
    }

    /** Open the list of people, mailboxes or times for one ticket, or for the ticked ones when "ticket" is null. */
    inbox.pick = function (name, ticket, button) {
        target = ticket;
        inbox.closeMenus();
        var list = $('#mi-pick-' + name);
        if (name === 'assign') {
            // The reading pane knows who may take its ticket. The list alone offers everyone, and the server refuses the others.
            var open = root.find('[data-mi-open]').filter(function () { return this.getAttribute('data-mi-open') === ticket; }).attr('data-assignable');
            var allowed = open ? JSON.parse(open).map(String) : null;
            list.find('[data-mi-give]').each(function () { this.hidden = !!allowed && allowed.indexOf(this.value) < 0; });
        }
        if (name === 'snooze') dates(list);
        inbox.menu('mi-pick-' + name, button);
    };

    /** A day as the server reads it: local time, to the minute. */
    function local(date) {
        /** Two digits. */
        function two(number) { return (number < 10 ? '0' : '') + number; }
        return date.getFullYear() + '-' + two(date.getMonth() + 1) + '-' + two(date.getDate()) + 'T' + two(date.getHours()) + ':' + two(date.getMinutes());
    }

    /** Write today's dates on the quick choices: nine in the morning of the named day. */
    function dates(list) {
        list.find('[data-mi-day]').each(function () {
            var day = new Date(), named = this.getAttribute('data-mi-day');
            day.setHours(9, 0, 0, 0);
            day.setDate(day.getDate() + (named === 'monday' ? (8 - day.getDay()) % 7 || 7 : Number(named)));
            this.value = local(day);
            $(this).find('small').text(day.toLocaleDateString(document.documentElement.lang || undefined, {weekday: 'short', month: 'short', day: 'numeric'}));
        });
    }

    root.on('click', '[data-mi-do]', function () { run(this.getAttribute('data-mi-do'), inbox.ticketOf(this), this.value); });
    root.on('click', '[data-mi-pick]', function () {
        var ticket = inbox.ticketOf(this), menu = this.closest('.mi-menu');
        // From a menu the list opens beside the button that opened the menu, which stays on the page.
        inbox.pick(this.getAttribute('data-mi-pick'), ticket, menu ? menu._opener : this);
    });
    root.on('click', '[data-mi-give]', function () { run(this.getAttribute('data-mi-give'), target, this.value); });
    root.on('submit', '.mi-when', function (event) {
        event.preventDefault();
        run('snooze', target, $(this).find('input').val());
    });
})(jQuery, window.MasterInbox);
