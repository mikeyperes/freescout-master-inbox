<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Store a private label and validated query parameters, never a ticket snapshot. */
class CreateMasterInboxViewsTable extends Migration
{
    /** Keep lookup and name uniqueness scoped to the owner. */
    public function up()
    {
        Schema::create('master_inbox_views', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('name', 80);
            $table->text('criteria');
            $table->unique(['user_id', 'name']);
        });
    }

    /** Remove only the module's saved-view table on explicit rollback. */
    public function down()
    {
        Schema::dropIfExists('master_inbox_views');
    }
}
