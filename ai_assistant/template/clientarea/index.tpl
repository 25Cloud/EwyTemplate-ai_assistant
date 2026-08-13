<style>
#aiChatBtn{display:none!important}
.aihelp-page { max-width: 860px; margin: 0 auto; }
.aihelp-chat {
  background: #fff; border: 1px solid #e8e8e8; display: flex; flex-direction: column;
  height: calc(100vh - 200px); min-height: 500px;
}
.aihelp-chat-body {
  flex: 1; overflow-y: auto; padding: 20px; background: #f7f8fa;
  display: flex; flex-direction: column; gap: 12px;
}
.ai-msg { max-width: 80%; padding: 12px 16px; border-radius: 2px; font-size: 14px; line-height: 1.7; word-break: break-word; }
.ai-msg.bot { background: #fff; border: 1px solid #e8e8e8; align-self: flex-start; }
.ai-msg.user { background: #006eff; color: #fff; align-self: flex-end; }
.ai-msg .ai-quick-links { margin-top: 10px; display: flex; flex-direction: column; gap: 8px; }
.ai-msg .ai-quick-link { display: block; padding: 10px 14px; background: #f0f5ff; border: 1px solid #d9e6ff; color: #006eff; text-decoration: none; border-radius: 2px; font-size: 13px; transition: background 0.15s; }
.ai-msg .ai-quick-link:hover { background: #e0edff; text-decoration: none; }
.ai-msg .ai-quick-link i { margin-right: 8px; }
/* 思考动画 */
.ai-thinking-dots{display:inline-flex;gap:3px;padding:4px 0}
.ai-thinking-dots span{width:6px;height:6px;border-radius:50%;background:#b0b0b0;animation:ai-dot-bounce 1.2s infinite}
.ai-thinking-dots span:nth-child(2){animation-delay:.15s}
.ai-thinking-dots span:nth-child(3){animation-delay:.3s}
@keyframes ai-dot-bounce{0%,60%,100%{transform:translateY(0);opacity:.4}30%{transform:translateY(-6px);opacity:1}}
/* MD内容样式 */
.ai-msg ul,.ai-msg ol{padding-left:18px;margin:4px 0}
.ai-msg li{line-height:1.6;margin:2px 0;list-style:disc}
.ai-msg li li{list-style:circle}
.ai-msg a{color:#2563eb;text-decoration:underline}
.ai-msg a:hover{color:#1d4ed8}
.ai-msg code{background:rgba(0,0,0,.06);padding:1px 5px;border-radius:3px;font-size:.9em;word-break:break-all}
.ai-msg pre{background:rgba(0,0,0,.04);border-radius:6px;padding:10px 12px;overflow-x:auto;margin:6px 0;font-size:.88em}
.ai-msg pre code{background:none;padding:0;border-radius:0}
/* 代码块包装 + 复制按钮 */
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
/* 工具调用中提示 */
.ai-tool-call-msg{padding:6px 14px!important}
.ai-tool-calling{font-size:12px;color:#888;display:flex;align-items:center;gap:8px}
.ai-tool-calling.done{color:#3fbf70}
.ai-tool-dot{width:8px;height:8px;border-radius:50%;background:#006eff;animation:ai-pulse 1.2s infinite}
.ai-tool-calling.done .ai-tool-dot{background:#3fbf70;animation:none}
.ai-msg h2,.ai-msg h3,.ai-msg h4{margin:6px 0 3px;font-weight:600}
.ai-msg h2{font-size:1.05em} .ai-msg h3{font-size:1em} .ai-msg h4{font-size:.95em}
.ai-msg hr{border:none;border-top:1px solid #e5e7eb;margin:8px 0}
/* MD表格 */
.ai-msg table{border-collapse:collapse;width:100%;margin:8px 0;font-size:12px}
.ai-msg th,.ai-msg td{border:1px solid #e5e5e5;padding:6px 10px;text-align:left}
.ai-msg th{background:#f5f5f5;font-weight:600}
.ai-msg tr:nth-child(even) td{background:#fafafa}
/* 清空确认 */
.ai-clear-confirm{display:flex;align-items:center;gap:8px;padding:8px 12px;background:#fff3f3;border:1px solid #ffd6d6;border-radius:6px;margin:0 20px 12px;font-size:12px;color:#e34d59}
.ai-clear-confirm button{padding:3px 10px;border-radius:3px;border:1px solid #d9d9d9;font-size:11px;cursor:pointer;background:#fff}
.ai-clear-confirm .ai-clear-yes{background:#e34d59;color:#fff;border-color:#e34d59}
/* 清理按钮 */
.aihelp-toolbar{display:flex;justify-content:flex-end;padding:0 20px 8px}
.aihelp-clear-btn{background:none;border:1px solid #e5e5e5;padding:4px 12px;border-radius:2px;cursor:pointer;font-size:12px;color:#999;transition:all 0.15s}
.aihelp-clear-btn:hover{border-color:#e34d59;color:#e34d59}
/* 动作确认卡片 */
.ai-action-card{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #e5e5e5;border-radius:10px;padding:14px;margin:8px 0;box-shadow:0 1px 4px rgba(0,0,0,.06);width:100%}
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
/* 产品卡片（完全匹配购物车 product.css） */
.ai-product-card-wrap{margin:8px 0;display:flex;flex-direction:column;gap:8px;max-width:420px}
/* 分组信息 - 匹配购物车 ewy-elem-quote grey-theme */
.ewy-elem-quote{padding:15px;margin:0}
.ewy-elem-quote.grey-theme{margin-left:0;border:1px solid #d4d6d9;border-left:5px solid #e8e8e8;background-color:#f9f9f9;width:auto;max-width:420px}
.banner-desc{font-size:14px;line-height:1.5}
.banner-desc .first-line{color:#5a98db;display:block;font-size:13px}
.banner-desc .second-line{color:#ba3772;display:block;font-size:13px;margin-bottom:0!important}
/* CPU卡片 - 匹配cpu.tpl desc-box */
.desc-box{margin-top:4px!important;display:flex;flex-wrap:wrap}
.desc-box .badge{font-family:Arial!important;font-weight:bold}
.desc-box .badge-score{color:#156ffb;font-weight:normal;background-image:linear-gradient(0deg,#fff,#f2f2f2)}
.desc-box .badge-warning{color:#fff;background-color:#fc9f48}
.desc-box .badge-light-dark{background-image:linear-gradient(0deg,#f2f2f2,#eeeeee)}
.badge{padding:2px 10px;font-size:12px;border-radius:4px;display:inline-block;vertical-align:middle}
.badge-dark{background:#333;color:#fff}
.badge-info{background:#0dcaf0;color:#000}
.badge-success{background:#198754;color:#fff}
.badge-danger{background:#dc3545;color:#fff}
.badge-warning{background:#ffc107;color:#000}
.card-body{padding:8px}
.p-2{padding:8px!important}
.d-flex{display:flex!important}
.mr-1{margin-right:4px!important}
.ml-1{margin-left:4px!important}
.mb-0{margin-bottom:0!important}
.mb-1{margin-bottom:4px!important}
.font-weight-bolder{font-weight:bolder!important}
.text-nowrap{white-space:nowrap!important}
.text-secondary{color:#6c757d!important}
.small{font-size:87.5%!important}
.overflow-hidden{overflow:hidden!important}
/* 产品卡片 - 匹配 product-item */
.product-item{background:#fff;border:1px solid #d4d6d9;box-shadow:0 5px 20px 3px rgba(230,233,249,0.3);display:flex;flex-direction:column;position:relative;max-width:420px;box-sizing:border-box}
.product-header{padding:15px;border-bottom:1px solid #eee;background:#f7f7f9;display:flex;justify-content:space-between;align-items:flex-start}
.product-title{color:#000;font-size:14px;font-weight:500;margin:0;word-break:break-all}
.product-stock{padding-left:10px;color:#a9a9a9;font-size:12px;position:relative;margin:0}
.product-stock::after{position:absolute;content:"";background:#d4d6d9;width:1px;height:12px;top:3px;left:0}
.product-stock.warning{color:#f0c000}
.product-stock.danger{color:#f87878}
.product-body{padding:15px 15px 0;flex:1;display:flex;flex-direction:column;gap:12px;background:#fff}
.product-description{font-size:13px;color:#666;line-height:1.6;margin:0;flex:1}
.product-description p{margin-bottom:0}
.product-footer{padding:5px 15px 0}
.product-price-section{margin:0;margin-bottom:10px}
.price-main{display:flex;align-items:baseline;gap:4px;color:#ff4d4f}
.price-main .currency{font-size:14px}
.price-main .amount{font-size:20px;font-weight:500}
.price-main .period{color:#999;font-size:13px}
.daily-average{color:#999;font-size:12px}
.daily-average b{color:#ff4d4f;font-size:15px;font-weight:700}
.btn-buy{display:block;padding:12px;background:var(--theme-color-1,#006eff);color:#fff;font-size:13px;text-align:center;text-decoration:none;margin:0 -15px;border-radius:0}
.btn-buy:hover{background:var(--theme-color-1,#0056d6);color:#fff}
.sold-out{display:block;padding:12px;background:#f8f9fa;color:#999;font-size:13px;text-align:center;margin:0 -15px}
/* 描述格式化 - 完全匹配购物车 */
.sdesc-wrapper{display:flex;flex-direction:column;gap:4px;font-size:12px}
.sdesc-table{display:flex;flex-direction:column}
.sdesc-row{display:flex;align-items:center;padding:7px 0;border-bottom:1px solid #f3f4f6;font-size:13px;line-height:1.4}
.sdesc-row:last-child{border-bottom:none}
.sdesc-label{color:#9ca3af;width:48px;flex-shrink:0;font-size:13px}
.sdesc-value{color:#1f2937;font-weight:600;flex:1;font-size:13px}
.sdesc-badge{padding:2px 10px;background:#eff6ff;color:#3b82f6;border:1px solid #bfdbfe;border-radius:12px;font-size:11px;white-space:nowrap;margin-left:8px}
.sdesc-kv{display:flex;flex-wrap:wrap;gap:2px 10px}
.sdesc-kv-item{display:inline-flex;align-items:baseline;font-size:12px;line-height:1.6}
.sdesc-kv-label{color:#9ca3af;white-space:nowrap;flex-shrink:0}
.sdesc-kv-label::after{content:':';margin-right:3px}
.sdesc-kv-value{color:#374151;font-weight:500;word-break:break-all}
.sdesc-tags{display:flex;flex-wrap:wrap;gap:4px 5px;margin-top:3px;padding-top:5px;border-top:1px dashed #e9ecef}
.sdesc-tag{display:inline-block;padding:2px 10px;background:#fef9ee;color:#b45309;border:1px solid #fde68a;border-radius:12px;font-size:11px;font-weight:500;white-space:nowrap;line-height:1.6}
/* content-item 格式（formatProductDescription输出） */
.product-description .content-item{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;width:100%}
.product-description .content-item .label-text{color:#212529;display:block;white-space:nowrap}
.product-description .content-item .value-text{color:#74788d}
/* ewy_tip - 匹配购物车 */
.ewy_tip{background-color:rgba(252,241,235,1);color:rgba(254,95,71,1)!important;margin-right:2px;min-width:max-content;padding:0 8px;height:24px;line-height:24px!important;font-size:12px!important;font-weight:bold;border-radius:2px;display:inline-block;margin-bottom:8px}

.aihelp-quick { padding: 12px 20px; border-top: 1px solid #e8e8e8; background: #fff; flex-shrink: 0; display: flex; flex-wrap: wrap; gap: 8px; }
.aihelp-quick .ai-ask-btn { padding: 6px 16px; font-size: 13px; border: 1px solid #d9d9d9; background: #fff; border-radius: 2px; cursor: pointer; color: #555; white-space: nowrap; transition: all 0.15s; }
.aihelp-quick .ai-ask-btn:hover { border-color: #006eff; color: #006eff; }

.aihelp-input-wrap { padding: 12px 20px; border-top: 1px solid #e8e8e8; background: #fff; flex-shrink: 0; display: flex; gap: 10px; }
.aihelp-input-wrap input { flex: 1; border: 1px solid #d9d9d9; border-radius: 2px; padding: 10px 14px; font-size: 14px; outline: none; }
.aihelp-input-wrap input:focus { border-color: #006eff; }
.aihelp-input-wrap .ai-send-btn { padding: 10px 24px; background: #006eff; color: #fff; border: none; border-radius: 2px; cursor: pointer; font-size: 14px; white-space: nowrap; flex-shrink: 0; }
.aihelp-input-wrap .ai-send-btn:hover { background: #0056d6; }
.aihelp-input-wrap .ai-send-btn.ai-stop-btn { background: #cf1322; }
.aihelp-input-wrap .ai-send-btn.ai-stop-btn:hover { background: #a8071a; }
.aihelp-input-wrap input:disabled { background: #f5f5f5; color: #999; }

@media (max-width: 768px) {
  .aihelp-chat { height: calc(100vh - 160px); }
  .ai-msg { max-width: 90%; }
}
</style>

<div class="aihelp-page">
  <div class="aihelp-chat">
    <div class="aihelp-chat-body" id="aihelpChatBody"></div>
    <div class="aihelp-toolbar">
      <button class="aihelp-clear-btn" id="aiClearBtn"><i class="bx bx-trash"></i> 清空对话</button>
    </div>
    <div class="aihelp-quick" id="aihelpQuickAsks"></div>
    <div class="aihelp-input-wrap">
      <input type="text" id="aihelpChatInput" placeholder="输入您的问题，按回车发送...">
      <button class="ai-send-btn" id="aihelpSendBtn">发送</button>
    </div>
  </div>
</div>

<script>
  var K = {$aiKnowledge};
  var QS = {$aiQuickQuestions};
  var WL = {$aiWelcomeLinks};
  var RETRY = {$aiRetry};
  var MAXT = {$aiMaxTurns};
  var TOOL_API = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=data';
  var SVC_API = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=services';
  var DEPT_API = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=departments';
  var SENS_API = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=sensitive';
  var OAPI_API = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=openapi';
  var DOCAPI_API = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=api_doc';
  var CHAT_PROXY = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=chat_stream';
  var KF_FALLBACK = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=chat&fallback=1';
{literal}
(function(){
  // ── 语法高亮 ──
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
  // ── Markdown 渲染 ──
  function md(t){
    t=String(t);
    // 保护代码块（占位符，链接/br不侵入）
    var codes=[];
    t=t.replace(/```(\w*)\n([\s\S]*?)```/g,function(m,lang,code){
      codes.push({lang:lang||'',code:code});
      return '%%CB'+codes.length+'%%';
    });
    // HTML 转义
    t=t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    // 行内代码
    t=t.replace(/`([^`]+)`/g,'<code>$1</code>');
    // 粗体 / 斜体
    t=t.replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>');
    t=t.replace(/\*(.+?)\*/g,'<em>$1</em>');
    // 链接 [text](url)
    t=t.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g,'<a href="$2" target="_blank">$1</a>');
    // 自动链接
    t=t.replace(/(^|[^\w"'=])(https?:\/\/[^\s<>\[\]]+)/g,'$1<a href="$2" target="_blank">$2</a>');
    // 无序/有序列表
    t=t.replace(/^(\s*)[-*]\s+(.+)$/gm,'$1<li>$2</li>');
    t=t.replace(/^(\s*)\d+\.\s+(.+)$/gm,'$1<li>$2</li>');
    t=t.replace(/((?:^|\n)\s*<li>[^\n]*<\/li>)+/g,function(m){
      return '<ul>'+m.replace(/^\n?/,'').replace(/\n/g,'')+'</ul>';
    });
    // 标题
    t=t.replace(/^### (.+)$/gm,'<h4>$1</h4>');
    t=t.replace(/^## (.+)$/gm,'<h3>$1</h3>');
    t=t.replace(/^# (.+)$/gm,'<h2>$1</h2>');
    // 表格解析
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
    // 分隔线
    t=t.replace(/^---+$/gm,'<hr>');
    // 换行
    t=t.replace(/\n{2,}/g,'\n');
    t=t.replace(/\n/g,'<br>');
    // 还原代码块（高亮 + 复制按钮）
    t=t.replace(/%%CB(\d+)%%/g,function(m,idx){
      var c=codes[parseInt(idx)-1];
      return '<div class="code-block-wrap"><div class="code-head"><span class="code-lang">'+c.lang+'</span><button class="code-copy-btn" onclick="copyCode(this)">复制</button></div><pre><code class="lang-'+c.lang+'">'+highlight(c.code,c.lang)+'</code></pre></div>';
    });
    return t;
  }
  // ── 一键复制 ──
  function copyCode(btn){
    var code=btn.parentElement.parentElement.querySelector('pre code').textContent;
    navigator.clipboard.writeText(code).then(function(){
      btn.textContent='已复制'; btn.classList.add('copied');
      setTimeout(function(){btn.textContent='复制';btn.classList.remove('copied');},2000);
    }).catch(function(){btn.textContent='失败';setTimeout(function(){btn.textContent='复制';},1500);});
  }
  window.copyCode=copyCode;
  // ── 前端知识库(最终兜底) ──
  function findAnswer(q){
    q=q.toLowerCase();
    for(var k in K){ if(q.indexOf(k.toLowerCase())!==-1) return K[k]; }
    return K['默认'];
  }
  // ── 知识库兜底(服务端) ──
  async function callFallback(q){
    var r=await fetch(KF_FALLBACK,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({q:q})});
    var d=await r.json(); return d.text||'';
  }
  // ── 生成状态控制 ──
  var abortCtrl=null;
  var isGenerating=false;
  function setGenerating(gen){
    isGenerating=gen;
    var btn=document.getElementById('aihelpSendBtn');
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
  // ── SSE流式调用 ──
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
  // ── 主调用(SSE优先,失败回退知识库) ──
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
  // ── 格式化价格周期 ──
  var PRICE_LABELS={monthly:'月',quarterly:'季',semiannually:'半年',annually:'年',biennially:'两年',triennially:'三年',onetime:'一次性',ontrial:'试用'};
  function formatPricePeriod(pricing){
    var arr=[];
    var order=['monthly','quarterly','semiannually','annually','biennially','triennially','onetime','ontrial'];
    for(var i=0;i<order.length;i++){
      var k=order[i]; if(pricing[k]){arr.push({label:PRICE_LABELS[k]||k,price:pricing[k],period:k});}
    }
    return arr;
  }
  // ── 日平均价格 ──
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
  // ── CPU卡片（完全匹配 cpu.tpl） ──
  function buildCpuCard(cpuStr){
    if(!cpuStr||typeof cpuStr!='string')return'';
    var lines=cpuStr.split('\n'); var html='';
    var badgeMap={'ep7':'badge-dark text-light','p8':'badge-dark text-light','g6':'badge badge-warning','s4':'badge-light-dark text-dark','e3':'badge-info text-light','e5v2':'badge-info text-light','e5v3':'badge-success text-light','e5v4':'badge-warning text-light','e7':'badge-dark text-light','u9':'badge-dark text-light','i9':'badge-dark text-light','i9xe':'badge-light-dark text-dark','i7':'badge-dark text-light','i5':'badge-info text-light','i3':'badge-info text-light','r9':'badge-danger text-light','r7':'badge-info text-light','r5':'badge-info text-light','r3':'badge-info text-light','rt':'badge-light-dark text-danger','ep':'badge-light-dark text-warning','epyc':'badge-light-dark text-warning','nv':'badge-success text-light'};
    var medalMap={'P8':'铂金','G6':'金牌','S4':'银牌','EP7':'EPYC'};
    for(var i=0;i<lines.length;i++){
      var line=lines[i].trim(); if(!line)continue;
      var parts=line.split(',');
      var badgeText=parts[0]?parts[0].trim():'';
      var fullName=parts[1]?parts[1].trim():'';
      var displayBadge=badgeText.substring(0,2).toUpperCase();
      var lowerBadge=badgeText.toLowerCase();
      var badgeColor=badgeMap[lowerBadge]||'badge-info text-light';
      var ssd='',freq='',freqClass='badge-info',score='',desc='';
      for(var j=2;j<parts.length;j++){
        var pp=parts[j].trim();
        var pl=pp.toLowerCase();
        if(pl==='ssd'){ssd='企业级SSD';}
        else if(pl.substring(pl.length-3)==='ghz'){
          freq=pp;
          var fv=parseFloat(freq);
          if(fv>5.5){freqClass='badge-danger';desc='单核+全核性能之王';}
          else if(fv>=5.0){freqClass='badge-danger';desc='单核超高性能';}
          else if(fv>=4.5){freqClass='badge-warning';desc='强劲单核性能';}
          else if(fv>=3.7){freqClass='badge-success';desc='中高性能，性价比之选';}
          else{freqClass='badge-info';desc='中等性能';}
        }
        else if(pl.substring(pl.length-1)==='分'){score=pp;}
        else if(!desc||desc===pp){desc=pp;}
      }
      html+='<div class="ewy-elem-quote grey-theme desc-box" style="border:1px solid #d4d6d9;flex-wrap:wrap">';
      html+='<div class="card-body p-2"><div class="d-flex">';
      html+='<div class="badge '+badgeColor+' mr-1" style="width:36px;height:36px;font-size:16px;display:flex;align-items:center;justify-content:center">'+esc(displayBadge)+'</div>';
      html+='<div class="ml-1"><div class="d-flex align-items-center text-nowrap">';
      html+='<h4 class="font-weight-bolder mb-0 mr-1 text-nowrap" style="font-size:14px;margin:0">'+esc(fullName)+'</h4>';
      if(medalMap[badgeText.toUpperCase()])html+='<span class="badge mr-1 mb-1 badge-dark">'+medalMap[badgeText.toUpperCase()]+'</span>';
      if(freq)html+='<span class="badge mr-1 mb-1 '+freqClass+'" style="display:initial!important">'+esc(freq)+'</span>';
      if(score)html+='<span class="badge mr-1 mb-1 badge-score">'+esc(score)+'</span>';
      if(ssd)html+='<span class="badge mr-1 mb-1 badge-light-dark">'+esc(ssd)+'</span>';
      html+='</div><div class="mb-1 text-secondary small overflow-hidden">'+esc(desc)+'</div></div>';
      html+='</div></div></div>';
    }
    return html;
  }
  // ── 构建分组信息栏（完全匹配购物车样式） ──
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
    h+=buildCpuCard(gf.cpu||'');
    return h;
  }
  // ── 构建产品卡片（完全匹配购物车样式） ──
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
      buyHtml='<a href="'+esc(p.buy_url||('/configure/'+p.id))+'" target="_blank" class="btn-buy">立即购买</a>';
    }else{
      buyHtml='<a href="'+esc(p.buy_url||('/configure/'+p.id))+'" target="_blank" class="btn-buy">了解详情</a>';
    }
    return '<div class="product-item">'+
      '<div class="product-header"><h5 class="product-title">'+esc(name)+'</h5>'+stockHtml+'</div>'+
      '<div class="product-body"><div class="product-description">'+descHtml+'</div></div>'+
      '<div class="product-footer">'+priceHtml+buyHtml+'</div>'+
      '</div>';
  }
  // ── 解析JSON工具 ──
  function parseTools(text){
    var tools=[],clean=text;
    // 1) 匹配 <tool_call>...</tool_call> XML格式（某些模型原生格式）
    var xmlRe=/<tool_call>\s*([\s\S]*?)\s*<\/tool_call>/g, m;
    while((m=xmlRe.exec(text))!==null){
      var inner=m[1].trim();
      // 可能内嵌```json代码块
      var jm=inner.match(/```\w*\s*\n?(\{[\s\S]*?\})\s*\n?```/);
      if(jm){
        try{var tj=JSON.parse(jm[1]);if(tj.tool)tools.push(tj);}catch(e){}
      }else{
        try{var tj2=JSON.parse(inner);if(tj2.tool)tools.push(tj2);}catch(e){}
      }
      clean=clean.replace(m[0],'');
    }
    // 2) 清除残留的 <tool_call> / </tool_call> 裸标签行
    clean=clean.replace(/<\/?tool_call>/g,'');
    // 3) 匹配代码块中的JSON
    var cbRe=/```\w*\s*\n?(\{[\s\S]*?\})\s*\n?```/g;
    while((m=cbRe.exec(clean))!==null){
      try{var t=JSON.parse(m[1]);if(t.tool)tools.push(t);clean=clean.replace(m[0],'')}catch(e){}
    }
    // 4) 匹配裸JSON（AI直接输出无代码块包裹的tool调用行）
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
  // ── 执行工具 ──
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
      case 'get_services':
        var r=await fetch(SVC_API);var d=await r.json();
        return d.code===0?JSON.stringify(d.data):'服务查询失败';
      case 'get_departments':
        var r=await fetch(DEPT_API);var d=await r.json();
        return d.code===0?JSON.stringify(d.data):'部门查询失败';
      case 'request_sensitive':
        var sid=tool.params?tool.params.id:'';
        var reason=tool.params?tool.params.reason||'诊断和解决问题':'';
        return await new Promise(function(resolve){
          showSensitiveConfirm(sid,reason,resolve);
        });
      case 'create_ticket':
        return {action:tool.tool,params:tool.params||{}};
      case 'show_product':
        var pid=tool.params?tool.params.pid:'';
        var r=await fetch(TOOL_API+'&type=product&id='+pid);var d=await r.json();
        return d.code===0?{action:'show_product',product:d.data}:null;
      case 'done':
        return {action:'done',msg:(tool.params?tool.params.msg:'')};
      case 'openapi':
        var oMethod=(tool.params?tool.params.method:'GET').toUpperCase();
        var oPath=tool.params?tool.params.path:'';
        var oParams=tool.params?tool.params.params||{}:{};
        var oBody=new FormData();
        oBody.append('method',oMethod);
        oBody.append('path',oPath);
        oBody.append('params',JSON.stringify(oParams));
        var oResp=await fetch(OAPI_API,{method:'POST',body:oBody});
        var oData=await oResp.json();
        return JSON.stringify(oData);
      case 'api_doc':
        var dModule=tool.params?tool.params.module:'';
        var dBody=new FormData();
        if(dModule) dBody.append('module',dModule);
        var dResp=await fetch(DOCAPI_API,{method:'POST',body:dBody});
        var dData=await dResp.json();
        return JSON.stringify(dData);
      default: return null;
    }
  }
  // ── 敏感信息授权弹窗 ──
  function showSensitiveConfirm(sid,reason,callback){
    var card=document.createElement('div'); card.className='ai-action-card ai-sensitive-card';
    card.innerHTML='<div class="ai-action-icon" style="background:#fff3e0;"><i class="bx bx-shield-quarter" style="color:#e65100;"></i></div><div class="ai-action-info"><strong>请求查看服务详细信息</strong><p style="color:#e65100;">服务ID: '+esc(sid)+'</p><div class="ai-action-detail">原因: '+esc(reason)+'<br><small style="color:#999;">包含: 主机名、IP、用户名、密码、端口等</small></div></div><div class="ai-action-btns"><button class="ai-act-btn cancel">拒绝</button><button class="ai-act-btn confirm" style="background:#e65100;border-color:#e65100;">授权查看</button></div>';
    body.appendChild(card); body.scrollTop=body.scrollHeight;
    card.querySelector('.confirm').onclick=async function(){
      card.querySelector('.confirm').disabled=true;
      card.querySelector('.confirm').textContent='获取中...';
      var r=await fetch(SENS_API+'&id='+sid);var d=await r.json();
      if(d.code===0){
        card.innerHTML='<div class="ai-action-icon" style="background:#e8f5e9;"><i class="bx bx-check-circle" style="color:#2e7d32;"></i></div><div class="ai-action-info"><strong>已授权</strong><p>敏感信息已提供给AI，请等待诊断结果</p></div>';
        callback(JSON.stringify(d.data));
      }else{
        card.innerHTML='<div class="ai-action-icon" style="background:#ffebee;"><i class="bx bx-error-circle" style="color:#c62828;"></i></div><div class="ai-action-info"><strong>获取失败</strong><p>'+esc(d.msg||'未知错误')+'</p></div>';
        callback(null);
      }
    };
    card.querySelector('.cancel').onclick=function(){
      card.innerHTML='<div class="ai-action-icon" style="background:#f5f5f5;"><i class="bx bx-x-circle" style="color:#999;"></i></div><div class="ai-action-info"><strong>已拒绝</strong><p>未授权查看敏感信息</p></div>';
      callback('{"rejected":true,"msg":"用户拒绝授权查看敏感信息"}');
    };
  }
  // ── 渲染动作卡片 ──
  function showActionCard(action){
    if(action.action==='create_ticket'){
      var p=action.params||{};
      var card=document.createElement('div'); card.className='ai-action-card';
      var infoHtml='<strong>确认提交工单</strong><p>'+esc(p.title||'')+'</p><div class="ai-action-detail">'+esc((p.content||'').substring(0,120))+'</div>';
      if(p.dptid) infoHtml+='<div class="ai-action-detail" style="margin-top:4px;font-size:11px;">部门ID: '+esc(p.dptid)+'</div>';
      if(p.service_id) infoHtml+='<div class="ai-action-detail" style="margin-top:4px;font-size:11px;">关联服务: #'+esc(p.service_id)+'</div>';
      card.innerHTML='<div class="ai-action-icon"><i class="bx bx-support"></i></div><div class="ai-action-info">'+infoHtml+'</div><div class="ai-action-btns"><button class="ai-act-btn cancel">取消</button><button class="ai-act-btn confirm">确认提交</button></div>';
      card.querySelector('.confirm').onclick=function(){
        card.querySelector('.confirm').disabled=true;
        card.querySelector('.confirm').textContent='跳转中...';
        var url='/submitticket?step=2&title='+encodeURIComponent(p.title||'')+'&desc='+encodeURIComponent(p.content||'');
        if(p.dptid) url+='&dptid='+encodeURIComponent(p.dptid);
        if(p.service_id) url+='&pid='+encodeURIComponent(p.service_id);
        window.open(url,'_blank');
      };
      card.querySelector('.cancel').onclick=function(){card.remove();};
      body.appendChild(card); body.scrollTop=body.scrollHeight;
    }else if(action.action=='show_product'){
      var p=action.product;
      var wrap=document.createElement('div'); wrap.className='ai-product-card-wrap';
      // 分组信息
      wrap.innerHTML=buildGroupInfo(p);
      // 产品卡片
      var cardDiv=document.createElement('div');
      cardDiv.className='ai-product-card';
      cardDiv.innerHTML=buildProductCard(p);
      wrap.appendChild(cardDiv);
      body.appendChild(wrap); body.scrollTop=body.scrollHeight;
    }
  }
  function esc(s){return String(s).replace(/</g,'&lt;').replace(/>/g,'&gt;');}
  var chatHistory=[]; // 持久对话历史
  // ── 截断历史，防止超模型上下文窗口 ──
  function trimHistory(h,maxTokens){
    var limit=typeof maxTokens==='number'?maxTokens:6000;
    var total=0;
    for(var i=h.length-1;i>=0;i--){
      total+=Math.ceil(String(h[i].content||'').length/2);
      if(total>=limit){
        var keep=Math.max(5,h.length-i);
        return h.slice(Math.max(0,h.length-keep));
      }
    }
    return h;
  }
  // ── 主对话流程 ──
  async function chatFlow(userMsg){
    chatHistory.push({role:'user',content:userMsg});
    var toolCallCount={};
    var parsed={text:'',tools:[]};
    for(var turn=0;turn<(typeof MAXT!=='undefined'?MAXT:10);turn++){
      var resp,retryCount=0,maxRetry=typeof RETRY!=='undefined'?RETRY:3;
      while(retryCount<=maxRetry){
        try{
          var sendHistory=trimHistory(chatHistory.slice(),6000);
          resp=await callAI(sendHistory);
          break;
        }
        catch(e){
          retryCount++;
          if(retryCount>maxRetry){return findAnswer(userMsg);}
          var retryBubble=body.querySelector('.ai-msg.bot:last-child');
          if(retryBubble) retryBubble.innerHTML='<div class="ai-thinking-dots"><span></span><span></span><span></span></div> 请求失败，正在重试 ('+retryCount+'/'+maxRetry+')...';
          await new Promise(function(r){setTimeout(r,1500);});
        }
      }
      parsed=parseTools(resp);
      chatHistory.push({role:'assistant',content:parsed.text||resp});
      // 如果解析到工具调用，更新最后一个气泡（移除原始JSON）
      if(parsed.tools.length>0){
        // 检查是否同一工具反复调用（超过2次停止）
        for(var ti=0;ti<parsed.tools.length;ti++){
          var tn=parsed.tools[ti].tool;
          toolCallCount[tn]=(toolCallCount[tn]||0)+1;
          if(toolCallCount[tn]>2){
            chatHistory.push({role:'system',content:'工具 '+tn+' 已重复调用多次，请停止并告知用户当前信息。'});
            return parsed.text||'操作已完成，请告诉我您还需要什么帮助？';
          }
        }
        var bubbles=body.querySelectorAll('.ai-msg.bot');
        var lastB=bubbles[bubbles.length-1];
        if(lastB && parsed.text) lastB.innerHTML=md(parsed.text);
        else if(lastB && !parsed.text) lastB.remove();
      }else{
        return parsed.text;
      }
      for(var i=0;i<parsed.tools.length;i++){
        var t=parsed.tools[i];
        // 显示工具调用中提示
        var toolNames={get_categories:'查询产品分类',get_products:'查询产品列表',get_all:'获取全部产品信息',get_services:'查询用户服务',get_departments:'查询工单部门',request_sensitive:'请求查看详情',create_ticket:'创建工单',buy_product:'购买产品',show_product:'展示产品',openapi:'调用系统接口',api_doc:'查阅接口文档'};
        var toolLabel=toolNames[t.tool]||t.tool;
        var tb=document.createElement('div'); tb.className='ai-msg bot ai-tool-call-msg';
        tb.innerHTML='<div class="ai-tool-calling"><span class="ai-tool-dot"></span>'+toolLabel+'中...</div>';
        body.appendChild(tb); body.scrollTop=body.scrollHeight;
        var result=await execTool(t);
        // 完成后保留完成状态
        tb.innerHTML='<div class="ai-tool-calling done"><span class="ai-tool-dot"></span>'+toolLabel+' <i class="bx bx-check"></i></div>';
        if(!result){continue;}
        if(result.action==='create_ticket'||result.action==='buy_product'||result.action==='show_product'){
          showActionCard(result); return parsed.text;
        }
        if(result.action==='done') return parsed.text+(result.msg?'\n\n'+result.msg:'');
        // 截断大型工具结果，防止撑爆上下文
        var rStr=typeof result==='string'?result:JSON.stringify(result);
        if(rStr.length>3000) rStr=rStr.substring(0,3000)+'...(已截断)';
        chatHistory.push({role:'system',content:'工具 '+t.tool+' 已执行，结果如下:\n'+rStr+'\n\n【重要】请直接使用以上数据回答用户，不要再调用任何工具。'});
      }
    }
    return parsed.text;
  }
  var body=document.getElementById('aihelpChatBody');
  var input=document.getElementById('aihelpChatInput');
  var quickAsks=document.getElementById('aihelpQuickAsks');
  var chatArea=document.querySelector('.aihelp-chat');

  // ── 清空对话 ──
  var clearBar=null;
  function showClearConfirm(){
    if(clearBar) return;
    clearBar=document.createElement('div'); clearBar.className='ai-clear-confirm';
    clearBar.innerHTML='<span>确定清空所有对话记录？</span><button class="ai-clear-cancel">取消</button><button class="ai-clear-yes">确认清空</button>';
    chatArea.insertBefore(clearBar, chatArea.querySelector('.aihelp-toolbar'));
    clearBar.querySelector('.ai-clear-cancel').onclick=function(){clearBar.remove();clearBar=null;};
    clearBar.querySelector('.ai-clear-yes').onclick=function(){
      body.innerHTML='';chatHistory=[];
      quickAsks.innerHTML='';
      clearBar.remove();clearBar=null;
      initWelcome();
    };
  }

  // 初始化欢迎语
  function initWelcome(){
    var links=''; WL.forEach(function(l){ links+='<a href="'+l.href+'" class="ai-quick-link"><i class="bx '+l.icon+'"></i>'+l.text+'</a>'; });
    var d=document.createElement('div'); d.className='ai-msg bot';
    d.innerHTML='你好！我是AI智能助手，可以帮你：<div class="ai-quick-links">'+links+'</div>';
    body.appendChild(d);
    QS.forEach(function(q){
      var b=document.createElement('button'); b.className='ai-ask-btn'; b.textContent=q.text;
      b.setAttribute('data-ask',q.ask); quickAsks.appendChild(b);
    });
  }
  initWelcome();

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
  document.getElementById('aihelpSendBtn').addEventListener('click',sendMsg);
  document.getElementById('aiClearBtn').addEventListener('click',showClearConfirm);
  input.addEventListener('keydown',function(e){if(e.keyCode===13)sendMsg();});
  quickAsks.addEventListener('click',function(e){
        if(isGenerating) return;
        var b=e.target.closest('.ai-ask-btn'); if(!b) return;
        var a=b.getAttribute('data-ask'); if(!a) return;
        addMsg(a,'user');
        chatFlow(a);
      });
})();
{/literal}
</script>
