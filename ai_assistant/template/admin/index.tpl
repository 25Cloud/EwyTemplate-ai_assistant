<section class="admin-main">
  <div class="container-fluid">
    <div class="page-container">
      <div class="card">
        <div class="card-body">
          <div class="card-title row">
            <div style="padding:0 15px;">{$Title}</div>
            <div class="col-lg-8 col-md-12 col-sm-12">
              {foreach $PluginsAdminMenu as $v}
                {if $v['custom']}
                  <span class="ml-2"><a class="h5" href="{$v.url}" target="_blank">{$v.name}</a></span>
                {else/}
                  <span class="ml-2"><a class="h5" href="{$v.url}">{$v.name}</a></span>
                {/if}
              {/foreach}
            </div>
          </div>

          <div class="tab-content mt-4">
            <div class="table-body">
              {if isset($success_message)}
              <div class="alert alert-success alert-dismissible" role="alert">
                {$success_message}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              {/if}

              <form method="post" id="aiForm">
                <!-- 浮窗开关 -->
                <div class="card mb-3">
                  <div class="card-header"><strong>浮窗控制</strong></div>
                  <div class="card-body">
                    <label class="form-check form-switch">
                      <input class="form-check-input" type="checkbox" name="ai_floating_enabled" value="1" {if $ai_floating_enabled}checked{/if}>
                      <span class="form-check-label fw-semibold">{if $ai_floating_enabled}已开启{else/}已关闭{/if}</span>
                    </label>
                    <div class="form-text text-muted">开启后前台右下角显示AI浮窗按钮（未配置OpenAI Key时使用内置知识库回复）</div>
                  </div>
                </div>

                <!-- OpenAI API 配置 -->
                <div class="card mb-3">
                  <div class="card-header"><strong>OpenAI API 配置</strong></div>
                  <div class="card-body">
                    <div class="mb-3">
                      <label class="form-label fw-semibold">API Key</label>
                      <input type="password" class="form-control" name="openai_key" value="{$ai_vals.openai_key}" placeholder="sk-... 不填则使用内置知识库">
                      <div class="form-text text-muted">OpenAI 或兼容接口的 API Key，留空则仅使用内置知识库</div>
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">API 地址</label>
                      <input type="text" class="form-control" name="openai_url" value="{$ai_vals.openai_url}" placeholder="https://api.openai.com/v1/chat/completions">
                      <div class="form-text text-muted">默认 OpenAI 官方地址，也可填写中转/兼容接口地址</div>
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">模型名称</label>
                      <input type="text" class="form-control" name="openai_model" value="{$ai_vals.openai_model}" placeholder="gpt-3.5-turbo">
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">重试次数</label>
                      <input type="number" class="form-control" name="openai_retry" value="{$ai_vals.openai_retry}" min="0" max="10" placeholder="3">
                      <div class="form-text text-muted">AI 请求失败后的最大重试次数（0 表示不重试），超过后自动 fallback 到知识库</div>
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">系统提示词</label>
                      <textarea class="form-control" name="openai_prompt" rows="6">{$ai_vals.openai_prompt}</textarea>
                      <div class="form-text text-muted">定义AI助手的角色和行为，包含工具调用说明</div>
                    </div>
                  </div>
                </div>

                <!-- 多模型配置 -->
                <div class="card mb-3">
                  <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                      <strong>多模型 Fallback 配置</strong>
                      <span class="badge bg-azure text-white ms-2">可选</span>
                    </div>
                    <label class="form-check form-switch m-0">
                      <input class="form-check-input" type="checkbox" name="openai_multi_model" value="1" {if !empty($ai_vals.openai_multi_model)}checked{/if} onchange="document.getElementById('modelPoolSection').style.display=this.checked?'block':'none';">
                      <span class="form-check-label small">启用多模型</span>
                    </label>
                  </div>
                  <div class="card-body" id="modelPoolSection" style="display:{if !empty($ai_vals.openai_multi_model)}block{else/}none{/if};">
                    <div class="form-text text-muted mb-3">启用后，上方主模型配置将作为第一个模型，下方列表作为备用模型依次尝试。当某个模型请求失败时自动切换到下一个。</div>
                    <div class="table-responsive">
                      <table class="table table-vcenter table-nowrap mb-0" id="modelTable">
                        <thead>
                          <tr>
                            <th style="width:20%">模型名称</th>
                            <th style="width:30%">API Key</th>
                            <th style="width:25%">API 地址</th>
                            <th style="width:20%">模型标识</th>
                            <th style="width:60px"></th>
                          </tr>
                        </thead>
                        <tbody>
                          {if !empty($ai_vals.openai_models)}
                          {foreach $ai_vals.openai_models as $m}
                          <tr>
                            <td><input type="text" class="form-control form-control-sm" name="model_name[]" value="{$m.name}" placeholder="如：GPT-4"></td>
                            <td><input type="password" class="form-control form-control-sm" name="model_key[]" value="{$m.key}" placeholder="sk-..."></td>
                            <td><input type="text" class="form-control form-control-sm" name="model_url[]" value="{$m.url}" placeholder="https://..."></td>
                            <td><input type="text" class="form-control form-control-sm" name="model_model[]" value="{$m.model}" placeholder="gpt-4"></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ti ti-trash"></i></button></td>
                          </tr>
                          {/foreach}
                          {/if}
                        </tbody>
                      </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-3" onclick="addModelRow()">
                      <i class="ti ti-plus me-1"></i> 添加备用模型
                    </button>
                  </div>
                </div>

                <!-- 知识库配置 -->
                <div class="card mb-3">
                  <div class="card-header d-flex align-items-center justify-content-between">
                    <strong>知识库配置</strong>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addKwRow()">
                      <i class="ti ti-plus me-1"></i> 添加条目
                    </button>
                  </div>
                  <div class="card-body p-0">
                    <div class="table-responsive">
                      <table class="table table-vcenter table-nowrap mb-0" id="kwTable">
                        <thead>
                          <tr>
                            <th style="width:25%">匹配关键词</th>
                            <th>回复内容（支持Markdown）</th>
                            <th style="width:60px"></th>
                          </tr>
                        </thead>
                        <tbody>
                          {foreach $knowledge as $item}
                          <tr>
                            <td><input type="text" class="form-control form-control-sm" name="kw_key[]" value="{$item.keyword}" placeholder="关键词"></td>
                            <td><textarea class="form-control form-control-sm" name="kw_reply[]" rows="2" placeholder="回复内容，支持 [链接文字](URL)">{$item.reply}</textarea></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ti ti-trash"></i></button></td>
                          </tr>
                          {/foreach}
                        </tbody>
                      </table>
                    </div>
                    {if empty($knowledge)}
                    <div class="text-muted p-3 text-center" id="kwEmpty">暂无知识库条目，点击右上角"添加条目"</div>
                    {/if}
                  </div>
                  <div class="card-footer text-muted">
                    匹配关键词时采用包含匹配。回复支持 Markdown 链接格式 <code>[文字](URL)</code>，如 <code>[购物车](/cart)</code>
                  </div>
                </div>

                <!-- 用户鉴权 & 用量控制 -->
                <div class="card mb-3">
                  <div class="card-header"><strong>用户鉴权 & 用量控制</strong></div>
                  <div class="card-body">
                    <div class="mb-3">
                      <label class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="auth_required" value="1" {if !isset($ai_vals.auth_required) || $ai_vals.auth_required}checked{/if}>
                        <span class="form-check-label fw-semibold">要求用户登录</span>
                      </label>
                      <div class="form-text text-muted">开启后，未登录用户无法使用AI助手，前端会提示登录</div>
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">单日用量上限</label>
                      <input type="number" class="form-control" name="daily_limit" value="{$ai_vals.daily_limit}" min="0" max="9999" placeholder="50" style="max-width:180px;">
                      <div class="form-text text-muted">每个用户每天最多可请求AI的次数，0 表示不限制。达到上限后提示"今日次数已用完"</div>
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">最大工具调用轮次</label>
                      <input type="number" class="form-control" name="max_turns" value="{$ai_vals.max_turns}" min="1" max="99" placeholder="10" style="max-width:180px;">
                      <div class="form-text text-muted">单次对话中AI最多可连续调用工具的轮次数（如查询分类→查产品→展示卡片=3轮），建议5-15</div>
                    </div>
                  </div>
                </div>

                <!-- 可用工具列表 -->
                <div class="card mb-3">
                  <div class="card-header"><strong>AI 可用工具</strong></div>
                  <div class="card-body">
                    <div class="row g-3">
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">1</span>
                              <strong>get_categories</strong>
                            </div>
                            <p class="text-muted small mb-0">获取所有产品分类（含标语/tip/CPU型号/标签）</p>
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">2</span>
                              <strong>get_products</strong>
                            </div>
                            <p class="text-muted small mb-0">获取指定分类下所有产品（含完整定价周期、初装费、自定义字段）</p>
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">3</span>
                              <strong>get_services</strong>
                            </div>
                            <p class="text-muted small mb-0">查询当前用户名下的产品服务列表</p>
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">4</span>
                              <strong>request_sensitive</strong>
                            </div>
                            <p class="text-muted small mb-0">请求用户授权查看敏感信息（IP/密码/端口等）</p>
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">5</span>
                              <strong>get_departments</strong>
                            </div>
                            <p class="text-muted small mb-0">查询可用的工单部门列表</p>
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">6</span>
                              <strong>create_ticket</strong>
                            </div>
                            <p class="text-muted small mb-0">帮用户创建工单（提交后用户确认）</p>
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">7</span>
                              <strong>show_product</strong>
                            </div>
                            <p class="text-muted small mb-0">展示产品详情卡片（含价格简介，用户点击前往选购）</p>
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6 col-lg-4">
                        <div class="card card-sm border">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge bg-blue text-white me-2">8</span>
                              <strong>done</strong>
                            </div>
                            <p class="text-muted small mb-0">操作完成确认（带提示消息）</p>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="mt-3 small text-muted">
                      <i class="ti ti-info-circle me-1"></i> AI 系统提示词中包含详细的工具调用说明，可在上方"系统提示词"中编辑
                    </div>
                  </div>
                </div>

                <button type="submit" class="btn btn-primary">
                  <i class="ti ti-device-floppy me-1"></i> 保存配置
                </button>
              </form>
            </div>
          </div>

          <!-- Token 统计面板 -->
          <div class="mt-4">
            <button type="button" class="btn btn-outline-info" id="toggleStatsBtn" onclick="loadStats()">
              <i class="ti ti-chart-bar me-1"></i> Token 用量统计
            </button>
            <div id="statsPanel" style="display:none;" class="mt-3">
              <div class="row mb-3">
                <div class="col-md-2">
                  <select id="statsDays" class="form-control form-control-sm" onchange="loadStats()">
                    <option value="7">近7天</option>
                    <option value="14">近14天</option>
                    <option value="30">近30天</option>
                    <option value="90">近90天</option>
                  </select>
                </div>
              </div>
              <div class="row mb-3" id="statsSummary"></div>
              <div class="row">
                <div class="col-md-7">
                  <div class="card"><div class="card-body">
                    <h6 class="card-title">每日用量趋势</h6>
                    <canvas id="statsChart" height="200"></canvas>
                  </div></div>
                </div>
                <div class="col-md-5">
                  <div class="card"><div class="card-body">
                    <h6 class="card-title">模型消耗分布</h6>
                    <canvas id="modelChart" height="200"></canvas>
                  </div></div>
                </div>
              </div>
              <div class="card mt-3"><div class="card-body">
                <h6 class="card-title">用户消耗排行</h6>
                <div class="table-responsive">
                  <table class="table table-sm table-striped" id="userTable">
                    <thead><tr><th>#</th><th>用户</th><th>请求次数</th><th>输入Token</th><th>输出Token</th><th>合计Token</th></tr></thead>
                    <tbody></tbody>
                  </table>
                </div>
              </div></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
function addModelRow() {
  var tbody = document.querySelector('#modelTable tbody');
  var tr = document.createElement('tr');
  tr.innerHTML = '<td><input type="text" class="form-control form-control-sm" name="model_name[]" value="" placeholder="如：GPT-4"></td>' +
    '<td><input type="password" class="form-control form-control-sm" name="model_key[]" value="" placeholder="sk-..."></td>' +
    '<td><input type="text" class="form-control form-control-sm" name="model_url[]" value="" placeholder="https://..."></td>' +
    '<td><input type="text" class="form-control form-control-sm" name="model_model[]" value="" placeholder="gpt-4"></td>' +
    '<td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove()"><i class="ti ti-trash"></i></button></td>';
  tbody.appendChild(tr);
  tr.querySelector('input').focus();
}

function addKwRow() {
  var empty = document.getElementById('kwEmpty');
  if (empty) empty.remove();
  var tbody = document.querySelector('#kwTable tbody');
  var tr = document.createElement('tr');
  tr.innerHTML = '<td><input type="text" class="form-control form-control-sm" name="kw_key[]" value="" placeholder="关键词"></td>' +
    '<td><textarea class="form-control form-control-sm" name="kw_reply[]" rows="2" placeholder="回复内容，支持 [链接文字](URL)"></textarea></td>' +
    '<td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove()"><i class="ti ti-trash"></i></button></td>';
  tbody.appendChild(tr);
  tr.querySelector('input').focus();
}

// ── Token 统计 ──
var statsChartInstance = null, modelChartInstance = null;
function loadStats() {
  var panel = document.getElementById('statsPanel');
  if (panel.style.display === 'none') { panel.style.display = 'block'; } else { panel.style.display = 'none'; return; }
  var days = document.getElementById('statsDays').value;
  var statsUrl = '/addons?_plugin=ai_assistant&_controller=index&_action=index&action=stats&days=' + days;
  fetch(statsUrl).then(function(r){return r.json();}).then(function(resp){
    if (resp.status !== 200) return;
    var d = resp.data, s = d.summary;
    // 摘要卡片
    document.getElementById('statsSummary').innerHTML =
      '<div class="col-md-3"><div class="card text-center"><div class="card-body"><h4>' + s.totalRequests + '</h4><small class="text-muted">总请求次数</small></div></div></div>' +
      '<div class="col-md-3"><div class="card text-center"><div class="card-body"><h4>' + formatNum(s.totalInput) + '</h4><small class="text-muted">输入Token</small></div></div></div>' +
      '<div class="col-md-3"><div class="card text-center"><div class="card-body"><h4>' + formatNum(s.totalOutput) + '</h4><small class="text-muted">输出Token</small></div></div></div>' +
      '<div class="col-md-3"><div class="card text-center"><div class="card-body"><h4>' + formatNum(s.totalInput + s.totalOutput) + '</h4><small class="text-muted">Token 总计</small></div></div></div>';
    // 每日趋势图
    if (typeof Chart !== 'undefined') {
      var labels = d.daily.map(function(x){return x.date.substring(5);});
      var inputData = d.daily.map(function(x){return x.input;});
      var outputData = d.daily.map(function(x){return x.output;});
      if (statsChartInstance) statsChartInstance.destroy();
      statsChartInstance = new Chart(document.getElementById('statsChart'), {
        type: 'bar', data: {
          labels: labels,
          datasets: [{label:'输入Token',data:inputData,backgroundColor:'rgba(54,162,235,0.7)'},{label:'输出Token',data:outputData,backgroundColor:'rgba(255,159,64,0.7)'}]
        }, options: {responsive:true, scales:{x:{stacked:true},y:{stacked:true,beginAtZero:true}}}
      });
      // 模型分布饼图
      var modelLabels = Object.keys(d.models), modelData = modelLabels.map(function(k){return d.models[k].input + d.models[k].output;});
      var colors = ['#36a2eb','#ff6384','#ff9f40','#4bc0c0','#9966ff','#c9cbcf','#e7e9ed','#7bc8a4','#f7dc6f','#bb8fce'];
      if (modelChartInstance) modelChartInstance.destroy();
      modelChartInstance = new Chart(document.getElementById('modelChart'), {
        type: 'doughnut', data: {labels:modelLabels, datasets:[{data:modelData, backgroundColor:colors.slice(0,modelLabels.length)}]},
        options: {responsive:true, plugins:{legend:{position:'bottom',labels:{boxWidth:12}}}}
      });
    }
    // 用户排行表
    var tbody = document.querySelector('#userTable tbody'); tbody.innerHTML = '';
    d.users.forEach(function(u, i){
      tbody.innerHTML += '<tr><td>'+(i+1)+'</td><td>'+esc(u.username)+'</td><td>'+u.requests+'</td><td>'+formatNum(u.input)+'</td><td>'+formatNum(u.output)+'</td><td>'+formatNum(u.input+u.output)+'</td></tr>';
    });
    if (d.users.length === 0) tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">暂无数据</td></tr>';
  });
}
function formatNum(n){if(n>=1e6)return(n/1e6).toFixed(1)+'M';if(n>=1e3)return(n/1e3).toFixed(1)+'K';return n;}
function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
</script>
