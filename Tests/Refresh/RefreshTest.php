<?php

namespace Modules\MasterInbox\Tests\Refresh;

use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Exercise actual page manifests and a synthetic viewer cache without broadcasting. */
class RefreshTest extends FeatureTest
{
    /** Verify a bounded delta and the absence of ticket-view side effects. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $path = '/master-inbox/refresh';
        $release = \Modules\MasterInbox\Screen\Assets::version();
        $read = fn($versions, $of = null) => $base->visit($path, 'GET', ['release' => $of ?? $release], ['X-MI-Since' => json_encode($versions)]);
        $base->denied('off', 404, fn() => $read([]));
        $base->denied('too fast', 422, fn() => $this->switches(['refresh' => '1', 'interval' => '1']));
        $this->switches(['refresh' => '1', 'interval' => '40', 'bulk' => '1']);
        $base->denied('bad manifest', 422, fn() => $read(['bogus' => []]));
        $html = $base->visit('/master-inbox')->getContent();
        $base->check('timer and hidden tab guard', str_contains($html, 'data-interval="40"') && str_contains($html, '&amp;release='.$release.'"') && str_contains($html, 'js/refresh.js?v=') && str_contains($html, 'data-ticket=')
            && str_contains(file_get_contents(dirname(__DIR__, 2).'/Public/js/refresh.js'), 'visibilitychange'));
        $base->denied('another release gets no parts', 409, fn() => $read([], '1.0.0'));
        $base->denied('a page from before versions stops asking', 422, fn() => $base->visit($path, 'GET', [], ['X-MI-Since' => '{}']));
        $known = $base->listing()['snapshot']['versions'];
        $base->check('empty delta', $read($known)->getStatusCode() === 204);
        $cache = [$this->own->id => [
            $this->admin->id => ['r' => 0, 't' => date('Y-m-d H:i:s')],
            $this->restricted->id => ['r' => 1, 't' => date('Y-m-d H:i:s')],
        ]];
        \Cache::put('conv_view', $cache, 1);
        $diff = $read($known)->getData(true);
        $key = 'r'.$this->own->id;
        $base->check('only changed viewer row', array_keys($diff['parts']) === [$key] && str_contains($diff['parts'][$key], 'is replying')
            && !str_contains($diff['parts'][$key], 'is viewing'));
        $base->check('no viewing or read writes', \Cache::get('conv_view') === $cache && !DB::table('notifications')->exists());
        $known = array_replace($known, $diff['versions']);
        DB::table('conversations')->where('id', $this->own->id)->update(['subject' => 'Updated subject']);
        $base->check('only changed ticket', array_keys($read($known)->getData(true)['parts']) === [$key]);
        $base->visit('/master-inbox?view_as='.$this->restricted->id);
        $parts = $read([])->getData(true)['parts'];
        $base->check('View As scoped', !isset($parts['r'.$this->outside->id]) && trim($parts['bulk']) === '');
        $base->denied('cannot switch identity by polling', 403, fn() => $base->visit($path.'?view_as=0'));
        $base->visit('/master-inbox?view_as=0');
        session()->flash('flash_success_floating', 'Email Sent');
        $read($known);
        $base->check('a poll keeps the message FreeScout has for the next page', session('flash_success_floating') === 'Email Sent');
        $this->large();
        $delta = $read($known)->getData(true);
        $base->check('large list bounded with updated order and counts', count($delta['parts']['order']) === 50
            && isset($delta['parts']['frame'], $delta['parts']['menu']) && count($delta['versions']) <= 55);
    }
}
