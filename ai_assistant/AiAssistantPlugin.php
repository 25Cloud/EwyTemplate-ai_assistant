<?php
namespace addons\ai_assistant;

class AiAssistantPlugin extends \app\admin\lib\Plugin
{
    public $info = [
        "name"        => "AiAssistant",
        "title"       => "AI智能助手",
        "description" => "为用户中心提供AI智能助手浮窗和独立对话页面",
        "status"      => 1,
        "author"      => "25y.cn",
        "version"     => "1.0.0",
        "module"      => "addons",
        "lang" => [
            "chinese"    => "AI智能助手",
            "chinese_tw" => "AI智能助手",
            "english"    => "AI Assistant"
        ]
    ];

    public function install()
    {
        return true;
    }

    public function uninstall()
    {
        return true;
    }
}
