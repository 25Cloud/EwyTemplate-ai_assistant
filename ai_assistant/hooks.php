<?php

use think\facade\Route;

// Added by 叶淮璟 on 2026-08-14: provide a stable independent client-area page URL.
Route::get(
    'ai_assistant',
    '\\addons\\ai_assistant\\controller\\clientarea\\IndexController@index'
)->append([
    '_plugin' => 'ai_assistant',
    '_controller' => 'index',
    '_action' => 'index',
])->middleware('UserCheck');
