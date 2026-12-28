<?php

namespace Modules\MasterInbox\Views;

use Illuminate\Support\Facades\DB;

/** Isolate personal saved views by the authenticated owner on every operation. */
class Repository
{
    const MAX_VIEWS = 20;

    /** Only the signed-in account can list and change its definitions. */
    private function owned()
    {
        return DB::table('master_inbox_views')->where('user_id', auth()->id());
    }

    /** Read all definitions in one indexed lookup. */
    public function all()
    {
        return $this->owned()->orderBy('name')->get(['id', 'name', 'criteria']);
    }

    /** Bound the number of extra counts and serialize concurrent creates by one owner. */
    public function create($name, array $criteria)
    {
        abort_unless(is_string($name) && trim($name) !== '' && mb_strlen($name) <= 80, 422);
        $name = trim($name);
        $encoded = json_encode($criteria, JSON_UNESCAPED_UNICODE);
        abort_unless($encoded !== false && strlen($encoded) <= 65535, 422);
        return DB::transaction(function () use ($name, $encoded) {
            DB::table('users')->where('id', auth()->id())->lockForUpdate()->first();
            abort_if($this->owned()->count() >= self::MAX_VIEWS || $this->owned()->where('name', $name)->exists(), 422);
            return DB::table('master_inbox_views')->insertGetId([
                'user_id' => auth()->id(), 'name' => $name, 'criteria' => $encoded,
            ]);
        });
    }

    /** Do not distinguish someone else's view from a nonexistent one. */
    public function remove($id)
    {
        abort_unless($this->owned()->where('id', $id)->delete(), 404);
    }
}
