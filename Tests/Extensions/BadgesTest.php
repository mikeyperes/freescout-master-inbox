<?php

namespace Modules\MasterInbox\Tests\Extensions;

use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Exercise untrusted extension text and named badge tones through Blade. */
class BadgesTest extends FeatureTest
{
    private $on = false;

    /** Render multiple badges including malicious markup and a very long label. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $long = str_repeat('界', 120);
        \Eventy::addFilter('masterinbox.columns', function ($items) use ($long) {
            if ($this->on) {
                $items['plain'] = ['label' => 'Plain', 'value' => fn() => '<em>plain</em>'];
                $items['badges'] = ['label' => 'Badges', 'value' => fn() => [
                    ['label' => '<b>escaped</b>', 'tone' => 'mi-tone-1'],
                    ['label' => $long, 'tone' => '--mi-tone-12'],
                    ['label' => 'Neutral', 'tone' => 'mi-tone-99" onclick="bad'],
                    ['label' => ['invalid'], 'tone' => 'mi-tone-2'],
                ]];
            }
            return $items;
        });
        $base->check('disabled column absent', !str_contains($base->visit('/master-inbox')->getContent(), 'mi-cell-badges'));
        $this->on = true;
        auth()->setUser($this->restricted);
        $html = $base->visit('/master-inbox')->getContent();
        $base->check('plain text still escaped', str_contains($html, '&lt;em&gt;plain&lt;/em&gt;'));
        $base->check('several named badges', str_contains($html, 'mi-pill mi-tone-1"') && str_contains($html, 'mi-pill mi-tone-12"'));
        $base->check('badge labels escaped', str_contains($html, '&lt;b&gt;escaped&lt;/b&gt;') && !str_contains($html, '<b>escaped</b>'));
        $base->check('unknown tone is neutral', str_contains($html, 'mi-pill " title="Neutral"') && !str_contains($html, 'onclick="bad'));
        $css = file_get_contents(dirname(__DIR__, 2).'/Public/css/screen.css');
        $base->check('long label clipped with full title', str_contains($html, 'title="'.$long.'"><span class="mi-clip">'.$long)
            && str_contains($css, '.mi-clip { min-width: 0; overflow: hidden; text-overflow: ellipsis;') && str_contains($css, '.mi-pill { --_mark: var(--_tone, var(--mi-muted)); }'));
        $base->check('badge access remains scoped', substr_count($html, 'title="Neutral"') === $base->listing()['counts']['all']);
        auth()->setUser($this->admin);
        $this->large();
        $base->check('large list renders only one page of badges', substr_count($base->visit('/master-inbox')->getContent(), 'title="Neutral"') === 50);
    }
}
