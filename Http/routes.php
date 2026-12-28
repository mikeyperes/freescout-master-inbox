<?php

Route::group(['middleware' => ['web', 'auth'], 'prefix' => 'master-inbox'], function () {
    Route::get('/', 'Modules\MasterInbox\Http\Controllers\MasterInboxController@index')
        ->name('master_inbox.index');
    Route::post('/hide-needs-attention/{conversation_id}', 'Modules\MasterInbox\Http\Controllers\MasterInboxController@hideNeedsAttention')
        ->name('master_inbox.hide_needs_attention');
});
