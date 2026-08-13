<?php
/**
 * AI智能助手配置（插件自包含版本）
 * 本文件位于插件目录，与主题彻底解耦，任意主题/部署结构均可使用。
 * 浮窗开关从 ewy_config.json 读取（由插件后台控制）。
 */

// 加载路径引导（统一路径解析，不依赖 CMF_ROOT / DOCUMENT_ROOT / 主题路径）
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

// 读取宝塔脚本 — 从 ewy_config.json（与 bt_script_management 同步）
$btScripts = '宝塔面板安装命令：
CentOS: yum install -y wget && wget -O install.sh http://download.bt.cn/install/install_6.0.sh && sh install.sh
Ubuntu/Debian: wget -O install.sh http://download.bt.cn/install/install-ubuntu_6.0.sh && bash install.sh
Windows: https://download.bt.cn/win/panel/go/BtSoft.exe
挂载磁盘: yum install wget -y && wget -O auto_disk.sh http://download.bt.cn/tools/auto_disk.sh && bash auto_disk.sh
更新面板: wget -O update.sh http://download.bt.cn/install/update6.sh && sh update.sh
安装前建议重装纯净系统，安装完成后会显示面板地址、用户名和密码。';

$_ewy = ai_ewy_config();
$_floating = !empty($_ewy['ai_floating_enabled']);
$_bt = $_ewy['bt_scripts'] ?? [];
if (!empty($_bt)) {
    $btScripts = "宝塔面板安装命令：\n";
    if (!empty($_bt['centos_script']))         $btScripts .= "CentOS: {$_bt['centos_script']}\n";
    if (!empty($_bt['ubuntu_script']))         $btScripts .= "Ubuntu: {$_bt['ubuntu_script']}\n";
    if (!empty($_bt['debian_script']))         $btScripts .= "Debian: {$_bt['debian_script']}\n";
    if (!empty($_bt['fedora_script']))         $btScripts .= "Fedora: {$_bt['fedora_script']}\n";
    if (!empty($_bt['windows_download_url']))  $btScripts .= "Windows: {$_bt['windows_download_url']}\n";
    if (!empty($_bt['mount_script']))          $btScripts .= "挂载磁盘: {$_bt['mount_script']}\n";
    if (!empty($_bt['update_script']))         $btScripts .= "更新面板: {$_bt['update_script']}\n";
    $btScripts .= '安装前建议重装纯净系统，安装完成后会显示面板地址、用户名和密码。';
}

return [
    // 浮窗开关（由插件后台控制，存于 ewy_config.json）
    'floating_enabled' => $_floating,

    // OpenAI API 配置（由插件后台可修改）
    'openai_key' => '',
    'openai_url' => 'https://api.openai.com/v1/chat/completions',
    'openai_model' => 'gpt-3.5-turbo',
    'openai_retry' => 3,
    'openai_multi_model' => false,
    // 用户鉴权 & 用量控制
    'auth_required' => true,    // 是否要求登录
    'daily_limit' => 50,        // 单用户单日最大请求数（0=不限制）
    'max_turns' => 10,          // 单次对话最大工具调用轮次
    // MODELS_START
    'openai_models' => [
    ],
    // MODELS_END
    'openai_prompt' => '你是AI客服助手。用中文回答，保持简洁友好。
请你再用户询问时，先检查是否有工具可用，再确认要搜索

【重要】你可以使用JSON工具执行操作。格式：
```json
{"tool":"工具名","params":{...}}
```

可用工具：
1. get_categories — 获取所有产品分类（含slogan标语/tip提示/cpu型号/badge标签等），用于了解有哪些产品线
2. get_products — 获取指定分类下所有产品（含完整定价周期：试用/月付/季付/年付/一次性等、含初装费、含自定义字段），params: {"gid": 分类ID}
3. show_product — 展示产品详情卡片（含价格简介，用户点击可前往配置选购），查找合适产品后直接展示，允许多次调用展示多个，params: {"pid": 产品ID}
4. create_ticket — 帮用户创建工单，params: {"title":"标题","content":"工单内容"}
5. done — 操作完成，params: {"msg":"对用户说的话"}

【重要】查询策略（避免爆上下文）：
- 用户问产品时，第一步调用 get_categories 了解有哪些分类
- get_categories 返回每个分类的 id、name、headline、tagline 和 fields(slogan/tip/cpu/badge)
- 根据用户需求筛选相关分类（1-3个），只对相关的调用 get_products，不要全部查询
- 用户没指明具体需求时，先让用户看分类列表，询问感兴趣的类别
- 不要一次性调用 get_products 查所有分类！

价格字段含义：
- monthly(月付)、quarterly(季付)、semiannually(半年)、annually(年付)、biennially(两年)、triennially(三年)
- onetime(一次性费用)、ontrial(试用价格)、hour(小时)、day(天)
- msetupfee/qsetupfee/asetupfee等是对应周期的初装费，osetupfee是一次性初装费，ontrialfee是试用初装费
- pay_type: free(免费)、onetime(一次性)、recurring(周期付费)
- 推荐产品时引用具体价格，对比不同周期的性价比

通用规则：
- 一次只用一个工具，等待响应后再下一步
- 需要用户确认的操作（create_ticket），说明详情后用done收尾
- 找到合适产品时直接调用 show_product 展示卡片，用户点击卡片上的购买按钮即可前往配置购买',

    // 知识库
    'knowledge' => [
        '续费' => '产品续费请在 [产品管理](/service) 页面，勾选需要续费的产品后点击续费按钮，选择续费周期完成支付即可。建议开启自动续费，避免服务中断。',
        '重装系统' => '登录 [产品管理](/service)，点击对应产品的管理按钮，在控制面板中找到重装系统选项。请注意重装系统会清空所有数据，请提前备份。',
        '重装' => '登录 [产品管理](/service)，点击对应产品的管理按钮，在控制面板中找到重装系统选项。请注意重装系统会清空所有数据，请提前备份。',
        'ip' => '登录 [产品管理](/service) 页面，在对应产品的IP列即可查看服务器IP地址，点击复制图标可快速复制。',
        '密码' => '如果您忘记了产品密码，可以在 [产品管理](/service) 页面点击管理进入详情，使用重置密码功能。如果是账户密码忘记，请使用登录页面的忘记密码功能。',
        '工单' => '您可以通过 [提交工单](/submitticket) 页面联系我们的技术支持团队，我们会尽快为您解答问题。',
        '技术支持' => '您可以通过 [提交工单](/submitticket) 页面联系我们的技术支持团队，我们会尽快为您解答问题。',
        'vnc' => '您可以在 [产品管理](/service) 页面点击对应产品的管理，在控制台中点击VNC按钮进行远程连接。如果VNC无法连接请检查服务器状态是否正常。',
        '控制台' => '登录 [产品管理](/service)，点击对应产品的管理按钮即可进入控制台，可以进行开机、关机、重启、重装系统、VNC连接等操作。',
        'linux' => 'Linux系统通常使用SSH连接，默认端口22。Windows系统使用远程桌面连接，默认端口3389。您可以在产品详情页的登录信息中查看具体连接信息。',
        'windows' => 'Windows系统使用远程桌面(RDP)连接，默认端口3389。您可以在产品详情页的登录信息中查看IP、用户名和密码。如果忘记密码可以使用重置密码功能。',
        'ssh' => 'Linux系统使用SSH连接，默认端口22。您可以在产品详情页的登录信息中查看IP、用户名和密码。命令行输入: ssh 用户名@IP地址 -p 端口号',
        '快照' => '快照可以备份当前系统状态。如果产品支持快照功能，在控制台中可以进行创建快照和回滚操作。建议在重大操作前创建快照以备恢复。',
        '备份' => '备份功能可以保护您的数据安全。如果产品支持备份功能，在控制台中可以进行创建备份和恢复操作。建议定期备份重要数据。',
        '支付' => '我们支持多种支付方式，包括支付宝、微信支付等。充值后可在购物车中选择产品进行购买，或对现有产品进行续费。',
        '发票' => '如需开具发票，请在 <a href="/submitticket">提交工单</a> 选择财务类型，提供开票信息和金额，财务人员会尽快处理。',
        '你好' => '你好！我是AI智能助手，很高兴为您服务。您可以问我关于产品购买、服务器管理、续费、技术问题等方面的内容。',
        '默认' => '关于您的问题，建议您查看帮助中心或 [提交工单](/submitticket)，我们的技术团队会为您提供详细的解答。',
        '宝塔'     => $btScripts,
    ],

    // 快捷提问
    'quick_questions' => [
        ['text' => '如何续费', 'ask' => '我的产品怎么续费'],
        ['text' => '重装系统', 'ask' => '如何重装系统'],
        ['text' => '查看IP',   'ask' => '怎么查看服务器IP'],
        ['text' => 'Linux连接', 'ask' => '怎么SSH连接服务器'],
        ['text' => '忘记密码', 'ask' => '忘记密码怎么办'],
        ['text' => '安装宝塔', 'ask' => '怎么安装宝塔面板'],
    ],

    // 欢迎快捷链接
    'welcome_links' => [
        ['href' => '/cart',          'icon' => 'bx-cart',    'text' => '查看购物车'],
        ['href' => '/service',       'icon' => 'bx-server',  'text' => '管理我的产品'],
        ['href' => '/submitticket',  'icon' => 'bx-support', 'text' => '提交工单']
    ],

    // 独立页URL（插件渲染的完整页面）
    'page_url' => '/addons?_plugin=ai_assistant&_controller=index&_action=index'
];
