<?php

namespace Modules\MasterInbox\Tests\Screen;

use App\Conversation;
use App\Option;
use Modules\MasterInbox\Screen\Card;
use Modules\MasterInbox\Screen\Density;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Check what the new screen adds to the engine: the density, the words of a card, the folder groups and which route each icon uses. */
class ScreenTest extends FeatureTest
{
    /** Read the actions the page hands to its scripts. */
    private function actions($path = '/master-inbox')
    {
        preg_match('/data-actions="([^"]*)"/', $this->base->visit($path)->getContent(), $found);
        return json_decode(html_entity_decode($found[1]), true);
    }

    /** One setting for each person, known values only, and none in View As. */
    private function density()
    {
        $base = $this->base;
        $save = fn($value) => $base->visit('/master-inbox/density', 'POST', ['density' => $value]);
        $base->check('regular until chosen', str_contains($base->visit('/master-inbox')->getContent(), 'class="mi-density-regular'));
        foreach (['huge', '', ['compact']] as $bad) {
            $base->denied('unknown density refused', 422, fn() => $save($bad));
        }
        $base->check('density saved', $save('compact')->isSuccessful() && str_contains($base->visit('/master-inbox')->getContent(), 'class="mi-density-compact'));
        auth()->setUser($this->restricted);
        $base->check('another person keeps their own', app(Density::class)->current() === 'regular');
        auth()->setUser($this->admin);
        Option::set('masterinbox_density_'.$this->admin->id, 'from a later version');
        Option::$cache = [];
        $base->check('a density this version does not know counts as none', app(Density::class)->current() === 'regular');
        $base->visit('/master-inbox?view_as='.$this->restricted->id);
        $base->denied('no density in View As', 403, fn() => $save('roomy'));
        $base->visit('/master-inbox?view_as=0');
        auth()->logout();
        $base->denied('guest refused', 401, fn() => $save('roomy'));
        auth()->setUser($this->admin);
    }

    /** Short times, initials, one-line texts and the stamp the pane compares. */
    private function words()
    {
        $base = $this->base;
        $noon = \Carbon\Carbon::parse('2026-12-29 12:00:00');
        $was = fn($time) => Card::ago(\Carbon\Carbon::parse($time), $noon);
        $base->check('short times', [$was('2026-12-29 11:59:40'), $was('2026-12-29 11:15:00'), $was('2026-12-28 13:00:00'), $was('2026-12-28 11:00:00'), $was('2026-12-27 12:00:00'), $was('2025-12-28 12:00:00'), Card::when(null)]
            === ['now', '45m', '23h', 'Yesterday', 'Dec 27', 'Dec 28, 2025', '']);
        $base->check('initials', array_map([Card::class, 'initials'], ['Ava Stone', 'Accounts, Lakeshore', 'sender@example.invalid', 'É. Zola', '李 雷', '', '***'])
            === ['AS', 'AL', 'S', 'ÉZ', '李雷', '?', '?']);
        $base->check('padding of a newsletter leaves no gap', Card::line("Finish\u{00A0}\u{200C} \u{034F}\n your setup \u{200B}") === 'Finish your setup');
        $ticket = $this->own->replicate();
        $before = Card::stamp($ticket);
        $ticket->status = Conversation::STATUS_CLOSED;
        $base->check('the stamp changes with the ticket', Card::stamp($ticket) !== $before && Card::stamp($this->own) === Card::stamp($this->own));
    }

    /** Which icons there are, by the switches, and that each uses a route this module already guards. */
    private function icons()
    {
        $base = $this->base;
        $base->check('no action without a switch', $this->actions() === []);
        $this->switches(['shortcuts' => '1']);
        $base->check('keys alone: assign to me and close', array_keys($this->actions()) === ['mine', 'close']);
        $this->switches(['bulk' => '1']);
        $actions = $this->actions('/master-inbox?status=inbox');
        $base->check('bulk route takes one ticket, in the folder shown', $actions['move']['ids'] && str_contains($actions['move']['url'], '/master-inbox/bulk?status=inbox')
            && $actions['mine']['data']['assignee'] === $this->admin->id);
        $this->switches(['preview' => '1', 'snooze' => '1']);
        $actions = $this->actions();
        $base->check('the pane route is preferred, move stays with bulk', str_contains($actions['close']['url'], '/preview/TICKET') && str_contains($actions['snooze']['url'], '/snooze/TICKET')
            && str_contains($actions['move']['url'], '/bulk') && $actions['status']['field'] === 'status' && !isset($actions['reply']));
        $html = $base->visit('/master-inbox?view_as='.$this->restricted->id)->getContent();
        $base->check('no icon, menu or new ticket in View As', str_contains($html, 'data-actions="{}"') && !preg_match('/mi-acts|mi-pick-|mi-strip-new|id="mi-new"|data-mi-density/', $html));
        $base->visit('/master-inbox?view_as=0');
        $base->check('new ticket asks for a visible mailbox', substr_count($html = $base->visit('/master-inbox')->getContent(), '/new-ticket"') === \App\Mailbox::count() && str_contains($html, 'href="#mi-new"'));
        $base->check('no menu entry on other pages', !str_contains($base->visit('/master-inbox/settings')->getContent(), 'mi-strip-new'));
        $base->unnamed($html);
    }

    /** The groups of the folder column in their order, and the mailbox counts of the entry links. */
    private function folders()
    {
        $base = $this->base;
        $this->switches(['views' => '1']);
        $data = $base->listing(['status' => 'inbox', 'mailbox' => $this->mailbox->id]);
        $base->check('folders in groups', array_keys($data['groups']) === ['folders', 'waiting', 'views'] && count($data['groups']['folders']['entries']) === 6
            && array_column($data['groups']['waiting']['entries'], 'key') === ['waiting_us', 'waiting_customer', 'snoozed']);
        $open = array_values(array_filter($data['mailboxes'], fn($mailbox) => $mailbox['open']));
        $base->check('the mailbox in use, with its open tickets, and a way back to all', count($open) === 1 && $open[0]['count'] === $data['counts']['inbox'] && !str_contains($open[0]['url'], 'mailbox='));
    }

    /** Run every part as the administrator, then once with a full page. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $this->density();
        $this->words();
        $this->icons();
        $this->folders();
        $asked = [];
        \Eventy::addFilter('masterinbox.columns', $columns = function ($items) use (&$asked) { $asked[] = 'columns'; return $items; });
        \Eventy::addAction('masterinbox.page_loaded', $loaded = function () use (&$asked) { $asked[] = 'loaded'; });
        $base->visit('/master-inbox');
        $base->check('no module is asked for columns again after the page was announced', end($asked) === 'loaded');
        \Eventy::removeFilter('masterinbox.columns', $columns);
        \Eventy::removeAction('masterinbox.page_loaded', $loaded);
        $this->large();
        $html = $base->visit('/master-inbox')->getContent();
        $base->check('a full page draws each shared list once', substr_count($html, '<li data-ticket=') === 50 && substr_count($html, 'id="mi-pick-assign"') === 1 && substr_count($html, 'id="mi-pick-move"') === 1);
    }
}
