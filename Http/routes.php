<?php

// All inbox routes require a session, authentication and the shared read-only guard.
Route::group(['middleware' => ['web', 'auth', \Modules\MasterInbox\Http\Middleware\InboxGuard::class], 'prefix' => 'master-inbox'], function () {
    Route::match(['GET', 'POST'], '/settings', 'Modules\MasterInbox\Http\Controllers\SettingsController@settings')
        ->name('master_inbox.settings');
    Route::post('/bulk', 'Modules\MasterInbox\Bulk\Controller@apply')->name('master_inbox.bulk');
    Route::get('/', 'Modules\MasterInbox\Http\Controllers\InboxController@index')
        ->name('master_inbox.index');
    Route::post('/hide-needs-attention/{conversation_id}', 'Modules\MasterInbox\Http\Controllers\InboxController@hideNeedsAttention')
        ->where('conversation_id', '[0-9]+')->name('master_inbox.hide_needs_attention');
});
