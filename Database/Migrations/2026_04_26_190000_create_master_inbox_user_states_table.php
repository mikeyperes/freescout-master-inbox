<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMasterInboxUserStatesTable extends Migration
{
    public function up()
    {
        Schema::create('master_inbox_user_states', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('conversation_id');
            $table->timestamp('needs_attention_hidden_until')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'conversation_id'], 'mi_user_conversation_unique');
            $table->index('needs_attention_hidden_until', 'mi_hidden_until_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('master_inbox_user_states');
    }
}
