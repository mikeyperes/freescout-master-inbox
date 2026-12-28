<?php

namespace Modules\MasterInbox\Http\Middleware;

use Closure;

/** Protect every module route, including the original hide action. */
class InboxGuard
{
    /** Refuse writes even if a client removes View As from the request. */
    public function handle($request, Closure $next)
    {
        abort_unless(auth()->check() && auth()->user()->isActive(), 403);
        $session = $request->session();
        $key = 'masterinbox_view_as';
        $selected = $session->get($key, 0);
        $view = $request->input('view_as', $selected);
        abort_if($selected && (string)$request->route()->getName() !== 'master_inbox.index'
            && (is_array($view) || (int)$view !== (int)$selected), 403);
        abort_unless(is_scalar($view) && ctype_digit((string)$view), 422);
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            // Summary: View As grants inspection only.
            // Issue: hiding a flag previously changed another person's state.
            // Solution: reject both explicit and session-based impersonated writes.
            abort_if($view || $selected || $request->query('view_as'), 403);
        } elseif ($request->route()->getName() === 'master_inbox.index') {
            if ($request->isMethod('GET') && $request->has('view_as') && !$view) {
                $session->forget($key);
            }
        }
        if ($view) {
            abort_unless(auth()->user()->isAdmin(), 403);
            $request->merge(['view_as' => $view]);
        }
        $response = $next($request);
        if ($view && $response->isSuccessful() && $request->route()->getName() === 'master_inbox.index') {
            $session->put($key, (int)$view);
        }
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
