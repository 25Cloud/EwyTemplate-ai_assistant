<?php
/**
 * AI 智能助手 — 全局 JS 注入入口（与主题彻底解耦）
 *
 * 适用场景：主题没有全局 footer 模板、或不想修改任何主题文件。
 *
 * 启用方法（任选其一，全局生效）：
 *
 *   1) 后台「网站自定义JS / 统计代码 / 自定义头部」等任意全局 JS 配置项中填入：
 *
 *        (function(){var s=document.createElement('script');s.src='/plugins/addons/ai_assistant/inject.js.php';document.head.appendChild(s);})();
 *
 *   2) 任意主题的 header/footer/layout 模板里加一行：
 *
 *        <script src="/plugins/addons/ai_assistant/inject.js.php"></script>
 *
 *   3) 通过 PHP include 旧版 inject.php（已弃用，仍可用）。
 *
 * 本文件输出 application/javascript，由浏览器执行后自动注入浮窗 DOM + CSS + 交互逻辑。
 * 开关、独立页隐藏、登录页跳过等判断全部在服务端/前端内部完成，无需任何主题配合。
 */

// ──────────────────────────────────────────────
// 1. 基础环境（不依赖框架，纯文件操作，确保任意入口可运行）
// ──────────────────────────────────────────────
error_reporting(0);
date_default_timezone_set(@date_default_timezone_get());

// 加载路径引导（统一所有路径解析，不依赖 CMF_ROOT/DOCUMENT_ROOT/主题路径）
require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Robots-Tag: noindex,nofollow');

// 防止某些 PHP 环境的 gzip buffer 影响输出
while (ob_get_level() > 0) @ob_end_clean();

// ──────────────────────────────────────────────
// 2. 读取插件自包含配置（路径由 bootstrap 提供）
// ──────────────────────────────────────────────
if (!is_file(AI_CONFIG_FILE)) {
    echo '/* AI: config not found at ' . AI_CONFIG_FILE . ' */';
    return;
}
$__ai_conf = include AI_CONFIG_FILE;
if (!is_array($__ai_conf)) {
    echo '/* AI: config invalid */';
    return;
}

// 浮窗开关：优先看配置文件 floating_enabled，未开则再查 ewy_config.json
$__ai_floating = !empty($__ai_conf['floating_enabled']);
if (!$__ai_floating) {
    $__ewy = ai_ewy_config();
    if (!empty($__ewy['ai_floating_enabled'])) $__ai_floating = true;
}

// ──────────────────────────────────────────────
// 3. 准备前端变量（json_encode 输出合法 JS 字面量）
// ──────────────────────────────────────────────
$__ai_K    = json_encode($__ai_conf['knowledge']        ?? new \stdClass, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$__ai_QS   = json_encode($__ai_conf['quick_questions']  ?? [], JSON_UNESCAPED_UNICODE);
$__ai_WL   = json_encode($__ai_conf['welcome_links']    ?? [], JSON_UNESCAPED_UNICODE);
$__ai_PU   = json_encode($__ai_conf['page_url'] ?? '/addons?_plugin=ai_assistant&_controller=index&_action=index');
$__ai_RT   = (int)($__ai_conf['openai_retry'] ?? 3);
$__ai_ON   = $__ai_floating ? 'true' : 'false';

// ──────────────────────────────────────────────
// 4. CSS / HTML 字符串（PHP 端以 heredoc 定义，json_encode 后注入 JS）
// ──────────────────────────────────────────────
$__AI_CSS = <<<'CSS'
.ai-assistant-btn {
  position: fixed; bottom: 90px; right: 12px; width: 50px; height: 50px;
  border-radius: 2px; background: #006eff; color: #fff; border: none; cursor: pointer;
  z-index: 1040; display: flex; align-items: center; justify-content: center;
  font-size: 22px; box-shadow: 0 2px 12px rgba(0,110,255,0.3); transition: transform 0.2s;
}
.ai-assistant-btn:hover { transform: scale(1.08); }
.ai-assistant-btn .ai-dot {
  position: absolute; top: -4px; right: -4px; width: 10px; height: 10px;
  background: #3fbf70; border-radius: 50%; border: 2px solid #fff; animation: ai-pulse 2s infinite;
}
@keyframes ai-pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }

.ai-chat-panel {
  position: fixed; bottom: 140px; right: 24px; width: 380px; max-width: calc(100vw - 48px);
  height: 520px; max-height: calc(100vh - 180px); background: #fff;
  border: 1px solid #e8e8e8; border-radius: 2px; box-shadow: 0 4px 24px rgba(0,0,0,0.12);
  z-index: 100000; display: none; flex-direction: column; overflow: hidden;
}
.ai-chat-panel.open { display: flex; }
.ai-chat-header {
  padding: 14px 16px; background: #006eff; color: #fff;
  display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; gap: 8px;
}
.ai-chat-header .ai-title { font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 8px; flex: 1; }
.ai-chat-header .ai-hdr-btns { display: flex; gap: 6px; align-items: center; flex-shrink: 0; }
.ai-chat-header .ai-hdr-btn { background: none; border: none; color: #fff; font-size: 16px; cursor: pointer; padding: 4px; line-height: 1; opacity: 0.75; border-radius: 2px; transition: all 0.15s; }
.ai-chat-header .ai-hdr-btn:hover { opacity: 1; background: rgba(255,255,255,0.15); }

.ai-chat-body { flex: 1; overflow-y: auto; padding: 16px; background: #f7f8fa; display: flex; flex-direction: column; gap: 12px; }
.ai-chat-body .ai-msg { max-width: 85%; padding: 10px 14px; border-radius: 2px; font-size: 13px; line-height: 1.6; word-break: break-word; }
.ai-msg.bot { background: #fff; border: 1px solid #e8e8e8; align-self: flex-start; }
.ai-msg.user { background: #006eff; color: #fff; align-self: flex-end; }
.ai-msg .ai-quick-links { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
.ai-msg .ai-quick-link { display: block; padding: 8px 12px; background: #f0f5ff; border: 1px solid #d9e6ff; color: #006eff; text-decoration: none; border-radius: 2px; font-size: 12px; transition: background 0.15s; }
.ai-msg .ai-quick-link:hover { background: #e0edff; text-decoration: none; }
.ai-msg .ai-quick-link i { margin-right: 6px; }

.ai-quick-asks { padding: 10px 16px; border-top: 1px solid #e8e8e8; background: #fff; flex-shrink: 0; display: flex; flex-wrap: nowrap; gap: 6px; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.ai-quick-asks::-webkit-scrollbar { height: 3px; }
.ai-quick-asks::-webkit-scrollbar-thumb { background: #d9d9d9; border-radius: 2px; }
.ai-quick-asks .ai-ask-btn { padding: 5px 12px; font-size: 12px; border: 1px solid #d9d9d9; background: #fff; border-radius: 2px; cursor: pointer; color: #555; white-space: nowrap; transition: all 0.15s; }
.ai-quick-asks .ai-ask-btn:hover { border-color: #006eff; color: #006eff; }

.ai-chat-input-wrap { padding: 10px 16px; border-top: 1px solid #e8e8e8; background: #fff; flex-shrink: 0; display: flex; gap: 8px; }
.ai-chat-input-wrap input { flex: 1; border: 1px solid #d9d9d9; border-radius: 2px; padding: 8px 12px; font-size: 13px; outline: none; }
.ai-chat-input-wrap input:focus { border-color: #006eff; }
.ai-chat-input-wrap .ai-send-btn { padding: 8px 16px; background: #006eff; color: #fff; border: none; border-radius: 2px; cursor: pointer; font-size: 13px; white-space: nowrap; flex-shrink: 0; }
.ai-chat-input-wrap .ai-send-btn:hover { background: #0056d6; }
.ai-chat-input-wrap .ai-send-btn.ai-stop-btn { background: #cf1322; }
.ai-chat-input-wrap .ai-send-btn.ai-stop-btn:hover { background: #a8071a; }
.ai-chat-input-wrap input:disabled { background: #f5f5f5; color: #999; }

@media (max-width: 480px) {
  .ai-chat-panel { width: calc(100vw - 32px); right: 16px; bottom: 130px; height: 460px; }
  .ai-assistant-btn { right: 12px; bottom: 80px; }
}
.ai-thinking-dots{display:inline-flex;gap:3px;padding:4px 0}
.ai-thinking-dots span{width:6px;height:6px;border-radius:50%;background:#b0b0b0;animation:ai-dot-bounce 1.2s infinite}
.ai-thinking-dots span:nth-child(2){animation-delay:.15s}
.ai-thinking-dots span:nth-child(3){animation-delay:.3s}
@keyframes ai-dot-bounce{0%,60%,100%{transform:translateY(0);opacity:.4}30%{transform:translateY(-6px);opacity:1}}
.ai-msg ul,.ai-msg ol{padding-left:18px;margin:4px 0}
.ai-msg li{line-height:1.6;margin:2px 0;list-style:disc}
.ai-msg li li{list-style:circle}
.ai-msg a{color:#2563eb;text-decoration:underline}
.ai-msg a:hover{color:#1d4ed8}
.ai-msg code{background:rgba(0,0,0,.06);padding:1px 5px;border-radius:3px;font-size:.9em;word-break:break-all}
.ai-msg pre{background:rgba(0,0,0,.04);border-radius:6px;padding:10px 12px;overflow-x:auto;margin:6px 0;font-size:.88em}
.ai-msg pre code{background:none;padding:0;border-radius:0}
.code-block-wrap{position:relative;margin:8px 0;border:1px solid #e5e5e5;border-radius:6px;overflow:hidden;background:#fafafa}
.code-block-wrap pre{margin:0;border-radius:0;border:none;background:#f8f8f8}
.code-head{display:flex;justify-content:space-between;align-items:center;padding:5px 12px;background:#f0f0f0;border-bottom:1px solid #e5e5e5;font-size:12px}
.code-lang{color:#888;text-transform:uppercase;font-size:11px;font-weight:600}
.code-copy-btn{background:none;border:1px solid #d0d0d0;padding:2px 10px;border-radius:3px;cursor:pointer;font-size:11px;color:#666;transition:all 0.15s}
.code-copy-btn:hover{background:#e8e8e8;border-color:#aaa}
.code-copy-btn.copied{border-color:#3fbf70;color:#3fbf70}
.code-keyword{color:#d73a49;font-weight:700}
.code-string{color:#032f62}
.code-comment{color:#6a737d;font-style:italic}
.ai-tool-call-msg{padding:6px 14px!important}
.ai-tool-calling{font-size:12px;color:#888;display:flex;align-items:center;gap:8px}
.ai-tool-calling.done{color:#3fbf70}
.ai-tool-dot{width:8px;height:8px;border-radius:50%;background:#006eff;animation:ai-pulse 1.2s infinite}
.ai-tool-calling.done .ai-tool-dot{background:#3fbf70;animation:none}
.ai-clear-confirm{display:flex;align-items:center;gap:8px;padding:8px 12px;background:#fff3f3;border:1px solid #ffd6d6;border-radius:6px;margin:0 16px 12px;font-size:12px;color:#e34d59}
.ai-clear-confirm button{padding:3px 10px;border-radius:3px;border:1px solid #d9d9d9;font-size:11px;cursor:pointer;background:#fff}
.ai-clear-confirm .ai-clear-yes{background:#e34d59;color:#fff;border-color:#e34d59}
.ai-msg h2,.ai-msg h3,.ai-msg h4{margin:6px 0 3px;font-weight:600}
.ai-msg h2{font-size:1.05em} .ai-msg h3{font-size:1em} .ai-msg h4{font-size:.95em}
.ai-msg hr{border:none;border-top:1px solid #e5e7eb;margin:8px 0}
.ai-msg table{border-collapse:collapse;width:100%;margin:8px 0;font-size:12px}
.ai-msg th,.ai-msg td{border:1px solid #e5e5e5;padding:6px 10px;text-align:left}
.ai-msg th{background:#f5f5f5;font-weight:600}
.ai-msg tr:nth-child(even) td{background:#fafafa}
.ai-action-card{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #e5e5e5;border-radius:10px;padding:14px;margin:8px 0;box-shadow:0 1px 4px rgba(0,0,0,.06)}
.ai-action-icon{width:40px;height:40px;border-radius:50%;background:#e8f4fd;display:flex;align-items:center;justify-content:center;font-size:20px;color:#206bc4;flex-shrink:0}
.ai-action-info{flex:1;min-width:0}
.ai-action-info strong{display:block;font-size:13px;margin-bottom:2px}
.ai-action-info p{font-size:12px;color:#666;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ai-action-detail{font-size:11px;color:#999;margin-top:4px;max-height:40px;overflow:hidden}
.ai-action-btns{display:flex;gap:8px;flex-shrink:0}
.ai-act-btn{padding:6px 14px;border-radius:6px;border:1px solid #d5d5d5;background:#fff;cursor:pointer;font-size:12px;white-space:nowrap}
.ai-act-btn.confirm{background:#206bc4;color:#fff;border-color:#206bc4}
.ai-act-btn.confirm:hover{background:#1a5aa8}
.ai-act-btn.cancel:hover{background:#f5f5f5}
.ai-chat-panel .ai-product-card-wrap{margin:8px 0;display:flex;flex-direction:column;gap:8px;max-width:420px}
.ai-chat-panel .ewy-elem-quote{padding:15px;margin:0}
.ai-chat-panel .ewy-elem-quote.grey-theme{margin-left:0;border:1px solid #d4d6d9;border-left:5px solid #e8e8e8;background-color:#f9f9f9;width:auto;max-width:420px}
.ai-chat-panel .banner-desc{font-size:14px;line-height:1.5}
.ai-chat-panel .banner-desc .first-line{color:#5a98db;display:block;font-size:13px}
.ai-chat-panel .banner-desc .second-line{color:#ba3772;display:block;font-size:13px;margin-bottom:0!important}
.ai-chat-panel .desc-box{margin-top:4px!important;display:flex;flex-wrap:wrap}
.ai-chat-panel .desc-box .badge{font-family:Arial!important;font-weight:bold}
.ai-chat-panel .desc-box .badge-score{color:#156ffb;font-weight:normal;background-image:linear-gradient(0deg,#fff,#f2f2f2)}
.ai-chat-panel .desc-box .badge-warning{color:#fff;background-color:#fc9f48}
.ai-chat-panel .desc-box .badge-light-dark{background-image:linear-gradient(0deg,#f2f2f2,#eeeeee)}
.ai-chat-panel .badge{padding:2px 10px;font-size:12px;border-radius:4px;display:inline-block;vertical-align:middle}
.ai-chat-panel .badge-dark{background:#333;color:#fff}
.ai-chat-panel .badge-info{background:#0dcaf0;color:#000}
.ai-chat-panel .badge-success{background:#198754;color:#fff}
.ai-chat-panel .badge-danger{background:#dc3545;color:#fff}
.ai-chat-panel .badge-warning{background:#ffc107;color:#000}
.ai-chat-panel .card-body{padding:8px}
.ai-chat-panel .p-2{padding:8px!important}
.ai-chat-panel .d-flex{display:flex!important}
.ai-chat-panel .mr-1{margin-right:4px!important}
.ai-chat-panel .ml-1{margin-left:4px!important}
.ai-chat-panel .mb-0{margin-bottom:0!important}
.ai-chat-panel .mb-1{margin-bottom:4px!important}
.ai-chat-panel .font-weight-bolder{font-weight:bolder!important}
.ai-chat-panel .text-nowrap{white-space:nowrap!important}
.ai-chat-panel .text-secondary{color:#6c757d!important}
.ai-chat-panel .small{font-size:87.5%!important}
.ai-chat-panel .overflow-hidden{overflow:hidden!important}
.ai-chat-panel .product-item{background:#fff;border:1px solid #d4d6d9;box-shadow:0 5px 20px 3px rgba(230,233,249,0.3);display:flex;flex-direction:column;position:relative;max-width:420px;box-sizing:border-box}
.ai-chat-panel .product-header{padding:15px;border-bottom:1px solid #eee;background:#f7f7f9;display:flex;justify-content:space-between;align-items:flex-start}
.ai-chat-panel .product-title{color:#000;font-size:14px;font-weight:500;margin:0;word-break:break-all}
.ai-chat-panel .product-stock{padding-left:10px;color:#a9a9a9;font-size:12px;position:relative;margin:0}
.ai-chat-panel .product-stock::after{position:absolute;content:"";background:#d4d6d9;width:1px;height:12px;top:3px;left:0}
.ai-chat-panel .product-stock.warning{color:#f0c000}
.ai-chat-panel .product-stock.danger{color:#f87878}
.ai-chat-panel .product-body{padding:15px 15px 0;flex:1;display:flex;flex-direction:column;gap:12px;background:#fff}
.ai-chat-panel .product-description{font-size:13px;color:#666;line-height:1.6;margin:0;flex:1}
.ai-chat-panel .product-description p{margin-bottom:0}
.ai-chat-panel .product-footer{padding:5px 15px 0}
.ai-chat-panel .product-price-section{margin:0;margin-bottom:10px}
.ai-chat-panel .price-main{display:flex;align-items:baseline;gap:4px;color:#ff4d4f}
.ai-chat-panel .price-main .currency{font-size:14px}
.ai-chat-panel .price-main .amount{font-size:20px;font-weight:500}
.ai-chat-panel .price-main .period{color:#999;font-size:13px}
.ai-chat-panel .daily-average{color:#999;font-size:12px}
.ai-chat-panel .daily-average b{color:#ff4d4f;font-size:15px;font-weight:700}
.ai-chat-panel .btn-buy{display:block;padding:12px;background:var(--theme-color-1,#006eff);color:#fff;font-size:13px;text-align:center;text-decoration:none;margin:0 -15px;border-radius:0}
.ai-chat-panel .btn-buy:hover{background:var(--theme-color-1,#0056d6);color:#fff}
.ai-chat-panel .sold-out{display:block;padding:12px;background:#f8f9fa;color:#999;font-size:13px;text-align:center;margin:0 -15px}
.ai-chat-panel .sdesc-wrapper{display:flex;flex-direction:column;gap:4px;font-size:12px}
.ai-chat-panel .sdesc-table{display:flex;flex-direction:column}
.ai-chat-panel .sdesc-row{display:flex;align-items:center;padding:7px 0;border-bottom:1px solid #f3f4f6;font-size:13px;line-height:1.4}
.ai-chat-panel .sdesc-row:last-child{border-bottom:none}
.ai-chat-panel .sdesc-label{color:#9ca3af;width:48px;flex-shrink:0;font-size:13px}
.ai-chat-panel .sdesc-value{color:#1f2937;font-weight:600;flex:1;font-size:13px}
.ai-chat-panel .sdesc-badge{padding:2px 10px;background:#eff6ff;color:#3b82f6;border:1px solid #bfdbfe;border-radius:12px;font-size:11px;white-space:nowrap;margin-left:8px}
.ai-chat-panel .sdesc-kv{display:flex;flex-wrap:wrap;gap:2px 10px}
.ai-chat-panel .sdesc-kv-item{display:inline-flex;align-items:baseline;font-size:12px;line-height:1.6}
.ai-chat-panel .sdesc-kv-label{color:#9ca3af;white-space:nowrap;flex-shrink:0}
.ai-chat-panel .sdesc-kv-label::after{content:':';margin-right:3px}
.ai-chat-panel .sdesc-kv-value{color:#374151;font-weight:500;word-break:break-all}
.ai-chat-panel .sdesc-tags{display:flex;flex-wrap:wrap;gap:4px 5px;margin-top:3px;padding-top:5px;border-top:1px dashed #e9ecef}
.ai-chat-panel .sdesc-tag{display:inline-block;padding:2px 10px;background:#fef9ee;color:#b45309;border:1px solid #fde68a;border-radius:12px;font-size:11px;font-weight:500;white-space:nowrap;line-height:1.6}
.ai-chat-panel .product-description .content-item{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;width:100%}
.ai-chat-panel .product-description .content-item .label-text{color:#212529;display:block;white-space:nowrap}
.ai-chat-panel .product-description .content-item .value-text{color:#74788d}
.ai-chat-panel .ewy_tip{background-color:rgba(252,241,235,1);color:rgba(254,95,71,1)!important;margin-right:2px;min-width:max-content;padding:0 8px;height:24px;line-height:24px!important;font-size:12px!important;font-weight:bold;border-radius:2px;display:inline-block;margin-bottom:8px}
CSS;

$__AI_HTML = <<<'HTML'
<div class="ai-assistant-btn" id="aiAssistantBtn" title="AI智能助手">
  <i class="bx bx-bot"></i>
  <span class="ai-dot"></span>
</div>
<div class="ai-chat-panel" id="aiChatPanel">
  <div class="ai-chat-header">
    <span class="ai-title"><i class="bx bx-bot"></i> AI智能助手</span>
    <div class="ai-hdr-btns">
      <a class="ai-hdr-btn" id="aiFullBtn" title="打开独立页面" target="_blank" style="text-decoration:none;color:#fff;"><i class="bx bx-expand"></i></a>
      <button class="ai-hdr-btn" id="aiClearBtn" title="清空对话"><i class="bx bx-trash"></i></button>
      <button class="ai-hdr-btn" id="aiCloseBtn"><i class="bx bx-x"></i></button>
    </div>
  </div>
  <div class="ai-chat-body" id="aiChatBody"></div>
  <div class="ai-quick-asks" id="aiQuickAsks"></div>
  <div class="ai-chat-input-wrap">
    <input type="text" id="aiChatInput" placeholder="输入问题...">
    <button class="ai-send-btn" id="aiSendBtn">发送</button>
  </div>
</div>
HTML;

$__ai_CSS_js = json_encode($__AI_CSS);
$__ai_HTML_js = json_encode($__AI_HTML);
?>
(function(){
  // 服务端开关：关闭则什么都不做
  if (!<?php echo $__ai_ON; ?>) return;

  // 独立页面不显示浮窗
  if (/[?&]_plugin=ai_assistant\b/.test(location.search)) return;

  // 跳过登录/注册等无意义页面
  var path = location.pathname || '';
  var skip = ['/login','/register','/pwreset','/bind','/loginaccesstoken'];
  for (var i=0;i<skip.length;i++){ if (path.indexOf(skip[i]) !== -1) return; }

  // 防重复注入
  if (window.__AI_ASSISTANT_LOADED__) return;
  window.__AI_ASSISTANT_LOADED__ = true;

  // 配置变量
  var K       = <?php echo $__ai_K; ?>;
  var QS      = <?php echo $__ai_QS; ?>;
  var WL      = <?php echo $__ai_WL; ?>;
  var PU      = <?php echo $__ai_PU; ?>;
  var RETRY   = <?php echo $__ai_RT; ?>;
  var CHAT_PROXY  = "/addons?_plugin=ai_assistant&_controller=index&_action=index&action=chat_stream";
  var KF_FALLBACK = "/addons?_plugin=ai_assistant&_controller=index&_action=index&action=chat&fallback=1";
  var TOOL_API    = "/addons?_plugin=ai_assistant&_controller=index&_action=index&action=data";

  // ─── 启动：DOMContentLoaded 后再操作 DOM ───
  function boot(){
    // 1) 注入 CSS
    var style = document.createElement('style');
    style.textContent = <?php echo $__ai_CSS_js; ?>;
    document.head.appendChild(style);

    // 2) 注入 DOM
    var holder = document.createElement('div');
    holder.innerHTML = <?php echo $__ai_HTML_js; ?>;
    while (holder.firstChild) document.body.appendChild(holder.firstChild);

    // 3) 启动交互逻辑
    initAI();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  // ──────────────────────────────────────────────
  // 交互逻辑
  // ──────────────────────────────────────────────
  function initAI(){
    var HL_KW={
      bash:/\b(yum|wget|sh|bash|sudo|apt|apt-get|curl|echo|cd|ls|mkdir|rm|cp|mv|chmod|chown|export|source|if|then|else|fi|for|while|do|done|case|esac|function|return|exit|install|update)\b/g,
      js:/\b(var|let|const|function|return|if|else|for|while|do|switch|case|break|continue|new|this|async|await|try|catch|throw|typeof|instanceof|class|extends|import|export|default|from|true|false|null|undefined)\b/g,
      javascript:/\b(var|let|const|function|return|if|else|for|while|do|switch|case|break|continue|new|this|async|await|try|catch|throw|typeof|instanceof|class|extends|import|export|default|from|true|false|null|undefined)\b/g,
      php:/\b(function|return|if|else|for|foreach|while|do|switch|case|break|continue|class|public|private|protected|static|new|this|try|catch|throw|echo|print|include|require|array|true|false|null|namespace|use|extends|implements|interface|abstract|final|empty|isset|unset|list|global|const)\b/g,
      python:/\b(def|return|if|elif|else|for|while|import|from|class|try|except|finally|with|as|pass|break|continue|True|False|None|and|or|not|in|is|lambda|yield|raise|assert|del|global|nonlocal|print|open|range|len|str|int|list|dict|set|tuple)\b/g,
      sql:/\b(SELECT|FROM|WHERE|INSERT|UPDATE|DELETE|CREATE|ALTER|DROP|TABLE|INDEX|JOIN|LEFT|RIGHT|INNER|OUTER|ON|AND|OR|NOT|IN|LIKE|ORDER|BY|GROUP|HAVING|LIMIT|OFFSET|AS|SET|VALUES|INTO|NULL|IS|EXISTS|BETWEEN|CASE|WHEN|THEN|ELSE|END|UNION|ALL|DISTINCT|COUNT|SUM|AVG|MAX|MIN)\b/g,
      json:null
    };
    function highlight(code,lang){
      code=code.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
      code=code.replace(/(["'`])(?:(?!\1|\\).|\\.)*\1/g,'<span class="code-string">$&</span>');
      code=code.replace(/(^|\n)(\s*#.*$)/gm,'$1<span class="code-comment">$2</span>');
      code=code.replace(/(\/\/.*$)/gm,'<span class="code-comment">$1</span>');
      var kw=HL_KW[lang]||HL_KW.bash;
      if(kw) code=code.replace(kw,'<span class="code-keyword">$&</span>');
      return code;
    }
    function md(t){
      t=String(t);
      var codes=[];
      t=t.replace(/```(\w*)\n([\s\S]*?)```/g,function(m,lang,code){
        codes.push({lang:lang||'',code:code});
        return '%%CB'+codes.length+'%%';
      });
      t=t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
      t=t.replace(/`([^`]+)`/g,'<code>$1</code>');
      t=t.replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>');
      t=t.replace(/\*(.+?)\*/g,'<em>$1</em>');
      t=t.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g,'<a href="$2" target="_blank">$1</a>');
      t=t.replace(/(^|[^\w"'=])(https?:\/\/[^\s<>\[\]]+)/g,'$1<a href="$2" target="_blank">$2</a>');
      t=t.replace(/^(\s*)[-*]\s+(.+)$/gm,'$1<li>$2</li>');
      t=t.replace(/^(\s*)\d+\.\s+(.+)$/gm,'$1<li>$2</li>');
      t=t.replace(/((?:^|\n)\s*<li>[^\n]*<\/li>)+/g,function(m){
        return '<ul>'+m.replace(/^\n?/,'').replace(/\n/g,'')+'</ul>';
      });
      t=t.replace(/^### (.+)$/gm,'<h4>$1</h4>');
      t=t.replace(/^## (.+)$/gm,'<h3>$1</h3>');
      t=t.replace(/^# (.+)$/gm,'<h2>$1</h2>');
      t=t.replace(/(?:^\|.+\|$\n?)+/gm,function(block){
        var rows=block.trim().split('\n'); if(rows.length<2) return block;
        var html='<table><thead><tr>';
        var hCells=rows[0].replace(/^\||\|$/g,'').split('|');
        for(var hi=0;hi<hCells.length;hi++) html+='<th>'+hCells[hi].trim()+'</th>';
        html+='</tr></thead><tbody>';
        for(var ri=2;ri<rows.length;ri++){
          var dCells=rows[ri].replace(/^\||\|$/g,'').split('|');
          html+='<tr>';
          for(var di=0;di<dCells.length;di++) html+='<td>'+dCells[di].trim()+'</td>';
          html+='</tr>';
        }
        return html+'</tbody></table>';
      });
      t=t.replace(/^---+$/gm,'<hr>');
      t=t.replace(/\n{2,}/g,'\n');
      t=t.replace(/\n/g,'<br>');
      t=t.replace(/%%CB(\d+)%%/g,function(m,idx){
        var c=codes[parseInt(idx)-1];
        return '<div class="code-block-wrap"><div class="code-head"><span class="code-lang">'+c.lang+'</span><button class="code-copy-btn" onclick="copyCode(this)">复制</button></div><pre><code class="lang-'+c.lang+'">'+highlight(c.code,c.lang)+'</code></pre></div>';
      });
      return t;
    }
    function copyCode(btn){
      var code=btn.parentElement.parentElement.querySelector('pre code').textContent;
      navigator.clipboard.writeText(code).then(function(){
        btn.textContent='已复制'; btn.classList.add('copied');
        setTimeout(function(){btn.textContent='复制';btn.classList.remove('copied');},2000);
      }).catch(function(){btn.textContent='失败';setTimeout(function(){btn.textContent='复制';},1500);});
    }
    window.copyCode=copyCode;
    function findAnswer(q){
      q=q.toLowerCase();
      for(var k in K){ if(q.indexOf(k.toLowerCase())!==-1) return K[k]; }
      return K['默认'];
    }
    async function callFallback(q){
      var r=await fetch(KF_FALLBACK,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({q:q})});
      var d=await r.json(); return d.text||'';
    }
    var abortCtrl=null;
    var isGenerating=false;
    var panel=document.getElementById('aiChatPanel');
    var body=document.getElementById('aiChatBody');
    var input=document.getElementById('aiChatInput');
    var quickAsks=document.getElementById('aiQuickAsks');
    var isOpen=false;
    function setGenerating(gen){
      isGenerating=gen;
      var btn=document.getElementById('aiSendBtn');
      if(gen){
        btn.textContent='终止';
        btn.classList.add('ai-stop-btn');
        input.disabled=true;
      }else{
        btn.textContent='发送';
        btn.classList.remove('ai-stop-btn');
        input.disabled=false;
        input.focus();
      }
    }
    async function callSSE(messages,onDelta){
      var full='';
      abortCtrl=new AbortController();
      try{
        var r=await fetch(CHAT_PROXY,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({messages:messages}),signal:abortCtrl.signal});
        var reader=r.body.getReader(); var decoder=new TextDecoder(); var buf='';
        while(true){
          var x=await reader.read(); if(x.done) break;
          buf+=decoder.decode(x.value,{stream:true});
          var lines=buf.split('\n'); buf=lines.pop()||'';
          for(var i=0;i<lines.length;i++){
            var l=lines[i].trim(); if(!l.startsWith('data:')) continue;
            var j=JSON.parse(l.substring(5).trim());
            if(j.error==='auth_required') return {text:j.msg||'请先登录',error:'auth'};
            if(j.error==='rate_limited') return {text:j.msg||'今日次数已用完',error:'limit'};
            if(j.fallback) return {text:'',fallback:true};
            if(j.done) return {text:full,done:true};
            if(j.delta){ full+=j.delta; onDelta(j.delta); }
          }
        }
      }catch(e){
        if(e.name==='AbortError') return {text:full,aborted:true};
        return {text:full,error:true};
      }
      return {text:full,done:true};
    }
    async function callAI(messages){
      setGenerating(true);
      var bubble=document.createElement('div'); bubble.className='ai-msg bot'; bubble.innerHTML='<div class="ai-thinking-dots"><span></span><span></span><span></span></div>'; body.appendChild(bubble); body.scrollTop=body.scrollHeight;
      var full='';
      var result=await callSSE(messages,function(d){ full+=d; bubble.innerHTML=md(full); body.scrollTop=body.scrollHeight; });
      setGenerating(false);
      bubble.removeAttribute('id');
      if(result.aborted){
        if(!full) full='已终止';
        bubble.innerHTML=md(full);
        return full;
      }
      if(result.error==='auth'){
        bubble.innerHTML='<div style="color:#e34d59;display:flex;align-items:center;gap:8px;"><i class="bx bx-lock-alt" style="font-size:16px;"></i> '+result.text+' <a href="/login" style="color:#006eff;">去登录</a></div>';
        return '';
      }
      if(result.error==='limit'){
        bubble.innerHTML='<div style="color:#fa8c16;display:flex;align-items:center;gap:8px;"><i class="bx bx-time-five" style="font-size:16px;"></i> '+result.text+'</div>';
        return '';
      }
      if(result.fallback){
        var q=messages[messages.length-1].content;
        var fb=await callFallback(q);
        var text=fb||findAnswer(q);
        bubble.innerHTML=md(text);
        return text;
      }
      if(full) return full;
      var text=findAnswer(typeof messages==='string'?messages:messages[messages.length-1].content);
      bubble.innerHTML=md(text);
      return text;
    }
    var PRICE_LABELS={monthly:'月',quarterly:'季',semiannually:'半年',annually:'年',biennially:'两年',triennially:'三年',onetime:'一次性',ontrial:'试用'};
    function formatPricePeriod(pricing){
      var arr=[];
      var order=['monthly','quarterly','semiannually','annually','biennially','triennially','onetime','ontrial'];
      for(var i=0;i<order.length;i++){
        var k=order[i]; if(pricing[k]){arr.push({label:PRICE_LABELS[k]||k,price:pricing[k],period:k});}
      }
      return arr;
    }
    function calcDaily(period,price){
      switch(period){
        case 'monthly': return price/30;
        case 'quarterly': return price/90;
        case 'semiannually': return price/180;
        case 'annually': return price/365;
        case 'biennially': return price/730;
        case 'triennially': return price/1095;
      }
      return 0;
    }
    function esc(s){return String(s).replace(/</g,'&lt;').replace(/>/g,'&gt;');}
    function buildGroupInfo(p){
      var gi=p.group_info||{},gu=p.group_url||'#',gf=p.group_fields||{};
      var name=gi.name||gf.name||'';
      var h='';
      if(name){
        h='<div class="ewy-elem-quote grey-theme">';
        h+='<div class="banner-desc">';
        h+='<span class="first-line"><a href="'+esc(gu)+'" target="_blank" style="color:#5a98db;text-decoration:none">'+esc(name)+' <i class="bx bx-link-external" style="font-size:11px"></i></a></span>';
        var slogan=gi.headline||gi.tagline||gf.slogan||'';
        if(slogan&&slogan.indexOf('yunyoo_')!==0){
          h+='<p class="second-line">'+esc(String(slogan).replace(/<br[^>]*>/g,' '))+'</p>';
        }
        if(gf.tip){
          h+='<p class="second-line">'+esc(String(gf.tip).replace(/<br[^>]*>/g,' '))+'</p>';
        }
        h+='</div></div>';
      }
      return h;
    }
    function buildProductCard(p){
      var name=(p.name||'产品');
      var periods=formatPricePeriod(p.pricing||{});
      var stockHtml='';
      if(p.stock_control==1){
        var sc=''; if(p.qty<5&&p.qty>0)sc='warning'; else if(p.qty<1)sc='danger';
        stockHtml='<p class="product-stock '+sc+'">库存'+p.qty+'</p>';
      }
      var descHtml=p.description_html||'<p></p>';
      var priceHtml='',buyHtml='';
      var soldOut=(p.stock_control==1&&p.qty<1);
      if(soldOut){
        buyHtml='<div class="sold-out">已售罄</div>';
      }else if(periods.length>0){
        var best=periods[0];
        priceHtml='<div class="product-price-section"><div class="price-main"><span class="currency">¥</span><span class="amount">'+best.price+'</span><span class="period">/ '+best.label+'</span></div>';
        var daily=calcDaily(best.period,best.price);
        if(daily>0) priceHtml+='<div class="daily-average">每日约 <b>¥'+daily.toFixed(2)+'</b></div>';
        priceHtml+='</div>';
        buyHtml='<a href="'+esc(p.buy_url||('/cart?action=configureproduct&pid='+p.id))+'" target="_blank" class="btn-buy">立即购买</a>';
      }else{
        buyHtml='<a href="'+esc(p.buy_url||('/cart?action=configureproduct&pid='+p.id))+'" target="_blank" class="btn-buy">了解详情</a>';
      }
      return '<div class="product-item">'+
        '<div class="product-header"><h5 class="product-title">'+esc(name)+'</h5>'+stockHtml+'</div>'+
        '<div class="product-body"><div class="product-description">'+descHtml+'</div></div>'+
        '<div class="product-footer">'+priceHtml+buyHtml+'</div>'+
        '</div>';
    }
    function parseTools(text){
      var tools=[],clean=text;
      var xmlRe=/<tool_call>\s*([\s\S]*?)\s*<\/tool_call>/g, m;
      while((m=xmlRe.exec(text))!==null){
        var inner=m[1].trim();
        var jm=inner.match(/```\w*\s*\n?(\{[\s\S]*?\})\s*\n?```/);
        if(jm){
          try{var tj=JSON.parse(jm[1]);if(tj.tool)tools.push(tj);}catch(e){}
        }else{
          try{var tj2=JSON.parse(inner);if(tj2.tool)tools.push(tj2);}catch(e){}
        }
        clean=clean.replace(m[0],'');
      }
      clean=clean.replace(/<\/?tool_call>/g,'');
      var cbRe=/```\w*\s*\n?(\{[\s\S]*?\})\s*\n?```/g;
      while((m=cbRe.exec(clean))!==null){
        try{var t=JSON.parse(m[1]);if(t.tool)tools.push(t);clean=clean.replace(m[0],'')}catch(e){}
      }
      var parts=clean.split('\n'),cleanParts=[];
      for(var i=0;i<parts.length;i++){
        var line=parts[i].trim();
        if(line&&line[0]==='{'&&line.indexOf('"tool"')>0&&line[line.length-1]==='}'){
          try{var t2=JSON.parse(line);if(t2.tool){tools.push(t2);continue;}}catch(e){}
        }
        cleanParts.push(parts[i]);
      }
      clean=cleanParts.join('\n').trim();
      return {text:clean,tools:tools};
    }
    async function execTool(tool){
      switch(tool.tool){
        case 'get_categories':
          var r=await fetch(TOOL_API+'&type=categories');var d=await r.json();
          return d.code===0?JSON.stringify(d.data):'分类查询失败';
        case 'get_products':
          var gid=tool.params?tool.params.gid:'';
          var r=await fetch(TOOL_API+'&type=products&gid='+gid);var d=await r.json();
          return d.code===0?JSON.stringify(d.data):'产品查询失败';
        case 'get_all':
          var r=await fetch(TOOL_API+'&type=get_all');var d=await r.json();
          return d.code===0?JSON.stringify(d.data):'数据查询失败';
        case 'create_ticket':
          return {action:tool.tool,params:tool.params||{}};
        case 'show_product':
          var pid=tool.params?tool.params.pid:'';
          var r=await fetch(TOOL_API+'&type=product&id='+pid);var d=await r.json();
          return d.code===0?{action:'show_product',product:d.data}:null;
        case 'done':
          return {action:'done',msg:(tool.params?tool.params.msg:'')};
        default: return null;
      }
    }
    function showActionCard(action){
      if(action.action==='create_ticket'){
        var card=document.createElement('div'); card.className='ai-action-card';
        card.innerHTML='<div class="ai-action-icon"><i class="bx bx-support"></i></div><div class="ai-action-info"><strong>确认提交工单</strong><p>'+esc(action.params.title||'')+'</p><div class="ai-action-detail">'+esc((action.params.content||'').substring(0,120))+'</div></div><div class="ai-action-btns"><button class="ai-act-btn cancel">取消</button><button class="ai-act-btn confirm">确认提交</button></div>';
        card.querySelector('.confirm').onclick=function(){
          card.querySelector('.confirm').disabled=true;
          card.querySelector('.confirm').textContent='跳转中...';
          window.open('/submitticket?title='+encodeURIComponent(action.params.title||'')+'&content='+encodeURIComponent(action.params.content||''),'_blank');
        };
        card.querySelector('.cancel').onclick=function(){card.remove();};
        body.appendChild(card); body.scrollTop=body.scrollHeight;
      }else if(action.action=='show_product'){
        var p=action.product;
        var wrap=document.createElement('div'); wrap.className='ai-product-card-wrap';
        wrap.innerHTML=buildGroupInfo(p);
        var cardDiv=document.createElement('div');
        cardDiv.className='ai-product-card';
        cardDiv.innerHTML=buildProductCard(p);
        wrap.appendChild(cardDiv);
        body.appendChild(wrap); body.scrollTop=body.scrollHeight;
      }
    }
    var chatHistory=[];
    async function chatFlow(userMsg){
      chatHistory.push({role:'user',content:userMsg});
      for(var turn=0;turn<5;turn++){
        var resp,retryCount=0,maxRetry=typeof RETRY!=='undefined'?RETRY:3;
        while(retryCount<=maxRetry){
          try{resp=await callAI(chatHistory);break;}
          catch(e){
            retryCount++;
            if(retryCount>maxRetry){return findAnswer(userMsg);}
            var retryBubble=body.querySelector('.ai-msg.bot:last-child');
            if(retryBubble) retryBubble.innerHTML='<div class="ai-thinking-dots"><span></span><span></span><span></span></div> 请求失败，正在重试 ('+retryCount+'/'+maxRetry+')...';
            await new Promise(function(r){setTimeout(r,1500);});
          }
        }
        var parsed=parseTools(resp);
        chatHistory.push({role:'assistant',content:resp});
        if(parsed.tools.length>0){
          var bubbles=body.querySelectorAll('.ai-msg.bot');
          var lastB=bubbles[bubbles.length-1];
          if(lastB && parsed.text) lastB.innerHTML=md(parsed.text);
          else if(lastB && !parsed.text) lastB.remove();
        }else{
          return parsed.text;
        }
        for(var i=0;i<parsed.tools.length;i++){
          var t=parsed.tools[i];
          var toolNames={get_categories:'查询产品分类',get_products:'查询产品列表',get_all:'获取全部产品信息',create_ticket:'创建工单',buy_product:'购买产品',show_product:'展示产品'};
          var toolLabel=toolNames[t.tool]||t.tool;
          var tb=document.createElement('div'); tb.className='ai-msg bot ai-tool-call-msg';
          tb.innerHTML='<div class="ai-tool-calling"><span class="ai-tool-dot"></span>'+toolLabel+'中...</div>';
          body.appendChild(tb); body.scrollTop=body.scrollHeight;
          var result=await execTool(t);
          tb.innerHTML='<div class="ai-tool-calling done"><span class="ai-tool-dot"></span>'+toolLabel+' <i class="bx bx-check"></i></div>';
          if(!result){continue;}
          if(result.action==='create_ticket'||result.action==='buy_product'||result.action==='show_product'){
            showActionCard(result); return parsed.text;
          }
          if(result.action==='done') return parsed.text+(result.msg?'\n\n'+result.msg:'');
          chatHistory.push({role:'system',content:'工具 '+t.tool+' 返回:\n'+result});
        }
      }
      return parsed.text;
    }

    var clearBar=null;
    function showClearConfirm(){
      if(clearBar) return;
      clearBar=document.createElement('div'); clearBar.className='ai-clear-confirm';
      clearBar.innerHTML='<span>确定清空所有对话记录？</span><button class="ai-clear-cancel">取消</button><button class="ai-clear-yes">确认清空</button>';
      panel.insertBefore(clearBar, body);
      clearBar.querySelector('.ai-clear-cancel').onclick=function(){clearBar.remove();clearBar=null;};
      clearBar.querySelector('.ai-clear-yes').onclick=function(){
        body.innerHTML='';chatHistory=[];
        quickAsks.innerHTML='';
        clearBar.remove();clearBar=null;
        initWelcome();
      };
    }
    function initWelcome(){
      var links=''; WL.forEach(function(l){ links+='<a href="'+l.href+'" class="ai-quick-link"><i class="bx '+l.icon+'"></i>'+l.text+'</a>'; });
      links+='<a href="'+PU+'" class="ai-quick-link" style="background:#f0f5ff;border:1px solid #d9e6ff;"><i class="bx bx-expand"></i>打开完整助手页面</a>';
      var d=document.createElement('div'); d.className='ai-msg bot';
      d.innerHTML='你好！我是AI智能助手，可以帮你：<div class="ai-quick-links">'+links+'</div>';
      body.appendChild(d);
      QS.forEach(function(q){
        var b=document.createElement('button'); b.className='ai-ask-btn'; b.textContent=q.text;
        b.setAttribute('data-ask',q.ask); quickAsks.appendChild(b);
      });
    }
    function addMsg(text,type){
      var d=document.createElement('div'); d.className='ai-msg '+(type||'bot');
      d.innerHTML=text.replace(/\n/g,'<br>'); body.appendChild(d); body.scrollTop=body.scrollHeight;
      return d;
    }
    function sendMsg(){
      if(isGenerating){ abortCtrl && abortCtrl.abort(); return; }
      var q=input.value.trim(); if(!q) return;
      addMsg(q,'user'); input.value='';
      chatFlow(q);
    }
    function togglePanel(){isOpen=!isOpen; panel.classList.toggle('open',isOpen);}

    initWelcome();

    document.getElementById('aiAssistantBtn').addEventListener('click',togglePanel);
    document.getElementById('aiCloseBtn').addEventListener('click',function(){isOpen=false;panel.classList.remove('open');});
    document.getElementById('aiClearBtn').addEventListener('click',showClearConfirm);
    var fullBtn=document.getElementById('aiFullBtn');
    fullBtn.setAttribute('href',PU||'/user/ai_assistant');
    if(!PU) fullBtn.style.display='none';
    document.getElementById('aiSendBtn').addEventListener('click',sendMsg);
    input.addEventListener('keydown',function(e){if(e.keyCode===13)sendMsg();});
    quickAsks.addEventListener('click',function(e){
      if(isGenerating) return;
      var b=e.target.closest('.ai-ask-btn'); if(!b) return;
      var a=b.getAttribute('data-ask'); if(!a) return;
      if(!isOpen) togglePanel();
      addMsg(a,'user');
      chatFlow(a);
    });
  }
})();
