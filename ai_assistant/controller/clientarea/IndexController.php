<?php
namespace addons\ai_assistant\controller\clientarea;

class IndexController extends \app\home\controller\PluginHomeBaseController
{
    /**
     * 读取 AI 配置（仅从插件目录读取，已与主题彻底解耦）
     */
    protected function loadAiConfig()
    {
        $pluginConfig = dirname(__DIR__, 2) . '/config/ai_config.php';
        if (is_file($pluginConfig)) {
            $cfg = include $pluginConfig;
            if (is_array($cfg)) return $cfg;
        }
        return [
            'knowledge'        => ['默认' => 'AI配置未找到，请联系管理员设置。'],
            'quick_questions'  => [],
            'welcome_links'    => [],
            'page_url'         => '/addons?_plugin=ai_assistant&_controller=index&_action=index',
            'openai_key'       => '',
            'openai_url'       => 'https://api.openai.com/v1/chat/completions',
            'openai_model'     => 'gpt-3.5-turbo',
            'openai_retry'     => 3,
            'openai_multi_model' => false,
            'openai_models'    => [],
            'openai_prompt'    => '你是AI客服助手。用中文回答，简洁友好。',
            'auth_required'    => true,
            'daily_limit'      => 50,
            'max_turns'        => 10,
        ];
    }

    /**
     * 获取模型池（支持多模型 fallback）
     */
    protected function getModelPool($aiConfig)
    {
        $multi = !empty($aiConfig['openai_multi_model']);
        $pool = !empty($aiConfig['openai_models']) ? $aiConfig['openai_models'] : [];
        if ($multi && !empty($pool)) {
            return $pool;
        }
        // 单模型模式：使用主配置
        return [
            [
                'key' => $aiConfig['openai_key'] ?? '',
                'url' => $aiConfig['openai_url'] ?? 'https://api.openai.com/v1/chat/completions',
                'model' => $aiConfig['openai_model'] ?? 'gpt-3.5-turbo',
                'name' => '主模型',
            ],
        ];
    }

    public function index()
    {
        $action = request()->param('action', 'page');
        // 无需鉴权的健康检查接口
        if ($action === 'health') {
            header('Content-Type: application/json; charset=utf-8');
            $installed = false;
            try {
                $row = \think\Db::name('plugin')->where('name', 'AiAssistant')->where('status', 1)->find();
                $installed = !empty($row);
            } catch (\Exception $e) {}
            exit(json_encode([
                'status' => $installed ? 'ok' : 'not_installed',
                'plugin' => 'ai_assistant',
                'version' => '1.0.0',
                'time' => date('Y-m-d H:i:s'),
            ]));
        }
        if ($action === 'data') {
            return $this->dataApi();
        }
        if ($action === 'services') {
            return $this->userServices();
        }
        if ($action === 'departments') {
            return $this->ticketDepartments();
        }
        if ($action === 'sensitive') {
            return $this->sensitiveInfo();
        }
        if ($action === 'chat') {
            return $this->chatProxy();
        }
        if ($action === 'chat_stream') {
            return $this->chatStream();
        }
        if ($action === 'openapi') {
            return $this->openapiProxy();
        }
        if ($action === 'api_doc') {
            return $this->apiDoc();
        }
        if ($action === 'stats') {
            return $this->stats();
        }

        $aiConfig = $this->loadAiConfig();

        // 仅传知识库和快捷提问给前端，不传 Key
        $this->assign("Title", "AI智能助手");
        $this->assign("aiKnowledge", json_encode($aiConfig['knowledge'] ?? ['默认' => '知识库为空'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        $this->assign("aiQuickQuestions", json_encode($aiConfig['quick_questions'] ?? [], JSON_UNESCAPED_UNICODE));
        $this->assign("aiWelcomeLinks", json_encode($aiConfig['welcome_links'] ?? [], JSON_UNESCAPED_UNICODE));
        // Key 存 session 仅 proxy 端读取，前端永远拿不到
        session('ai_openai_key', $aiConfig['openai_key'] ?? '');
        session('ai_openai_url', $aiConfig['openai_url'] ?? 'https://api.openai.com/v1/chat/completions');
        session('ai_openai_model', $aiConfig['openai_model'] ?? 'gpt-3.5-turbo');
        session('ai_openai_retry', $aiConfig['openai_retry'] ?? 3);
        session('ai_openai_prompt', $aiConfig['openai_prompt'] ?? '');
        $this->assign("aiRetry", (int)($aiConfig['openai_retry'] ?? 3));
        $this->assign("aiMaxTurns", (int)($aiConfig['max_turns'] ?? 10));
        return $this->fetch("/index");
    }

    /**
     * 用户鉴权 — 返回 uid，未登录则输出错误并终止
     */
    protected function checkAuth()
    {
        $aiConfig = $this->loadAiConfig();
        if (empty($aiConfig['auth_required'])) {
            return intval(request()->uid ?? 0);
        }
        $uid = intval(request()->uid ?? 0);
        if (!$uid) {
            if (request()->param('action') === 'chat_stream') {
                header('Content-Type: text/event-stream; charset=utf-8');
                header('Cache-Control: no-cache');
                echo "data: " . json_encode(['error' => 'auth_required', 'msg' => '请先登录后再使用AI助手'], JSON_UNESCAPED_UNICODE) . "\n\n";
                echo "data: [DONE]\n\n";
            } else {
                echo json_encode(['status' => 401, 'msg' => '请先登录后再使用AI助手', 'code' => 'auth_required']);
            }
            exit;
        }
        return $uid;
    }

    /**
     * 单日用量限制 — 超出则输出错误并终止
     * @param int $uid 用户ID
     */
    protected function checkDailyLimit($uid)
    {
        if (!$uid) return; // 未登录用户不限制（auth_required=false时）
        $aiConfig = $this->loadAiConfig();
        $limit = intval($aiConfig['daily_limit'] ?? 0);
        if ($limit <= 0) return; // 不限制

        $date = date('Y-m-d');
        $dir = CMF_ROOT . 'data/ai_usage/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $file = $dir . $date . '_' . $uid . '.json';

        $count = 0;
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            $count = intval($data['count'] ?? 0);
        }

        if ($count >= $limit) {
            if (request()->param('action') === 'chat_stream') {
                header('Content-Type: text/event-stream; charset=utf-8');
                header('Cache-Control: no-cache');
                echo "data: " . json_encode(['error' => 'rate_limited', 'msg' => "今日AI请求次数已用完（{$limit}次/天），请明天再来"], JSON_UNESCAPED_UNICODE) . "\n\n";
                echo "data: [DONE]\n\n";
            } else {
                echo json_encode(['status' => 429, 'msg' => "今日AI请求次数已用完（{$limit}次/天），请明天再来", 'code' => 'rate_limited']);
            }
            exit;
        }

        // 递增计数
        $count++;
        file_put_contents($file, json_encode(['count' => $count, 'date' => $date, 'uid' => $uid]), LOCK_EX);
    }

    /**
     * 记录 Token 用量
     * @param int $uid 用户ID
     * @param int $promptTokens 输入token
     * @param int $completionTokens 输出token
     * @param string $model 模型名称
     */
    protected function logTokenUsage($uid, $promptTokens, $completionTokens, $model = '')
    {
        if (!$uid) return;
        $dir = CMF_ROOT . 'data/ai_usage/';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $date = date('Y-m-d');
        $file = $dir . 'tokens_' . $date . '.json';
        $records = [];
        if (file_exists($file)) {
            $records = json_decode(file_get_contents($file), true) ?: [];
        }
        $records[] = [
            'uid' => $uid,
            'input' => intval($promptTokens),
            'output' => intval($completionTokens),
            'model' => $model,
            'time' => time(),
        ];
        file_put_contents($file, json_encode($records), LOCK_EX);
    }

    /**
     * 知识库兜底 — 暴露给前端调用
     * GET /addons?_plugin=ai_assistant&_controller=index&_action=index&action=chat&fallback=1
     * POST body: {"q":"用户问题"}
     */
    protected function chatProxy()
    {
        $uid = $this->checkAuth();
        $this->checkDailyLimit($uid);

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Content-Type: application/json; charset=utf-8');
        if (request()->isOptions()) exit;

        if (request()->param('fallback')) {
            $q = input('post.q', '');
            $aiConfig = $this->loadAiConfig();
            $k = $aiConfig['knowledge'] ?? [];
            $qLower = mb_strtolower($q);
            foreach ($k as $key => $val) {
                if (mb_strpos($qLower, mb_strtolower($key)) !== false) {
                    echo json_encode(['text' => $val], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                    exit;
                }
            }
            echo json_encode(['text' => $k['默认'] ?? '抱歉，我不太明白您的问题。'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            exit;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $messages = $body['messages'] ?? [];

        $aiConfig = $this->loadAiConfig();
        $prompt = $aiConfig['openai_prompt'] ?? '';

        $knowledge = $aiConfig['knowledge'] ?? [];
        if (!empty($knowledge)) {
            $prompt .= "\n\n【内部知识库 — 优先参考回答】\n";
            foreach ($knowledge as $k => $v) {
                $v = mb_strlen($v) > 300 ? mb_substr($v, 0, 300) . '...' : $v;
                $prompt .= "- {$k}: {$v}\n";
            }
        }

        $modelPool = $this->getModelPool($aiConfig);
        $allEmpty = true;
        foreach ($modelPool as $m) {
            if (!empty($m['key'])) { $allEmpty = false; break; }
        }
        if ($allEmpty) {
            echo json_encode(['text' => '', 'fallback' => true], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            exit;
        }

        array_unshift($messages, ['role' => 'system', 'content' => $prompt]);

        $lastError = '';
        foreach ($modelPool as $idx => $m) {
            if (empty($m['key']) || empty($m['url'])) continue;
            $ch = curl_init($m['url']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $m['key'],
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'model' => $m['model'],
                    'messages' => $messages,
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 60,
            ]);
            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $data = json_decode($resp, true);
                $text = $data['choices'][0]['message']['content'] ?? '';
                // 记录 token 用量
                $usage = $data['usage'] ?? [];
                $this->logTokenUsage($uid, $usage['prompt_tokens'] ?? 0, $usage['completion_tokens'] ?? 0, $m['model'] ?? '');
                echo json_encode(['text' => $text], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                exit;
            }
            $lastError = '模型 ' . ($m['name'] ?? ($idx + 1)) . ' 失败(' . $httpCode . ')';
        }

        echo json_encode(['text' => '', 'fallback' => true, 'error' => $lastError], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * SSE 流式代理
     * POST /addons?_plugin=ai_assistant&_controller=index&_action=index&action=chat_stream
     * Body: {"messages": [...]}
     */
    protected function chatStream()
    {
        $uid = $this->checkAuth();
        $this->checkDailyLimit($uid);

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');
        if (request()->isOptions()) exit;

        while (ob_get_level()) ob_end_clean();

        $body = json_decode(file_get_contents('php://input'), true);
        $messages = $body['messages'] ?? [];

        $aiConfig = $this->loadAiConfig();
        $prompt = $aiConfig['openai_prompt'] ?? '';

        // 注入知识库
        $knowledge = $aiConfig['knowledge'] ?? [];
        if (!empty($knowledge)) {
            $prompt .= "\n\n【内部知识库 — 优先参考回答】\n";
            foreach ($knowledge as $k => $v) {
                $v = mb_strlen($v) > 300 ? mb_substr($v, 0, 300) . '...' : $v;
                $prompt .= "- {$k}: {$v}\n";
            }
        }

        $modelPool = $this->getModelPool($aiConfig);
        $allEmpty = true;
        foreach ($modelPool as $m) {
            if (!empty($m['key'])) { $allEmpty = false; break; }
        }
        if ($allEmpty) {
            echo "data: " . json_encode(['done' => true, 'fallback' => true]) . "\n\n";
            flush();
            exit;
        }

        array_unshift($messages, ['role' => 'system', 'content' => $prompt]);

        $lastError = '';
        foreach ($modelPool as $idx => $m) {
            if (empty($m['key']) || empty($m['url'])) continue;

            $lineBuf = '';
            $hasDelta = false;
            $streamPromptTokens = 0;
            $streamCompletionTokens = 0;

            $ch = curl_init($m['url']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $m['key'],
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'model' => $m['model'],
                    'messages' => $messages,
                    'stream' => true,
                    'stream_options' => ['include_usage' => true],
                ]),
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_TIMEOUT => 120,
                CURLOPT_WRITEFUNCTION => function ($ch, $data) use (&$lineBuf, &$hasDelta, &$streamPromptTokens, &$streamCompletionTokens) {
                    $lineBuf .= $data;
                    while (($pos = strpos($lineBuf, "\n")) !== false) {
                        $line = trim(substr($lineBuf, 0, $pos));
                        $lineBuf = substr($lineBuf, $pos + 1);
                        if ($line === '' || $line[0] !== 'd' || strpos($line, 'data:') !== 0) continue;
                        $json = trim(substr($line, 5));
                        if ($json === '[DONE]') {
                            echo "data: " . json_encode(['done' => true]) . "\n\n";
                            flush();
                            return strlen($data);
                        }
                        $parsed = json_decode($json, true);
                        if (!$parsed) continue;
                        // 提取 usage（最后一个 chunk）
                        if (isset($parsed['usage'])) {
                            $streamPromptTokens = $parsed['usage']['prompt_tokens'] ?? 0;
                            $streamCompletionTokens = $parsed['usage']['completion_tokens'] ?? 0;
                        }
                        if (!isset($parsed['choices'][0]['delta']['content'])) continue;
                        $delta = $parsed['choices'][0]['delta']['content'];
                        if ($delta !== '') {
                            $hasDelta = true;
                            echo "data: " . json_encode(['delta' => $delta]) . "\n\n";
                            flush();
                        }
                    }
                    return strlen($data);
                },
            ]);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $hasDelta) {
                $this->logTokenUsage($uid, $streamPromptTokens, $streamCompletionTokens, $m['model'] ?? '');
                echo "data: " . json_encode(['done' => true]) . "\n\n";
                flush();
                exit;
            }
            $lastError = '模型 ' . ($m['name'] ?? ($idx + 1)) . ' 失败(' . $httpCode . ')';
        }

        echo "data: " . json_encode(['done' => true, 'fallback' => true, 'error' => $lastError]) . "\n\n";
        flush();
        exit;
    }

    /**
     * AI工具数据API — 供前端JSON tool调用
     */
    protected function dataApi()
    {
        $uid = $this->checkAuth();
        $this->checkDailyLimit($uid);

        $type = request()->param('type', '');
        $gid = intval(request()->param('gid', 0));
        $pid = intval(request()->param('id', 0));

        header('Access-Control-Allow-Origin: *');
        header('Content-Type: application/json; charset=utf-8');

        switch ($type) {
            case 'categories':
                // 获取被隐藏的一级分组ID，其下属二级分组全部排除
                $hiddenFirstGids = \think\Db::name('product_first_groups')
                    ->where('hidden', 1)
                    ->column('id');
                $query = \think\Db::name('product_groups')
                    ->field('id,name,headline,tagline,gid')
                    ->where('hidden', 0)
                    ->order('order', 'asc');
                if (!empty($hiddenFirstGids)) {
                    $query->whereNotIn('gid', $hiddenFirstGids);
                }
                $list = $query->select()->toArray();
                foreach ($list as &$g) {
                    $g['fields'] = $this->getGroupCustomfields($g['id']);
                }
                echo json_encode(['code' => 0, 'data' => $list], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                exit;

            case 'products':
                if (!$gid) { echo json_encode(['code' => 1, 'msg' => '缺少gid'], JSON_UNESCAPED_UNICODE); exit; }
                // 检查该二级分组所属的一级分组是否被隐藏
                $pg = \think\Db::name('product_groups')->field('id,gid')->where('id', $gid)->find();
                if (!$pg) { echo json_encode(['code' => 1, 'msg' => '分组不存在'], JSON_UNESCAPED_UNICODE); exit; }
                if ($pg['gid']) {
                    $fg = \think\Db::name('product_first_groups')->where('id', $pg['gid'])->where('hidden', 1)->find();
                    if ($fg) { echo json_encode(['code' => 1, 'msg' => '产品已下架'], JSON_UNESCAPED_UNICODE); exit; }
                }
                $list = $this->getProductsByGid($gid);
                echo json_encode(['code' => 0, 'data' => $list, 'gid' => $gid], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                exit;

            case 'product':
                if (!$pid) { echo json_encode(['code' => 1, 'msg' => '缺少id'], JSON_UNESCAPED_UNICODE); exit; }
                $p = \think\Db::name('products')
                    ->field('id,type,name,description,pay_type,pay_method,gid,qty,stock_control')
                    ->where('id', $pid)
                    ->find();
                if (!$p) { echo json_encode(['code' => 1, 'msg' => '产品不存在'], JSON_UNESCAPED_UNICODE); exit; }
                // 检查产品所属二级分组及其一级分组是否被隐藏
                if ($p['gid']) {
                    $pg = \think\Db::name('product_groups')->field('id,gid,hidden')->where('id', $p['gid'])->find();
                    if (!$pg || $pg['hidden'] == 1) { echo json_encode(['code' => 1, 'msg' => '产品已下架'], JSON_UNESCAPED_UNICODE); exit; }
                    if ($pg['gid']) {
                        $fg = \think\Db::name('product_first_groups')->where('id', $pg['gid'])->where('hidden', 1)->find();
                        if ($fg) { echo json_encode(['code' => 1, 'msg' => '产品已下架'], JSON_UNESCAPED_UNICODE); exit; }
                    }
                }
                // 使用购物车controller的格式化函数渲染描述HTML
                $descRaw = html_entity_decode($p['description'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $descHtml = $this->formatProductDescription($descRaw);
                if (!$descHtml) {
                    $sdesc = $this->formatSingleLineDescription($descRaw);
                    $descHtml = $sdesc !== null ? $sdesc : $descRaw;
                }
                $p['description_html'] = $descHtml;
                $p['pricing'] = $this->getProductPricing($pid);
                // 获取分组自定义字段（含cpu/slogan/tip等）
                $p['group_fields'] = $this->getGroupCustomfields($p['gid']);
                // 获取分组基础信息（name, headline, tagline, fid）
                $group = \think\Db::name('product_groups')
                    ->where('id', $p['gid'])
                    ->where('hidden', 0)
                    ->field('id,name,headline,tagline,gid as fid')
                    ->find();
                if ($group) {
                    $p['group_info'] = $group;
                    $p['group_url'] = '/buy/' . ($group['fid'] ?: '') . '/' . $group['id'];
                }
                $p['buy_url'] = '/configure/' . $p['id'];
                echo json_encode(['code' => 0, 'data' => $p], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                exit;

            case 'get_all':
                $categories = \think\Db::name('product_groups')
                    ->field('id,name,headline,tagline')
                    ->where('hidden', 0)
                    ->order('order', 'asc')
                    ->select()
                    ->toArray();
                foreach ($categories as &$g) {
                    $g['fields'] = $this->getGroupCustomfields($g['id']);
                    $g['products'] = $this->getProductsByGid($g['id']);
                }
                echo json_encode(['code' => 0, 'data' => $categories], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                exit;

            default:
                echo json_encode(['code' => 1, 'msg' => '未知type'], JSON_UNESCAPED_UNICODE);
                exit;
        }
    }

    /**
     * 获取用户产品列表（不含敏感信息）
     */
    protected function userServices()
    {
        $uid = intval(request()->uid ?? 0);
        if (!$uid) {
            echo json_encode(['code' => 401, 'msg' => '请登录']);
            exit;
        }
        $list = \think\Db::name('host')
            ->alias('h')
            ->field('h.id,h.productid,p.name as product_name,h.domain,h.domainstatus,h.billingcycle')
            ->leftJoin('products p', 'p.id=h.productid')
            ->where('h.uid', $uid)
            ->whereIn('h.domainstatus', ['Pending', 'Active', 'Suspended'])
            ->order('h.id', 'desc')
            ->select()
            ->toArray();
        echo json_encode(['code' => 0, 'data' => $list], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 获取工单部门列表
     */
    protected function ticketDepartments()
    {
        $depart = \think\Db::name('ticket_department')
            ->field('id,name,description')
            ->where('hidden', 0)
            ->select()
            ->toArray();
        echo json_encode(['code' => 0, 'data' => $depart], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 获取产品敏感信息（IP/用户名/密码等，需验证所有权）
     */
    protected function sensitiveInfo()
    {
        $uid = intval(request()->uid ?? 0);
        $sid = intval(request()->param('id', 0));
        if (!$uid || !$sid) {
            echo json_encode(['code' => 1, 'msg' => '参数错误']);
            exit;
        }
        $host = \think\Db::name('host')
            ->field('id,domain,dedicatedip,username,password,port')
            ->where('id', $sid)
            ->where('uid', $uid)
            ->find();
        if (!$host) {
            echo json_encode(['code' => 1, 'msg' => '服务不存在或不属于您']);
            exit;
        }
        // 抹掉为空的字段
        foreach (['username', 'password', 'port', 'dedicatedip'] as $f) {
            if (empty($host[$f])) $host[$f] = '(未设置)';
        }
        echo json_encode(['code' => 0, 'data' => $host], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 获取分组自定义字段（slogan/tip/cpu/badge等）
     */
    protected function getGroupCustomfields($gid)
    {
        $rows = \think\Db::name('product_groups_customfields')
            ->field('name,value')
            ->where('relid', $gid)
            ->select()
            ->toArray();
        $fields = [];
        foreach ($rows as $r) {
            $fields[$r['name']] = $r['value'];
        }
        return $fields;
    }

    /**
     * 获取某分组下的产品列表（含价格和自定义字段）
     */
    protected function getProductsByGid($gid)
    {
        $products = \think\Db::name('products')
            ->field('id,type,name,description,pay_type,pay_method,gid,qty,stock_control')
            ->where('hidden', 0)
            ->where('retired', 0)
            ->where('gid', $gid)
            ->order('order', 'asc')
            ->select()
            ->toArray();

        foreach ($products as &$p) {
            $descRaw = html_entity_decode($p['description'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $descHtml = $this->formatProductDescription($descRaw);
            if (!$descHtml) {
                $sdesc = $this->formatSingleLineDescription($descRaw);
                $descHtml = $sdesc !== null ? $sdesc : $descRaw;
            }
            $p['description_html'] = $descHtml;
            $p['pricing'] = $this->getProductPricing($p['id']);
            $p['buy_url'] = '/configure/' . $p['id'];
        }
        return $products;
    }

    /**
     * 获取产品定价（过滤零值，仅返回有效价格周期）
     */
    protected function getProductPricing($pid)
    {
        $currencyId = \think\Db::name('currencies')->where('default', 1)->value('id');
        $row = \think\Db::name('pricing')
            ->where('type', 'product')
            ->where('relid', $pid)
            ->where('currency', $currencyId)
            ->find();
        if (!$row) return null;

        $priceFields = ['hour','day','ontrial','monthly','quarterly','semiannually',
            'annually','biennially','triennially','fourly','fively','sixly',
            'sevenly','eightly','ninely','tenly','onetime'];
        $setupFields = ['hsetupfee','dsetupfee','ontrialfee','msetupfee','qsetupfee',
            'ssetupfee','asetupfee','bsetupfee','tsetupfee','osetupfee'];

        $pricing = [];
        foreach ($priceFields as $f) {
            if (isset($row[$f]) && is_numeric($row[$f]) && floatval($row[$f]) >= 0) {
                $pricing[$f] = floatval($row[$f]);
            }
        }
        foreach ($setupFields as $f) {
            if (isset($row[$f]) && is_numeric($row[$f]) && floatval($row[$f]) > 0) {
                $pricing[$f] = floatval($row[$f]);
            }
        }
        return $pricing;
    }

    /**
     * 获取产品自定义字段（订购页可见的）
     */
    protected function getProductCustomfields($pid)
    {
        return \think\Db::name('customfields')
            ->field('fieldname,description,fieldtype,fieldoptions')
            ->where('type', 'product')
            ->where('relid', $pid)
            ->where('adminonly', 0)
            ->where('showorder', 1)
            ->order('sortorder', 'desc')
            ->select()
            ->toArray();
    }

    /**
     * 格式化产品描述（HTML格式，含<li>等标签）
     */
    protected function formatProductDescription($description)
    {
        $hardware_whitelist = ['CPU', '内存', '硬盘', 'SSD', 'IPv4', '流量', '带宽'];
        $pattern1 = '/<li>([^：:]+)[：:]\s*(.*?)<\/li>/u';
        $replacement1 = '<div class="content-item"><span class="label-text">$1</span><span class="value-text">$2</span></div>';
        $pattern2 = '/<b>([^：:]+)[：:]\s*<\/b>(.*?)<br>/u';
        $replacement2 = '<div class="content-item"><span class="label-text">$1</span><span class="value-text">$2</span></div>';
        $pattern3 = '/([^\s]+)\s+([^\n<]+?)<br>/u';
        $description = preg_replace($pattern1, $replacement1, $description);
        $description = preg_replace($pattern2, $replacement2, $description);
        if (preg_match_all($pattern3, $description, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $value = $match[1];
                $label = $match[2];
                if (in_array($label, $hardware_whitelist)) {
                    $replacement = '<div class="content-item"><span class="label-text">' . $label . '</span><span class="value-text">' . $value . '</span></div>';
                    $description = str_replace($match[0], $replacement, $description);
                }
            }
        }
        return $description;
    }

    /**
     * 格式化单行产品简介（|分隔格式）
     */
    protected function formatSingleLineDescription($description)
    {
        $desc = trim($description);
        if (empty($desc)) return null;

        if (preg_match('/<[a-zA-Z\/]/', $desc)) {
            if (substr_count(strtolower($desc), '<p') <= 1 && substr_count(strtolower($desc), '</p>') <= 1) {
                $plainText = trim(strip_tags($desc));
                $plainText = html_entity_decode($plainText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $desc = $plainText;
            } else {
                return null;
            }
        }

        $desc = preg_replace('/[\r\n]+/', ' ', $desc);
        $desc = preg_replace('/\s{2,}/', ' ', trim($desc));
        if (strpos($desc, '|') === false && mb_strpos($desc, '｜') === false) return null;

        $normalized = str_replace('｜', '|', $desc);
        $parts = explode('|', $normalized);
        $mainContent = trim(array_shift($parts));
        $tags = array_values(array_filter(array_map('trim', $parts)));

        $kvCount = preg_match_all('/[\x{4e00}-\x{9fa5}A-Za-z][^\s:|：]*\s*[：:]\s*\S/u', $mainContent);
        $isKVFormat = ($kvCount >= 2);

        $specsHtml = '';
        if ($isKVFormat) {
            $items = $this->parseDescKVPairs($mainContent);
            if (!empty($items)) {
                $specsHtml = '<div class="sdesc-kv">';
                foreach ($items as $item) {
                    $specsHtml .= '<div class="sdesc-kv-item">';
                    $specsHtml .= '<span class="sdesc-kv-label">' . htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8', false) . '</span>';
                    $specsHtml .= '<span class="sdesc-kv-value">' . htmlspecialchars($item['value'], ENT_QUOTES, 'UTF-8', false) . '</span>';
                    $specsHtml .= '</div>';
                }
                $specsHtml .= '</div>';
            }
        } else {
            $specs = $this->mergeAndSplitSpecs($mainContent);
            if (!empty($specs)) {
                $parsed = $this->parseSpecsToTable($specs);
                if (!empty($parsed['rows'])) {
                    $specsHtml = '<div class="sdesc-table">';
                    foreach ($parsed['rows'] as $row) {
                        $specsHtml .= '<div class="sdesc-row">';
                        $specsHtml .= '<span class="sdesc-label">' . htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8', false) . '</span>';
                        $specsHtml .= '<span class="sdesc-value">' . htmlspecialchars($row['value'], ENT_QUOTES, 'UTF-8', false) . '</span>';
                        if (!empty($row['badge'])) {
                            $specsHtml .= '<span class="sdesc-badge">' . htmlspecialchars($row['badge'], ENT_QUOTES, 'UTF-8', false) . '</span>';
                        }
                        $specsHtml .= '</div>';
                    }
                    $specsHtml .= '</div>';
                }
                if (!empty($parsed['extraTags'])) {
                    $tags = array_merge($parsed['extraTags'], $tags);
                }
            }
        }

        $tagsHtml = '';
        if (!empty($tags)) {
            $tagsHtml = '<div class="sdesc-tags">';
            foreach ($tags as $tag) {
                if ($tag !== '') {
                    $tagsHtml .= '<span class="sdesc-tag">' . htmlspecialchars($tag, ENT_QUOTES, 'UTF-8', false) . '</span>';
                }
            }
            $tagsHtml .= '</div>';
        }

        if (empty($specsHtml) && empty($tagsHtml)) return null;
        return '<div class="sdesc-wrapper">' . $specsHtml . $tagsHtml . '</div>';
    }

    protected function parseDescKVPairs($text)
    {
        $pattern = '/\s+(?=[\x{4e00}-\x{9fa5}A-Za-z][\x{4e00}-\x{9fa5}A-Za-z0-9_\-\/]*\s*[：:])/u';
        $parts = preg_split($pattern, trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $items = [];
        foreach ($parts as $part) {
            if (preg_match('/^([\x{4e00}-\x{9fa5}A-Za-z][\x{4e00}-\x{9fa5}A-Za-z0-9_\-\/]*)\s*[：:]\s*(.*)/su', $part, $m)) {
                $key = trim($m[1]);
                $value = trim($m[2]);
                if ($key !== '') {
                    $items[] = ['key' => $key, 'value' => ($value !== '' ? $value : '—')];
                }
            }
        }
        return $items;
    }

    protected function parseSpecsToTable($specs)
    {
        $rows = [];
        $extraTags = [];
        foreach ($specs as $spec) {
            if (preg_match('/^([\x{4e00}-\x{9fa5}]{2,})(.+)$/u', $spec, $m)) {
                $label = $m[1];
                $rawValue = trim($m[2]);
                if (preg_match('/^\d/', $rawValue)) {
                    $badge = '';
                    if (preg_match('/^([\dA-Za-z.]+(?:\s+[A-Za-z][A-Za-z0-9]*)*)\s*([\x{4e00}-\x{9fa5}].*)$/u', $rawValue, $vm)) {
                        $rawValue = trim($vm[1]);
                        $badge = trim($vm[2]);
                    }
                    $rows[] = ['label' => $label, 'value' => $rawValue, 'badge' => $badge];
                } else {
                    $extraTags[] = $spec;
                }
            } elseif (preg_match('/^[\dA-Za-z]/', $spec) && !empty($rows)) {
                $lastIdx = count($rows) - 1;
                if (preg_match('/^([\dA-Za-z.]+(?:\s+[A-Za-z][A-Za-z0-9]*)*)\s*([\x{4e00}-\x{9fa5}].*)$/u', $spec, $vm)) {
                    $rows[$lastIdx]['value'] .= ' ' . trim($vm[1]);
                    if (!empty(trim($vm[2]))) {
                        $rows[$lastIdx]['badge'] = trim($vm[2]);
                    }
                } else {
                    $rows[$lastIdx]['value'] .= ' ' . $spec;
                }
            } else {
                $extraTags[] = $spec;
            }
        }
        return ['rows' => $rows, 'extraTags' => $extraTags];
    }

    protected function mergeAndSplitSpecs($text)
    {
        $tokens = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $merged = [];
        $i = 0;
        $count = count($tokens);
        while ($i < $count) {
            $token = $tokens[$i];
            $current = '';
            if (mb_strlen($token, 'UTF-8') === 1 && preg_match('/[\x{4e00}-\x{9fa5}]/u', $token)) {
                if ($i + 1 < $count) {
                    $current = $token . $tokens[$i + 1];
                    $i += 2;
                } else {
                    $current = $token;
                    $i++;
                }
            } else {
                $current = $token;
                $i++;
            }
            while ($i < $count && preg_match('/^[A-Za-z][A-Za-z0-9]{1,6}$/i', $tokens[$i])) {
                $after = ($i + 1 < $count) ? $tokens[$i + 1] : '';
                if (empty($after) || preg_match('/^[\x{4e00}-\x{9fa5}]/u', $after)) {
                    $current .= ' ' . $tokens[$i];
                    $i++;
                } else {
                    break;
                }
            }
            if (trim($current) !== '') {
                $merged[] = $current;
            }
        }
        return $merged;
    }

    /**
     * OpenAPI 文档查询 — AI 查看接口文档
     * POST action=api_doc
     * Body: { "module": "Ticket" }
     * 无参数时返回模块列表
     */
    protected function apiDoc()
    {
        header('Content-Type: application/json; charset=utf-8');
        $module = request()->post('module', '');
        $docDir = dirname($_SERVER['DOCUMENT_ROOT']) . '/app/openapi/documents/json/';

        if (empty($module)) {
            // 返回所有可用模块列表
            $modules = [];
            $files = glob($docDir . '*.php');
            foreach ($files as $f) {
                $name = basename($f, '.php');
                if ($name === 'Demo') continue;
                try {
                    $data = include $f;
                    $modules[] = ['module' => $name, 'title' => $data['title'] ?? $name, 'count' => count($data['item'] ?? [])];
                } catch (\Exception $e) {}
            }
            exit(json_encode(['status' => 200, 'data' => $modules]));
        }

        // 安全校验：只允许字母和下划线
        if (!preg_match('/^[A-Za-z_]+$/', $module)) {
            exit(json_encode(['status' => 400, 'msg' => '无效模块名']));
        }
        $file = $docDir . $module . '.php';
        if (!file_exists($file)) {
            exit(json_encode(['status' => 404, 'msg' => '文档不存在']));
        }

        $data = include $file;
        $result = ['title' => $data['title'] ?? $module, 'items' => []];
        foreach (($data['item'] ?? []) as $key => $item) {
            $endpoint = [
                'name' => $key,
                'title' => $item['title'] ?? '',
                'desc' => $item['desc'] ?? '',
                'url' => $item['url'] ?? '',
                'method' => $item['method'] ?? 'GET',
                'auth' => $item['auth'] ?? '',
            ];
            // 简化参数：只取 name/type/require/desc
            $endpoint['params'] = array_map(function ($p) {
                return ['name' => $p['name'], 'type' => $p['type'], 'require' => $p['require'] ?? '', 'desc' => $p['desc'] ?? ''];
            }, $item['param'] ?? []);
            $endpoint['return'] = array_map(function ($r) {
                return ['name' => $r['name'], 'type' => $r['type'], 'desc' => $r['desc'] ?? ''];
            }, $item['return'] ?? []);
            $result['items'][] = $endpoint;
        }
        exit(json_encode(['status' => 200, 'data' => $result]));
    }

    /**
     * Token 统计接口
     * GET action=stats&days=7
     * 返回: 总用量/每日用量/用户排行/模型分布
     */
    protected function stats()
    {
        header('Content-Type: application/json; charset=utf-8');
        $days = max(1, min(90, intval(request()->get('days', 7))));
        $dir = CMF_ROOT . 'data/ai_usage/';
        $today = strtotime('today');
        $totalInput = 0; $totalOutput = 0; $totalRequests = 0;
        $dailyStats = []; $userStats = []; $modelStats = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', $today - $i * 86400);
            $file = $dir . 'tokens_' . $date . '.json';
            $dailyInput = 0; $dailyOutput = 0; $dailyCount = 0;
            if (file_exists($file)) {
                $records = json_decode(file_get_contents($file), true) ?: [];
                foreach ($records as $r) {
                    $di = intval($r['input'] ?? 0);
                    $do = intval($r['output'] ?? 0);
                    $dailyInput += $di; $dailyOutput += $do; $dailyCount++;
                    $totalInput += $di; $totalOutput += $do; $totalRequests++;
                    // 用户统计
                    $uid = $r['uid'] ?? 0;
                    if (!isset($userStats[$uid])) $userStats[$uid] = ['input' => 0, 'output' => 0, 'requests' => 0];
                    $userStats[$uid]['input'] += $di;
                    $userStats[$uid]['output'] += $do;
                    $userStats[$uid]['requests']++;
                    // 模型统计
                    $model = $r['model'] ?? 'unknown';
                    if (!isset($modelStats[$model])) $modelStats[$model] = ['input' => 0, 'output' => 0, 'requests' => 0];
                    $modelStats[$model]['input'] += $di;
                    $modelStats[$model]['output'] += $do;
                    $modelStats[$model]['requests']++;
                }
            }
            $dailyStats[] = ['date' => $date, 'input' => $dailyInput, 'output' => $dailyOutput, 'requests' => $dailyCount];
        }

        // 用户排行（取 top 20）
        arsort($userStats);
        $topUsers = array_slice($userStats, 0, 20, true);
        // 批量查用户名
        $userNames = [];
        if (!empty($topUsers)) {
            $uids = array_keys($topUsers);
            try {
                $rows = \think\Db::name('client')->whereIn('id', $uids)->column('id,username', 'id');
                $userNames = $rows ?: [];
            } catch (\Exception $e) {}
        }
        $userRanking = [];
        foreach ($topUsers as $uid => $s) {
            $userRanking[] = array_merge(['uid' => $uid, 'username' => $userNames[$uid] ?? ('用户#' . $uid)], $s);
        }

        exit(json_encode([
            'status' => 200,
            'data' => [
                'summary' => ['totalInput' => $totalInput, 'totalOutput' => $totalOutput, 'totalRequests' => $totalRequests, 'days' => $days],
                'daily' => $dailyStats,
                'users' => $userRanking,
                'models' => $modelStats,
            ]
        ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * OpenAPI 代理 — 复用用户登录态调用魔方 OpenAPI
     * POST action=openapi
     * Body: { "method": "GET", "path": "/v1/hosts", "params": {} }
     */
    protected function openapiProxy()
    {
        header('Content-Type: application/json; charset=utf-8');
        $uid = request()->uid ?: 0;
        if (!$uid) {
            exit(json_encode(['status' => 401, 'msg' => '未登录']));
        }
        $method = strtoupper(request()->post('method', 'GET'));
        $path = request()->post('path', '');
        $params = request()->post('params', []);
        if (is_string($params)) $params = json_decode($params, true) ?: [];

        if (empty($path) || !preg_match('#^/v1/#', $path)) {
            exit(json_encode(['status' => 400, 'msg' => '无效的API路径']));
        }

        // 为当前用户生成 JWT
        $username = \think\Db::name('client')->where('id', $uid)->value('username') ?: '';
        $jwt = createJwt(['id' => $uid, 'username' => $username], 7200);

        // 内部 cURL 请求 OpenAPI
        $base = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $url = $base . $path;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: JWT ' . $jwt,
            'Content-Type: application/json',
        ]);
        if ($method === 'GET') {
            if (!empty($params)) $url .= '?' . http_build_query($params);
            curl_setopt($ch, CURLOPT_URL, $url);
        } else {
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        }
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err) {
            exit(json_encode(['status' => 500, 'msg' => '请求失败: ' . $err]));
        }
        exit($response);
    }

}
