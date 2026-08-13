<?php
/**
 * AI 智能助手插件 — 路径引导文件（与主题、框架全局常量彻底解耦）
 *
 * 所有路径都从插件自身位置推算，保证在以下任意环境均可运行：
 *   - 项目根直接放 ewy_config.json（开发态/扁平结构）
 *   - 项目根含 public/ 子目录（生产部署）
 *   - DOCUMENT_ROOT 与项目根不一致
 *   - CMF_ROOT 未定义
 *
 * 提供以下常量（带防重复定义）：
 *   AI_PLUGIN_DIR     插件目录绝对路径（带尾部分隔符）
 *   AI_PROJECT_ROOT   项目根绝对路径（带尾部分隔符）
 *   AI_CONFIG_FILE    插件配置文件绝对路径
 *   AI_EWY_JSON       ewy_config.json 实际所在路径（找不到则回退默认值）
 *   AI_RUNTIME_TEMP   模板缓存目录（用于清理）
 */

if (defined('AI_PLUGIN_DIR')) return; // 防重复加载

// 1. 插件目录：bootstrap.php 位于 plugins/addons/ai_assistant/
define('AI_PLUGIN_DIR', __DIR__ . DIRECTORY_SEPARATOR);

// 2. 项目根候选：从插件目录上溯 3 层（plugins/addons/ai_assistant → 根）
$rootCandidates = [];
$up3 = dirname(__DIR__, 3);
$rootCandidates[] = rtrim($up3, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
// 部署结构：项目根/public/ewy...  → 此时插件在 项目根/plugins/...
// 上溯 3 层会到 public/，需再上溯一层
$rootCandidates[] = rtrim(dirname($up3), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
// 个别框架会把 plugins 放在 项目根/plugins/ 目录下，此时已正确，无需变化

$projectRoot = $rootCandidates[0];
foreach ($rootCandidates as $c) {
    // 用 ewy_config.json 或 install.php 或 themes/ 作为项目根标志
    if (is_file($c . 'ewy_config.json')
        || (is_dir($c . 'themes') && is_dir($c . 'plugins'))
        || is_file($c . 'ewy_config.php')) {
        $projectRoot = $c;
        break;
    }
}
define('AI_PROJECT_ROOT', $projectRoot);

// 3. 插件配置文件（唯一权威来源）
define('AI_CONFIG_FILE', AI_PLUGIN_DIR . 'config' . DIRECTORY_SEPARATOR . 'ai_config.php');

// 4. ewy_config.json 实际路径（依次探测多个候选位置）
$ewyCandidates = [
    AI_PROJECT_ROOT . 'ewy_config.json',
    AI_PROJECT_ROOT . 'public' . DIRECTORY_SEPARATOR . 'ewy_config.json',
    dirname(AI_PROJECT_ROOT) . DIRECTORY_SEPARATOR . 'ewy_config.json',
];
$ewyPath = $ewyCandidates[0]; // 找不到时回退第一个
foreach ($ewyCandidates as $c) {
    if (is_file($c)) { $ewyPath = $c; break; }
}
define('AI_EWY_JSON', $ewyPath);

// 5. 模板缓存目录（清理用）
$tempCandidates = [
    AI_PROJECT_ROOT . 'data' . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR . 'temp',
    AI_PROJECT_ROOT . 'public' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR . 'temp',
    AI_PROJECT_ROOT . 'data' . DIRECTORY_SEPARATOR . 'runtime_temp',
];
$tempDir = $tempCandidates[0];
foreach ($tempCandidates as $c) {
    if (is_dir($c)) { $tempDir = $c; break; }
}
define('AI_RUNTIME_TEMP', $tempDir);

/**
 * 读取 ewy_config.json 为数组（找不到返回空数组，每次实时读取）
 */
function ai_ewy_config() {
    if (!is_file(AI_EWY_JSON)) return [];
    $data = json_decode(@file_get_contents(AI_EWY_JSON), true);
    return is_array($data) ? $data : [];
}

/**
 * 把任意键写回 ewy_config.json（保留其它字段）
 */
function ai_ewy_config_write(array $overrides) {
    $data = ai_ewy_config();
    foreach ($overrides as $k => $v) $data[$k] = $v;
    $dir = dirname(AI_EWY_JSON);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents(AI_EWY_JSON, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
