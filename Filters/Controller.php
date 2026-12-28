<?php

namespace Modules\MasterInbox\Filters;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\Features;

/** Handle filters on list, bulk and saved-view requests through one input path. */
class Controller
{
    /** Accept only enabled fields and known options, ignoring optional blanks. */
    public function values(Request $request, array $definitions)
    {
        $values = [];
        $filters = $request->input('filters', []);
        abort_unless(is_array($filters) && !array_diff_key($filters, $definitions), 422);
        foreach ($filters as $key => $value) {
            if ($value === null) {
                continue;
            }
            abort_unless(is_string($value) && mb_strlen($value) <= 200, 422);
            if ($value !== '') {
                $options = $definitions[$key]['options'] ?? null;
                abort_if($options !== null && !array_key_exists($value, $options), 422);
                $values[$key] = $value;
            }
        }
        if (Features::enabled('filters')) {
            app(Fields::class)->validate($values);
        }
        return $values;
    }
}
