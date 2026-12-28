<?php

namespace Modules\MasterInbox\Entry;

use App\Folder;

/** A virtual link that Core can render with its own sidebar and dashboard templates. */
class Inbox extends Folder
{
    public $incrementing = false;
    protected $keyType = 'string';

    /** Use a nonnumeric key that cannot collide with a stored folder. */
    public static function link($mailbox, $count)
    {
        $link = new self();
        $link->id = 'masterinbox-'.$mailbox->id;
        $link->type = 'masterinbox';
        $link->mailbox_id = $mailbox->id;
        $link->active_count = $link->total_count = $count;
        return $link;
    }

    /** Direct the stock link to the inbox filtered to this mailbox. */
    public function url($mailbox_id)
    {
        return route('master_inbox.index', ['status' => 'inbox', 'mailbox' => $this->mailbox_id]);
    }

    /** Use the standard translated folder name. */
    public function getTypeName()
    {
        return __('Inbox');
    }

    /** Reuse Core's Inbox icon. */
    public function getTypeIcon()
    {
        return 'inbox';
    }

    /** No stored conversation pivot or waiting timestamp exists for this link. */
    public function isIndirect()
    {
        return true;
    }

    /** Both Core surfaces receive the same access-scoped aggregate. */
    public function getCount($folders = [])
    {
        return $this->active_count;
    }
}
