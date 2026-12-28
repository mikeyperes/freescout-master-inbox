<?php

namespace Modules\MasterInbox\Refresh;

use App\User;

/** Read the Core viewer cache without entering a ticket or recording presence. */
class Presence
{
    /** Ignore this actor and entries beyond Core's 25-second viewer lifetime. */
    public function labels($rows)
    {
        $cache = \Cache::get('conv_view', []);
        $active = [];
        $ids = [];
        foreach ($rows as $row) {
            foreach ($cache[$row->id] ?? [] as $id => $viewer) {
                if ($id == auth()->id() || !isset($viewer['r'], $viewer['t']) || strtotime($viewer['t']) < time() - 25) {
                    continue;
                }
                $active[$row->id][$id] = $viewer['r'];
                $ids[$id] = true;
            }
        }
        $users = $ids ? User::whereIn('id', array_keys($ids))->where('status', User::STATUS_ACTIVE)
            ->get(['id', 'first_name', 'last_name'])->keyBy('id') : [];
        $labels = [];
        foreach ($active as $ticket => $people) {
            foreach ($people as $id => $replying) {
                if (isset($users[$id])) {
                    $labels[$ticket][] = __($replying ? ':name is replying' : ':name is viewing', ['name' => $users[$id]->getFullName()]);
                }
            }
        }
        return $labels;
    }
}
