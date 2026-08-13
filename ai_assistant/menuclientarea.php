<?php
// 修正 nav URL：shd_addon_url 会把 _plugin 转成数字ID，
// 但系统支持目录名，注册后立即修复。
register_shutdown_function(function () {
    \think\Db::name('nav')->where('plugin', 'AiAssistant')->update([
        'url' => 'addons?_plugin=ai_assistant&_controller=index&_action=index'
    ]);
});

return [["name" => "AI智能助手", "url" => "AiAssistant://Index/index", "fa_icon" => "bx bx-bot", "lang" => ["chinese" => "AI智能助手", "chinese_tw" => "AI智能助手", "english" => "AI Assistant"], "child" => []]];
