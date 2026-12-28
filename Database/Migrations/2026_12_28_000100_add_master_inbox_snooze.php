<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Extend personal flag state without replacing existing dismissals. */
class AddMasterInboxSnooze extends Migration
{
    /** Remember the deadline and the last customer thread visible at snooze time. */
    public function up()
    {
        Schema::table('master_inbox_user_states', function (Blueprint $table) {
            $table->dateTime('snoozed_until')->nullable();
            $table->unsignedInteger('snoozed_after_thread')->default(0);
        });
    }

    /** Leave the shared flag table intact on rollback. */
    public function down()
    {
        Schema::table('master_inbox_user_states', function (Blueprint $table) {
            $table->dropColumn(['snoozed_until', 'snoozed_after_thread']);
        });
    }
}
