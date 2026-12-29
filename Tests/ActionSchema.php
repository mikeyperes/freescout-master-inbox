<?php

namespace Modules\MasterInbox\Tests;

use Illuminate\Support\Facades\DB;

/** Add the minimal action schema and counter listener inside the in-memory application. */
class ActionSchema
{
    /** Never register customer delivery or staff notification listeners. */
    public static function install()
    {
        DB::statement('CREATE TABLE conversation_folder (conversation_id INTEGER, folder_id INTEGER)');
        DB::statement('CREATE TABLE attachments (id INTEGER PRIMARY KEY, thread_id INTEGER, file_name TEXT, file_dir TEXT, size INTEGER, embedded INTEGER, public INTEGER)');
        foreach (['conversations' => 'updated_at user_updated_at closed_at closed_by_user_id meta type threads_count',
            'threads' => 'user_id status action_type action_data source_via source_type created_by_user_id updated_at body edited_by_user_id edited_at has_attachments'] as $table => $fields) {
            foreach (explode(' ', $fields) as $column) {
                DB::statement("ALTER TABLE $table ADD $column");
            }
        }
        foreach ([\App\Events\ConversationStatusChanged::class, \App\Events\ConversationUserChanged::class] as $event) {
            app('events')->listen($event, \App\Listeners\UpdateMailboxCounters::class);
        }
    }
}
