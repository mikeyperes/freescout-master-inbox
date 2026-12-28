<?php

namespace Modules\MasterInbox\Tests\Extensions;

use App\Conversation;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Exercise an optional simulated extension through actual folder, count and bulk queries. */
class ExclusionsTest extends FeatureTest
{
    private $on = false;

    /** Attempt to include a forbidden mailbox via OR in both callbacks. */
    private function register()
    {
        \Eventy::addFilter('masterinbox.folders', function ($items) {
            if ($this->on) {
                $items['private_queue'] = ['label' => 'Separate queue', 'apply' => function ($group) {
                    $group->where('conversations.id', $this->own->id)->orWhere('conversations.id', $this->outside->id);
                }];
            }
            return $items;
        });
        \Eventy::addFilter('masterinbox.exclusions', function ($items, $context) {
            if ($this->on) {
                $items['separate'] = [
                    'except_folder' => 'private_queue',
                    'apply' => function ($group, $context) {
                        $group->where('conversations.id', '<>', $this->own->id)
                            ->orWhere('conversations.id', $this->outside->id);
                    },
                ];
                // Even the excepted folder must honor every other module's exclusion.
                $items['independent'] = ['apply' => function ($group) {
                    $group->where('conversations.status', '<>', Conversation::STATUS_SPAM);
                }];
            }
            return $items;
        }, 20, 2);
    }

    /** Request an already satisfied status to verify authorization without activity changes. */
    private function bulk($status)
    {
        return $this->base->visit('/master-inbox/bulk', 'POST', [
            'ids' => [$this->own->id, $this->outside->id], 'operation' => 'reopen', 'status' => $status,
        ])->getData(true);
    }

    /** Verify no leakage, no exempt-folder shortcut and no change when disabled. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $this->switches(['views' => '1', 'bulk' => '1']);
        auth()->setUser($this->restricted);
        $base->visit('/master-inbox/views', 'POST', ['name' => 'Active selection', 'status' => 'inbox']);
        $key = 'saved_'.DB::table('master_inbox_views')->value('id');
        $before = $base->listing();
        $this->register();
        $base->check('off unchanged', $base->listing()['counts'] === $before['counts']);
        $this->on = true;
        $after = $base->listing();
        $base->check('narrowed all mail', $after['counts']['all'] === $before['counts']['all'] - 1);
        $base->check('narrowed saved view and waiting preset', $after['counts'][$key] === $before['counts'][$key] - 1
            && $after['counts']['waiting_us'] === $before['counts']['waiting_us'] - 1);
        foreach ($after['folders'] as $status => $label) {
            $rows = $base->listing(['status' => $status])['conversations'];
            $base->check('count agrees with scoped rows for '.$status, $rows->count() === $after['counts'][$status]
                && !$rows->pluck('id')->contains($this->outside->id)
                && $rows->pluck('id')->contains($this->own->id) === ($status === 'private_queue'));
        }
        $base->check('built-in bulk refuses excluded and inaccessible IDs', count($this->bulk('all')['refused']) === 2);
        $base->check('saved bulk refuses excluded IDs', count($this->bulk($key)['refused']) === 2);
        $result = $this->bulk('private_queue');
        $base->check('excepted bulk still enforces access', $result['done'] === [$this->own->id] && $result['refused'] === [$this->outside->id]);
        $access = app(Access::class);
        $base->check('direct ticket still accessible', $access->ticket($access->resolveViewContext(request()), $this->own->id)->id === $this->own->id);
        $base->denied('unknown exception folder rejected', 422, fn() => $this->bulk('unregistered'));
        $base->check('ordinary scope does not reveal exception', $base->listing(['q' => $this->own->subject])['counts']['all'] === 0);
        DB::table('conversations')->where('id', $this->own->id)->update(['status' => Conversation::STATUS_SPAM]);
        $base->check('exception still respects second exclusion', $base->listing(['status' => 'private_queue'])['counts']['private_queue'] === 0);
        $this->on = false;
        $base->check('disabled restores ordinary visibility', $base->listing()['counts']['all'] === $before['counts']['all']);
        auth()->setUser($this->admin);
        $this->large();
        $this->on = true;
        DB::enableQueryLog();
        $page = $base->listing(['page' => 2]);
        $expected = Conversation::where('state', Conversation::STATE_PUBLISHED)->where('status', '<>', Conversation::STATUS_SPAM)->count();
        $base->check('large exclusions and counts with bounded reads', $page['counts']['all'] === $expected
            && $page['conversations']->count() === 50 && count(DB::getQueryLog()) <= 16);
    }
}
