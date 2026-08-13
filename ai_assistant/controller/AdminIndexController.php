<?php
namespace addons\ai_assistant\controller;

// 加载路径引导（统一所有路径解析，不依赖 DOCUMENT_ROOT/CMF_ROOT/主题）
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

class AdminIndexController extends \app\admin\controller\PluginAdminBaseController
{
    private $ai_config_php;

    public function initialize()
    {
        parent::initialize();
        $this->ai_config_php = AI_CONFIG_FILE;
    }

    public function index()
    {
        $ai_vals = $this->readAiConfig();
        $knowledge = $this->readKnowledge();

        // 浮窗开关从 ewy_config.json 读取（路径由 bootstrap 解析）
        $ai_floating_enabled = ai_ewy_config()['ai_floating_enabled'] ?? 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->save();
        }

        $this->assign('ai_vals', $ai_vals);
        $this->assign('knowledge', $knowledge);
        $this->assign('ai_floating_enabled', $ai_floating_enabled);
        $this->assign('Title', 'AI智能助手设置');
        return $this->fetch("/index");
    }

    public function save()
    {
        $ai_vals = $this->readAiConfig();
        $knowledge = $this->readKnowledge();

        // 浮窗开关 → ewy_config.json
        $floating_enabled = isset($_POST['ai_floating_enabled']) ? 1 : 0;
        ai_ewy_config_write(['ai_floating_enabled' => $floating_enabled]);

        // OpenAI 配置 → ai_config.php
        $ai_content = file_get_contents($this->ai_config_php);
        foreach (['openai_key', 'openai_url', 'openai_model', 'openai_retry', 'openai_prompt'] as $k) {
            $val = $_POST[$k] ?? '';
            $val = str_replace("'", "\'", $val);
            $ai_content = preg_replace(
                "/'{$k}'\s*=>\s*'[^']*'/",
                "'{$k}' => '{$val}'",
                $ai_content
            );
            $ai_vals[$k] = $_POST[$k] ?? '';
        }

        // 多模型开关
        $multi_model = isset($_POST['openai_multi_model']) ? 'true' : 'false';
        $ai_content = preg_replace(
            "/'openai_multi_model'\s*=>\s*(true|false|1|0)/",
            "'openai_multi_model' => {$multi_model}",
            $ai_content
        );
        $ai_vals['openai_multi_model'] = ($multi_model === 'true');

        // 模型池
        $model_keys = $_POST['model_key'] ?? [];
        $model_urls = $_POST['model_url'] ?? [];
        $model_names = $_POST['model_name'] ?? [];
        $model_models = $_POST['model_model'] ?? [];
        $new_models = [];
        for ($i = 0; $i < count($model_keys); $i++) {
            $key = trim($model_keys[$i]);
            if ($key !== '') {
                $new_models[] = [
                    'key' => $key,
                    'url' => trim($model_urls[$i] ?? ''),
                    'model' => trim($model_models[$i] ?? ''),
                    'name' => trim($model_names[$i] ?? ''),
                ];
            }
        }
        $ai_vals['openai_models'] = $new_models;
        $new_models_code = $this->buildModelsCode($new_models);
        $ai_content = preg_replace(
            "/\s*(?:\/\/ MODELS_START\s*)?'openai_models'\s*=>\s*\[.*?\],\s*(?:\/\/ MODELS_END)?/s",
            "\n" . $new_models_code,
            $ai_content
        );

        // 用户鉴权 & 用量限制
        $auth_required = isset($_POST['auth_required']) ? 'true' : 'false';
        $ai_content = preg_replace(
            "/'auth_required'\s*=>\s*(true|false|1|0)/",
            "'auth_required' => {$auth_required}",
            $ai_content
        );
        $daily_limit = intval($_POST['daily_limit'] ?? 50);
        $ai_content = preg_replace(
            "/'daily_limit'\s*=>\s*\d+/",
            "'daily_limit' => {$daily_limit}",
            $ai_content
        );
        $ai_vals['auth_required'] = ($auth_required === 'true');
        $ai_vals['daily_limit'] = $daily_limit;

        // max_turns
        $max_turns = intval($_POST['max_turns'] ?? 10);
        $ai_content = preg_replace(
            "/'max_turns'\s*=>\s*\d+/",
            "'max_turns' => {$max_turns}",
            $ai_content
        );
        $ai_vals['max_turns'] = $max_turns;

        // 知识库
        $kw_keys = $_POST['kw_key'] ?? [];
        $kw_replies = $_POST['kw_reply'] ?? [];
        $new_knowledge = [];
        for ($i = 0; $i < count($kw_keys); $i++) {
            $key = trim($kw_keys[$i]);
            $reply = trim($kw_replies[$i]);
            if ($key !== '' && $reply !== '') {
                $new_knowledge[] = ['keyword' => $key, 'reply' => $reply];
            }
        }
        $knowledge = $new_knowledge;
        $new_kw_code = $this->buildKnowledgeCode($new_knowledge);
        $ai_content = preg_replace(
            "/\s*'knowledge'\s*=>\s*\[.*?\],\s*\n\s*\/\/ 快捷提问/s",
            "\n" . $new_kw_code . "\n\n    // 快捷提问",
            $ai_content
        );

        file_put_contents($this->ai_config_php, $ai_content);

        // 清除模板缓存（路径由 bootstrap 解析）
        if (is_dir(AI_RUNTIME_TEMP)) {
            foreach (glob(AI_RUNTIME_TEMP . '*.php') as $f) @unlink($f);
        }

        $this->assign('ai_vals', $ai_vals);
        $this->assign('knowledge', $knowledge);
        $this->assign('ai_floating_enabled', $floating_enabled);
        $this->assign('success_message', '配置已保存，缓存已清除');
        $this->assign('Title', 'AI智能助手设置');
        return $this->fetch("/index");
    }

    /**
     * 读取 AI 配置（直接 include，比 regex 解析更可靠）
     */
    private function readAiConfig()
    {
        $defaults = [
            'openai_key'         => '',
            'openai_url'         => 'https://api.openai.com/v1/chat/completions',
            'openai_model'       => 'gpt-3.5-turbo',
            'openai_retry'       => '3',
            'openai_multi_model' => false,
            'openai_prompt'      => '',
            'auth_required'      => true,
            'daily_limit'        => '50',
            'max_turns'          => '10',
            'openai_models'      => [],
        ];
        if (!is_file($this->ai_config_php)) return $defaults;
        $cfg = include $this->ai_config_php;
        if (!is_array($cfg)) return $defaults;
        return array_merge($defaults, $cfg);
    }

    /**
     * 读取知识库（regex 提取，保留管理员编辑的原文格式）
     */
    private function readKnowledge()
    {
        $knowledge = [];
        if (!is_file($this->ai_config_php)) return $knowledge;
        $content = file_get_contents($this->ai_config_php);
        if (!preg_match("/'knowledge'\s*=>\s*\[(.*?)\],\s*\n\s*\/\/ 快捷提问/s", $content, $m)) {
            if (!preg_match("/'knowledge'\s*=>\s*\[(.*?)\],/s", $content, $m)) {
                return $knowledge;
            }
        }
        $block = $m[1];
        if (preg_match_all("/'([^']+)'\s*=>\s*'((?:[^'\\\\]|\\\\')*)'/", $block, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m2) {
                $knowledge[] = ['keyword' => $m2[1], 'reply' => stripslashes($m2[2])];
            }
        }
        return $knowledge;
    }

    private function buildModelsCode($models)
    {
        $lines = [];
        $lines[] = "    // MODELS_START";
        $lines[] = "    'openai_models' => [";
        foreach ($models as $m) {
            $key = addcslashes($m['key'] ?? '', "'");
            $url = addcslashes($m['url'] ?? '', "'");
            $model = addcslashes($m['model'] ?? '', "'");
            $name = addcslashes($m['name'] ?? '', "'");
            $lines[] = "        ['key' => '{$key}', 'url' => '{$url}', 'model' => '{$model}', 'name' => '{$name}'],";
        }
        $lines[] = "    ],";
        $lines[] = "    // MODELS_END";
        return implode("\n", $lines);
    }

    private function buildKnowledgeCode($knowledge)
    {
        $lines = [];
        $lines[] = "    'knowledge' => [";
        foreach ($knowledge as $item) {
            $k = addcslashes($item['keyword'] ?? '', "'");
            $v = addcslashes($item['reply'] ?? '', "'");
            $v = str_replace("\n", "\\n", $v);
            $lines[] = "        '{$k}' => '{$v}',";
        }
        $lines[] = "        '宝塔'     => \$btScripts,";
        $lines[] = "    ],";
        return implode("\n", $lines);
    }
}
