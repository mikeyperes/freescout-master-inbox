<?php

// All inbox routes require a session, authentication and the shared read-only guard.
Route::group(['middleware' => ['web', 'auth', \Modules\MasterInbox\Http\Middleware\InboxGuard::class], 'prefix' => 'master-inbox'], function () {
    Route::match(['GET', 'POST'], '/settings', 'Modules\MasterInbox\Http\Controllers\SettingsController@settings')
        ->name('master_inbox.settings');
    Route::post('/bulk', 'Modules\MasterInbox\Bulk\Controller@apply')->name('master_inbox.bulk');
    Route::post('/views', 'Modules\MasterInbox\Views\Controller@create')->name('master_inbox.views.create');
    Route::post('/views/{id}/remove', 'Modules\MasterInbox\Views\Controller@remove')
        ->where('id', '[1-9][0-9]{0,9}')->name('master_inbox.views.remove');
    Route::post('/snooze/{id}', 'Modules\MasterInbox\Snooze\Controller@change')->where('id', '[0-9]+')->name('master_inbox.snooze');
    Route::get('/refresh', 'Modules\MasterInbox\Refresh\Controller@changes')->name('master_inbox.refresh');
    Route::get('/preview/{id}', 'Modules\MasterInbox\Preview\Controller@show')->where('id', '[0-9]+')->name('master_inbox.preview');
    Route::post('/preview/{id}', 'Modules\MasterInbox\Preview\Controller@change')->where('id', '[0-9]+')->name('master_inbox.preview.change');
    Route::get('/notices', 'Modules\MasterInbox\Preview\Controller@notices')->name('master_inbox.notices');
    Route::post('/density', 'Modules\MasterInbox\Screen\Controller@density')->name('master_inbox.density');
    Route::post('/shortcuts', 'Modules\MasterInbox\Shortcuts\Controller@preference')->name('master_inbox.keys');
    Route::post('/shortcuts/{id}', 'Modules\MasterInbox\Shortcuts\Controller@change')->where('id', '[0-9]+')->name('master_inbox.quick');
    Route::get('/', 'Modules\MasterInbox\Http\Controllers\InboxController@index')
        ->name('master_inbox.index');
    Route::post('/hide-needs-attention/{conversation_id}', 'Modules\MasterInbox\Http\Controllers\InboxController@hideNeedsAttention')
        ->where('conversation_id', '[0-9]+')->name('master_inbox.hide_needs_attention');
});
