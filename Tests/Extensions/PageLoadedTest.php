<?php
/** Verify the public page event through the same GET requests as the inbox client. */
namespace Modules\MasterInbox\Tests\Extensions;

use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Compare every announced page with the rows actually returned to the viewer. */
final class PageLoadedTest extends FeatureTest
{
    private array $pages = [];
    private array $order = [];

    /** Record the decorated rows and permission scope before any extension renders. */
    public function loaded($rows, array $context): void
    {
        $this->order[] = 'page';
        $this->pages[] = [
            $rows->pluck('id')->all(),
            $context['effective_user']->id,
            $context['view_as_id'],
            $rows->every(static fn ($ticket) => isset($ticket->mi_last_activity_at)),
        ];
    }

    /** Observe the existing writable-only filter without changing its actions. */
    public function bulk(array $actions): array
    {
        $this->order[] = 'bulk';
        return $actions;
    }

    /** Cover pagination, empty pages, snapshots, repeated polling and read-only scope. */
    public function run(BaseTest $base): void
    {
        $this->start($base);
        $this->large();
        \Eventy::addAction('masterinbox.page_loaded', [$this, 'loaded'], 20, 2);
        \Eventy::addFilter('masterinbox.bulk_actions', [$this, 'bulk']);
        $ids = $this->page('/master-inbox?page=2');
        $base->check('only one complete second page', count($ids) === 50);
        $base->check('empty page still announced', $this->page('/master-inbox?page=999') === []);
        $this->switches(['refresh' => '1']);
        $first = $this->page('/master-inbox');
        $base->check('separate pages do not overlap', !array_intersect($first, $ids));
        $base->check('poll matches initial snapshot', $this->page('/master-inbox/refresh') === $first);
        $visible = $this->page('/master-inbox?view_as='.$this->restricted->id, true);
        $base->check('restricted page contains only visible tickets', in_array($this->own->id, $visible)
            && !in_array($this->outside->id, $visible));
        $base->check('poll preserves read-only scope', $this->page('/master-inbox/refresh', true) === $visible);
    }

    /** Reset observations per dispatch so duplicate events cannot pass on identical data. */
    private function page(string $path, bool $readonly = false): array
    {
        $this->pages = $this->order = [];
        $response = $this->base->visit($path);
        if ($path === '/master-inbox/refresh') {
            $ids = $response->getData(true)['parts']['order'];
        } else {
            preg_match_all('/<tr data-ticket="(\d+)"/', $response->getContent(), $matches);
            $ids = array_map('intval', $matches[1]);
        }
        $viewer = $readonly ? $this->restricted : $this->admin;
        $this->base->check($path.' once with decorated rows and scope before bulk',
            $response->getStatusCode() === 200
            && $this->order === ($readonly ? ['page'] : ['page', 'bulk'])
            && $this->pages === [[$ids, $viewer->id, $readonly ? $viewer->id : 0, true]]);
        return $ids;
    }
}
