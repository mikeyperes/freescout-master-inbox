<?php

namespace Modules\MasterInbox\Tests\Shortcuts;

use App\Conversation;
use Modules\MasterInbox\Tests\ActionSchema;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Verify preference isolation and the guarded endpoints used by keyboard and mouse. */
class KeysTest extends FeatureTest
{
    /** Run two real Core actions against synthetic tickets and check both switches. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        ActionSchema::install();
        $path = '/master-inbox/shortcuts';
        $pref = fn($enabled) => $base->visit($path, 'POST', ['enabled' => $enabled]);
        $action = fn($id, $op) => $base->visit($path.'/'.$id, 'POST', ['operation' => $op]);
        $base->denied('disabled preference', 404, fn() => $pref('1'));
        $base->denied('disabled action', 404, fn() => $action($this->own->id, 'mine'));
        $base->check('disabled UI', !str_contains($base->visit('/master-inbox')->getContent(), 'mi-keys'));
        $this->switches(['shortcuts' => '1']);
        $base->denied('invalid preference', 422, fn() => $pref('yes'));
        $base->denied('invalid operation', 422, fn() => $action($this->own->id, 'reply'));
        $html = $base->visit('/master-inbox')->getContent();
        $base->check('help list complete', substr_count($html, '<kbd>') === 8 && str_contains($html, 'isContentEditable'));
        $base->check('dialog outside the list', strpos($html, 'id="mi-keys"') > strpos($html, 'mi-body'));
        $pref('0');
        $base->denied('personal opt out blocks shortcuts', 404, fn() => $action($this->own->id, 'mine'));
        $base->check('opt in remains available', str_contains($base->visit('/master-inbox')->getContent(), 'Turn on for me'));
        auth()->setUser($this->restricted);
        $base->check('different account still enabled', $base->listing()['keys']);
        $base->denied('outside scope', 404, fn() => $action($this->outside->id, 'close'));
        auth()->setUser($this->admin);
        $pref('1');
        $html = $base->visit('/master-inbox?view_as='.$this->restricted->id)->getContent();
        $base->check('read only buttons absent', !str_contains($html, 'data-mi-quick="'));
        $base->denied('read only preference', 403, fn() => $pref('0'));
        $base->denied('read only action', 403, fn() => $action($this->own->id, 'close'));
        $base->visit('/master-inbox?view_as=0');
        $action($this->own->id, 'mine');
        $base->check('Core assign to acting user', $this->own->fresh()->user_id == $this->admin->id);
        $action($this->own->id, 'close');
        $base->check('Core close', $this->own->fresh()->status == Conversation::STATUS_CLOSED);
        $this->large();
        $base->check('one set of keys per visible row', substr_count($base->visit('/master-inbox')->getContent(), 'data-mi-quick="') === 50);
    }
}
