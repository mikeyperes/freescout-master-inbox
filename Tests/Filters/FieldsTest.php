<?php

namespace Modules\MasterInbox\Tests\Filters;

use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Exercise filter validation, SQL boundaries and the visible form against synthetic data. */
class FieldsTest extends FeatureTest
{
    /** Verify local-day boundaries, age, assignments and disabled routes. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $base->check('filters hidden by default', !str_contains($base->visit('/master-inbox')->getContent(), 'mi-filter-age'));
        $base->denied('disabled query rejected', 422, fn() => $base->visit('/master-inbox?filters[age]=2'));
        $this->switches(['filters' => '1']);
        $html = $base->visit('/master-inbox')->getContent();
        $base->check('number and calendar controls visible', str_contains($html, 'type="number"') && substr_count($html, 'type="date"') === 2);
        $html = $base->visit('/master-inbox?filters[assignee]=unassigned&filters[age]=2')->getContent();
        preg_match('/href="([^"]+)" title="Remove: Assignee"/', $html, $without);
        $base->check('each filter in use is named and leaves alone', substr_count($html, 'title="Remove: ') === 2 && str_contains($html, '<span class="mi-number">2</span>')
            && !str_contains($without[1], 'assignee') && str_contains(urldecode($without[1]), 'filters[age]=2'));
        $html = $base->visit('/master-inbox')->getContent();
        $base->check('views independently off', !str_contains($html, 'Waiting on customer'));
        $this->admin->timezone = 'America/New_York';
        $local = new \DateTimeImmutable('last Sunday midnight', new \DateTimeZone($this->admin->timezone));
        $date = $local->format('Y-m-d');
        $utc = new \DateTimeZone('UTC');
        $begin = $local->setTimezone($utc)->format('Y-m-d H:i:s');
        $end = $local->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
        DB::table('conversations')->where('id', $this->own->id)->update(['created_at' => $begin]);
        DB::table('conversations')->where('id', $this->outside->id)->update(['created_at' => $end, 'user_id' => null]);
        $range = ['from' => $date, 'through' => $date];
        $data = $base->listing(['filters' => $range]);
        $base->check('first midnight included, next excluded', $data['conversations']->pluck('id')->all() === [$this->own->id] && $data['counts']['all'] === 1);
        $base->check('unassigned filter', $base->listing(['filters' => ['assignee' => 'unassigned']])['conversations']->first()->id === $this->outside->id);
        $assignee = (string)$this->restricted->id;
        $base->check('assignee with dates', $base->listing(['filters' => $range + compact('assignee')])['counts']['all'] === 1);
        $base->check('age relative to creation', $base->listing(['filters' => $range + ['age' => '10']])['counts']['all'] === 0);
        foreach ([['age' => '0'], ['age' => '-1'], ['age' => '1.5'], ['from' => '2026-02-30'],
            ['through' => 'tomorrow'], ['from' => '2026-03-02', 'through' => '2026-03-01'], ['assignee' => 'unknown']] as $filters) {
            $base->denied('invalid '.key($filters), 422, fn() => $base->listing(['filters' => $filters]));
        }
        auth()->setUser($this->restricted);
        $base->check('filter respects assigned-only and mailbox', $base->listing(['filters' => ['assignee' => 'unassigned']])['counts']['all'] === 0);
        $base->denied('hidden mailbox still denied', 404, fn() => $base->listing(['mailbox' => $this->other->id, 'filters' => $range]));
        auth()->setUser($this->admin);
        $this->large();
        DB::enableQueryLog();
        $page = $base->listing(['filters' => ['assignee' => (string)$this->admin->id]]);
        $base->check('large filtered list with bounded reads', $page['counts']['all'] === 10000 && $page['conversations']->count() === 50
            && count(DB::getQueryLog()) <= 12);
    }
}
