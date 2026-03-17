<?php

Route::group(['middleware' => ['web', 'auth'], 'prefix' => 'master-inbox'], function () {
    Route::get('/', 'Modules\MasterInbox\Http\Controllers\MasterInboxController@index')
        ->name('master_inbox.index');
});
