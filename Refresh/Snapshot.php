<?php

namespace Modules\MasterInbox\Refresh;

/** Fingerprint one authorized page and return only changed fragments. */
class Snapshot
{
    /** Keep unchanged rows independent of the surrounding pagination and controls. */
    public function capture(array $data)
    {
        $data['viewers'] = app(Presence::class)->labels($data['conversations']);
        $data['fragment'] = true;
        $parts = [];
        foreach (['frame', 'title', 'bulk', 'menu'] as $key) {
            $parts[$key] = view('masterinbox::refresh.'.$key, $data)->render();
        }
        $order = [];
        foreach ($data['conversations'] as $ticket) {
            $order[] = $ticket->id;
            $parts['r'.$ticket->id] = view('masterinbox::partials.row', $data + ['ticket' => $ticket])->render();
        }
        $parts['order'] = $order;
        $versions = array_map(function ($part) {
            return substr(hash('sha256', serialize($part)), 0, 20);
        }, $parts);
        return compact('parts', 'versions');
    }

    /** Assemble initial HTML from exactly the fragments whose fingerprints the client receives. */
    public static function html($snapshot)
    {
        $parts = $snapshot['parts'];
        $rows = array_map(function ($id) use ($parts) { return $parts['r'.$id]; }, $parts['order']);
        return str_replace('<!--mi-rows-->', implode('', $rows), $parts['frame']);
    }

    /** Limit the client manifest and never use a client key to look up a ticket. */
    public function since($raw)
    {
        abort_unless(is_string($raw) && strlen($raw) <= 4096, 422);
        $known = json_decode($raw, true);
        abort_unless(is_array($known) && count($known) <= 55, 422);
        foreach ($known as $key => $hash) {
            abort_unless(preg_match('/^(frame|title|bulk|menu|order|r[1-9][0-9]{0,9})$/D', $key)
                && is_string($hash) && preg_match('/^[a-f0-9]{20}$/D', $hash), 422);
        }
        return $known;
    }

    /** Omit unchanged fragments, and use the new order to drop departed rows. */
    public function changes(array $current, array $known)
    {
        $versions = array_diff_assoc($current['versions'], $known);
        return ['versions' => $versions, 'parts' => array_intersect_key($current['parts'], $versions)];
    }
}
