<?php

namespace Modules\MasterInbox\Views;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\FolderQuery;
use Modules\MasterInbox\Services\Listing;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Turn validated criteria into folders, including the two built-in waiting views. */
class Catalog
{
    /** Validate on save and again on every load, dropping pagination, identity and sorting. */
    public function criteria(Request $request, array $context, array $extensions)
    {
        // A saved view may reference a built-in status, never another saved or exempt folder.
        $extensions['folders'] = [];
        $params = app(Listing::class)->parameters($request, $context, $extensions);
        return array_intersect_key($params, array_flip(['status', 'mailbox', 'q', 'filters']));
    }

    /** Keep private labels out of View As and hide stale results after a permission change. */
    public function folders(array $context, array $extensions)
    {
        $folders = [];
        foreach ($extensions['filters']['waiting']['options'] as $side => $label) {
            $folders['waiting_'.$side] = $this->definition($label, ['filters' => ['waiting' => $side]], $context, $extensions);
        }
        if (!$context['view_as_id']) {
            foreach (app(Repository::class)->all() as $row) {
                $folders['saved_'.$row->id] = $this->definition($row->name, json_decode($row->criteria, true), $context, $extensions)
                    + ['personal_id' => $row->id];
            }
        }
        return $folders;
    }

    /** Invalidated criteria match nothing and remain removable by their owner. */
    private function definition($label, $values, $context, $extensions)
    {
        try {
            abort_unless(is_array($values), 422);
            $params = $this->criteria(Request::create('/', 'GET', $values), $context, $extensions);
        } catch (HttpException $e) {
            if (!in_array($e->getStatusCode(), [404, 422], true)) {
                throw $e;
            }
            return ['label' => $label, 'unavailable' => true, 'apply' => function ($group) {
                $group->whereRaw('0 = 1');
            }];
        }
        return [
            'label' => $label, 'waiting' => isset($params['filters']['waiting']),
            'apply' => function ($group) use ($context, $params, $extensions) {
                app(FolderQuery::class)->criteria($group, $context, $params, $extensions);
            },
        ];
    }
}
