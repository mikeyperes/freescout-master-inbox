<?php

namespace Modules\MasterInbox\Tests\Views;

use App\Conversation;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Exercise actual saved-view routes on an isolated synthetic help desk. */
class CatalogTest extends FeatureTest
{
    /** Send real form values through the authenticated save route. */
    private function save($name, $fields)
    {
        return $this->base->visit('/master-inbox/views', 'POST', ['name' => $name] + $fields)->getData(true);
    }

    /** Verify the two presets and a personal version of the same condition. */
    private function presets()
    {
        $base = $this->base;
        $this->switches(['views' => '1']);
        $html = $base->visit('/master-inbox?status=waiting_us')->getContent();
        $base->check('waiting folders and elapsed time column', str_contains($html, 'Waiting on us')
            && str_contains($html, 'Waiting on customer') && str_contains($html, 'mi-cell-wait_time'));
        foreach (['us' => Conversation::PERSON_CUSTOMER, 'customer' => Conversation::PERSON_USER] as $side => $from) {
            $preset = 'waiting_'.$side;
            $list = $base->listing(['status' => $preset]);
            $expected = Conversation::where('state', Conversation::STATE_PUBLISHED)->where('last_reply_from', $from)
                ->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])->orderBy('created_at', 'desc')->pluck('id')->all();
            $base->check('open only for '.$side, count($expected) && $list['counts'][$preset] === count($expected)
                && $list['conversations']->pluck('id')->all() === $expected);
            $base->check('same as live waiting filter '.$side, $base->listing(['filters' => ['waiting' => $side]])['conversations']->pluck('id')->all() === $expected);
        }
        $result = $this->save('Waiting selection', ['filters' => ['waiting' => 'us'], 'sort' => 'customer', 'page' => '2']);
        $row = DB::table('master_inbox_views')->first();
        $key = 'saved_'.$row->id;
        $base->check('only validated criteria stored', json_decode($row->criteria, true) === ['status' => 'all', 'filters' => ['waiting' => 'us']]
            && $row->user_id == $this->admin->id && $result['url'] === route('master_inbox.index', ['status' => $key]));
        $saved = $base->listing(['status' => $key]);
        $base->check('personal waiting folder uses same query and column', $saved['counts'][$key] === $saved['counts']['waiting_us']
            && isset($saved['columns']['wait_time']));
        $ticket = $saved['conversations']->first();
        $ticket->last_reply_at = now()->subMinutes(90);
        $base->check('elapsed from Core reply', $saved['extensions']['columns']['wait_time']['value']($ticket) === '1 h 30 min');
        return $row->id;
    }

    /** Verify ownership on list, save and remove, including session impersonation. */
    private function privacy($id)
    {
        $base = $this->base;
        $remove = '/master-inbox/views/'.$id.'/remove';
        $key = 'saved_'.$id;
        $base->denied('duplicate rejected', 422, fn() => $this->save('Waiting selection', []));
        $base->denied('no recursive folders', 422, fn() => $this->save('Nested', ['status' => $key]));
        $base->denied('unknown filter denied', 422, fn() => $this->save('Unknown', ['filters' => ['unknown' => 'anything']]));
        $base->denied('inactive filter denied', 422, fn() => $this->save('Inactive', ['filters' => ['age' => '1']]));
        $base->denied('empty label denied', 422, fn() => $this->save('  ', []));
        $html = $base->visit('/master-inbox')->getContent();
        $base->check('dialog outside the list', strpos($html, 'id="mi-view-dialog"') > strpos($html, 'class="mi-foot"') && str_contains($html, 'data-mi-kept')
            && str_contains(file_get_contents(dirname(__DIR__, 2).'/Resources/views/screen/page.blade.php'), "@section('body_bottom')"));
        \Eventy::addFilter('masterinbox.columns', $late = function ($items) {
            return $items + ['late' => ['label' => 'Late', 'value' => function () { return 'x'; }]];
        });
        $row = $base->visit('/master-inbox?status=waiting_us')->getContent();
        $base->check('waiting time before added columns', strpos($row, 'mi-chip mi-state-') < strpos($row, 'mi-cell-wait_time') && strpos($row, 'mi-cell-wait_time') < strpos($row, 'mi-cell-late'));
        \Eventy::removeFilter('masterinbox.columns', $late);
        $html = $base->visit('/master-inbox?view_as='.$this->restricted->id)->getContent();
        $base->check('no personal views or dialog in View As', !str_contains($html, 'Waiting selection') && !str_contains($html, 'mi-view-dialog'));
        $base->denied('View As blocks create', 403, fn() => $this->save('Attempt', []));
        $base->denied('View As blocks remove', 403, fn() => $base->visit($remove, 'POST', ['view_as' => '0']));
        $base->visit('/master-inbox?view_as=0');
        auth()->setUser($this->restricted);
        $base->check('private folder not listed', !isset($base->listing()['folders'][$key]));
        $base->denied('private folder not readable', 422, fn() => $base->listing(['status' => $key]));
        $base->denied('private folder not removable', 404, fn() => $base->visit($remove, 'POST'));
        $base->denied('inaccessible mailbox cannot be saved', 404, fn() => $this->save('Invisible', ['mailbox' => $this->other->id]));
        $this->save('<private>', ['user_id' => $this->admin->id, 'mailbox' => $this->mailbox->id, 'q' => $this->own->subject]);
        $mine = DB::table('master_inbox_views')->where('user_id', $this->restricted->id)->first();
        $html = $base->visit('/master-inbox?status=saved_'.$mine->id)->getContent();
        $base->check('owner fixed, escaped label and scoped search', str_contains($html, '&lt;private&gt;')
            && str_contains($html, 'Remove view') && $base->listing(['status' => 'saved_'.$mine->id])['conversations']->total() === 1);
        DB::table('mailbox_user')->where('user_id', $this->restricted->id)->where('mailbox_id', $this->mailbox->id)->update(['hide' => 1]);
        $base->check('revoked mailbox yields no results', $base->listing(['status' => 'saved_'.$mine->id])['conversations']->total() === 0);
        auth()->setUser($this->admin);
        $base->check('only owner removes saved folder', $base->visit($remove, 'POST')->isSuccessful() && !isset($base->listing()['folders'][$key]));
    }

    /** Combine independent switches, invalidation and a paginated large view. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $base->denied('disabled create', 404, fn() => $this->save('Off', []));
        $base->denied('disabled waiting folder', 422, fn() => $base->listing(['status' => 'waiting_us']));
        $this->privacy($this->presets());
        $this->switches(['filters' => '1']);
        $base->denied('same invalid date as live filter', 422, fn() => $this->save('Date', ['filters' => ['from' => 'not a date']]));
        $this->save('Large', ['filters' => ['assignee' => (string)$this->admin->id]]);
        $id = DB::table('master_inbox_views')->where('user_id', $this->admin->id)->value('id');
        $key = 'saved_'.$id;
        $this->large();
        DB::enableQueryLog();
        $data = $base->listing(['status' => $key, 'page' => 2]);
        $base->check('large view count, page and bounded queries', $data['counts'][$key] === 10000
            && $data['conversations']->count() === 50 && count(DB::getQueryLog()) <= 16);
        $base->check('large view keeps its count when paginated', $data['conversations']->total() === $data['counts'][$key]);
        $this->switches(['filters' => '0']);
        $base->check('invalidated filters never broaden results', $base->listing(['status' => $key])['conversations']->total() === 0);
        $this->switches(['views' => '0']);
        $base->denied('disabled remove', 404, fn() => $base->visit('/master-inbox/views/'.$id.'/remove', 'POST'));
        $base->check('disabled leaves no folder or dialog', !str_contains($base->visit('/master-inbox')->getContent(), 'mi-view-dialog')
            && !isset($base->listing()['folders'][$key]));
    }
}
