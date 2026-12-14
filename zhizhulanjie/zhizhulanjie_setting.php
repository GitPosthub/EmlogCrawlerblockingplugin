<?php

//蜘蛛拦截插件的后台设置页


if (!defined('EMLOG_ROOT')) {
    die('err');
}

if (!class_exists('ZhizhuFangyu', false)) {
    include __DIR__ . '/zhizhulanjie.php';
}

/**
 * 保存配置action=setting时被plugin.php调用，返回false表示失败
 * @return bool
 */
function plugin_setting()
{
    $cunchu = Storage::getInstance('zhizhulanjie');

    // 清空拦截日志
    $dongzuo = Input::postStrVar('dongzuo', '');
    if ($dongzuo === 'qingkong') {
        $zz = ZhizhuFangyu::getShili();
        $zz->jianBiao();
        $biao = $zz->getBiao();
        Database::getInstance()->query("TRUNCATE TABLE `$biao`");
        return true;
    }

    // 总开关
    $kaiguan = Input::postIntVar('kaiguan', 0);
    $cunchu->setValue('kaiguan', $kaiguan ? 1 : 0, 'number');

    // 日志
    $rizhi = Input::postIntVar('rizhi', 0);
    $cunchu->setValue('rizhi', $rizhi ? 1 : 0, 'number');

    $tianshu = Input::postIntVar('tianshu', 30, 1, 3650);
    $cunchu->setValue('tianshu', $tianshu, 'number');

    // 拦截处置
    $zhuangtaima = Input::postIntVar('zhuangtaima', 403, 100, 599);
    $cunchu->setValue('zhuangtaima', $zhuangtaima, 'number');

    $tishi = Input::postStrVar('tishi', '你爬出什么东西了？');
    if (trim($tishi) === '') {
        $tishi = '你爬出什么东西了？';
    }
    $cunchu->setValue('tishi', $tishi, 'string');

    // 智能指纹默认 0 = 关闭
    $zhiwen = Input::postIntVar('zhiwen', 0);
    $cunchu->setValue('zhiwen', $zhiwen ? 1 : 0, 'number');

    // 各类规则开关
    $guize = array(
        'ai'         => Input::postIntVar('gz_ai', 0) ? 1 : 0,
        'cesu'       => Input::postIntVar('gz_cesu', 0) ? 1 : 0,
        'yingxiao'   => Input::postIntVar('gz_yingxiao', 0) ? 1 : 0,
        'jiaoben'    => Input::postIntVar('gz_jiaoben', 0) ? 1 : 0,
        'wutou'      => Input::postIntVar('gz_wutou', 0) ? 1 : 0,
        'shenming'   => Input::postIntVar('gz_shenming', 0) ? 1 : 0,
    );
    $cunchu->setValue('guize', $guize, 'array');

    // IP白名单
    $ipYuan = Input::postStrVar('ipbaiming', '');
    $ipBaiming = array();
    foreach (explode("\n", str_replace("\r", "", $ipYuan)) as $hang) {
        $hang = trim($hang);
        if ($hang !== '' && $hang[0] !== '#') {
            $ipBaiming[] = $hang;
        }
    }
    $cunchu->setValue('ipbaiming', $ipBaiming, 'array');

    // 自定义UA
    $zidingYuan = Input::postStrVar('zidingyi', '');
    $ziding = array();
    foreach (explode("\n", str_replace("\r", "", $zidingYuan)) as $hang) {
        $hang = trim($hang);
        if ($hang !== '') {
            $ziding[] = $hang;
        }
    }
    $cunchu->setValue('zidingyi', $ziding, 'array');

    // SEO白名单
    $seoYuan = Input::postStrVar('seobaiming', '');
    $seoBaiming = array();
    foreach (explode("\n", str_replace("\r", "", $seoYuan)) as $hang) {
        $hang = trim($hang);
        if ($hang !== '') {
            $seoBaiming[] = $hang;
        }
    }
    $cunchu->setValue('seobaiming', $seoBaiming, 'array');

    // UA白名单
    $uaYuan = Input::postStrVar('uabaiming', '');
    $uaBaiming = array();
    foreach (explode("\n", str_replace("\r", "", $uaYuan)) as $hang) {
        $hang = trim($hang);
        if ($hang !== '') {
            $uaBaiming[] = $hang;
        }
    }
    $cunchu->setValue('uabaiming', $uaBaiming, 'array');

    // 初始化日志
    ZhizhuFangyu::getShili()->jianBiao();

    return true;
}

/**
 * 设置页
 * @return void
 */
function plugin_setting_view()
{
    $zz = ZhizhuFangyu::getShili();
    $cfg = $zz->getPeizhi();

    $kaiguan = $cfg['kaiguan'] ? 1 : 0;
    $rizhi = $cfg['rizhi'] ? 1 : 0;
    $tianshu = (int)$cfg['tianshu'];
    $zhuangtaima = (int)$cfg['zhuangtaima'];
    $tishi = htmlspecialchars($cfg['tishi'], ENT_QUOTES, 'UTF-8');
    $zhiwen = $cfg['zhiwen'] ? 1 : 0;
    $guize = $cfg['guize'];
    $ipBaiming = implode("\n", $cfg['ipbaiming']);
    $ziding = htmlspecialchars(implode("\n", $cfg['zidingyi']), ENT_QUOTES, 'UTF-8');
    $seoBaiming = implode("\n", $cfg['seobaiming']);
    $uaBaiming = implode("\n", $cfg['uabaiming']);

    // 拦截统计
    $tongji = zhizhu_tongji();

    // 规则卡片
    $gzKapi = array(
        'ai' => array(
            'title' => 'AI 大模型与数据挖掘爬虫',
            'duanming' => 'AI 爬虫',
            'badge' => 'badge-warning',
            'jieshao' => '拦截 GPTBot、ClaudeBot、Google-Extended、GoogleOther、Applebot-Extended、CCBot、PerplexityBot、Amazonbot 等训练数据抓取。',
        ),
        'cesu' => array(
            'title' => '测速 / 压测工具',
            'duanming' => '测速工具',
            'badge' => 'badge-danger',
            'jieshao' => '拦截 ITDOG、站长之家、17ce、Boce、天眼等全网拨测工具，让恶意测速变红（超时）。',
        ),
        'yingxiao' => array(
            'title' => '恶意营销与高资源消耗爬虫',
            'duanming' => '营销采集',
            'badge' => 'badge-info',
            'jieshao' => '拦截 Bytespider（字节）、PetalBot（花瓣）、AhrefsBot、SemrushBot、MJ12bot、DotBot 等高消耗采集爬虫。',
        ),
        'jiaoben' => array(
            'title' => '脚本与命令行自动化工具',
            'duanming' => '脚本工具',
            'badge' => 'badge-secondary',
            'jieshao' => '拦截 curl、wget、Python（requests/aiohttp/urllib）、Java、Go-http-client、Node.js、axios、okhttp 等。若服务器有健康检查访问本站，请将相关 IP 加入白名单。',
        ),
        'wutou' => array(
            'title' => '无头浏览器 / Headless 采集',
            'duanming' => '无头浏览器',
            'badge' => 'badge-dark',
            'jieshao' => '拦截 HeadlessChrome、PhantomJS、Puppeteer、Selenium、Playwright，以及 UA 里伪造品牌列表（如 Not_A Brand;v=24、Chromium;v=131）的伪装流量。',
        ),
        'shenming' => array(
            'title' => '未登记爬虫自述声明',
            'duanming' => '未登记爬虫',
            'badge' => 'badge-primary',
            'jieshao' => '兜底规则：拦截形如 Mozilla/5.0 (compatible; XXXBot/1.0; +https://...) 的「自报家门」爬虫。注意：开启后也会拦掉不认识的 RSS 阅读器（Feedly 等已加入白名单，不受影响），拿不准先关着。',
        ),
    );

    ?>
    <style>
        .zz-kapian { border-radius: 10px; transition: all .15s ease; }
        .zz-kapian:hover { box-shadow: 0 .35rem 1rem rgba(0,0,0,.1); transform: translateY(-1px); }
        .zz-gz-kapian { min-height: auto; }
        .zz-ts { cursor: help; color: #858796; display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; border: 1px solid #b7b9cc; border-radius: 50%; font-size: 12px; font-weight: 700; line-height: 1; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; position: relative; }
        .zz-ts:hover { color: #4e73df; border-color: #4e73df; }
        .zz-xx { color: #858796; display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px; border: 1px solid #b7b9cc; border-radius: 50%; font-size: 11px; font-weight: 700; line-height: 1; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .zz-bm-box { min-height: 180px; font-family: Consolas, Monaco, monospace; font-size: 12px; }
        .zz-ts[data-tip]::after {
            content: attr(data-tip);
            position: absolute;
            z-index: 9999;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translateX(-50%);
            width: 280px;
            padding: 8px 10px;
            background-color: #3a3f51;
            color: #fff;
            font-size: 12px;
            font-weight: 400;
            line-height: 1.5;
            text-align: left;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,.18);
            white-space: normal;
            word-break: break-word;
            pointer-events: none;
            opacity: 0;
            visibility: hidden;
            transition: opacity .15s ease, visibility .15s ease;
        }
        .zz-ts[data-tip]::before {
            content: "";
            position: absolute;
            z-index: 9999;
            bottom: calc(100% + 3px);
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: #3a3f51;
            opacity: 0;
            visibility: hidden;
            transition: opacity .15s ease, visibility .15s ease;
        }
        .zz-ts.zz-ts-zuo[data-tip]::after {
            left: auto;
            right: -6px;
            transform: none;
        }
        .zz-ts.zz-ts-zuo[data-tip]::before {
            left: auto;
            right: 2px;
            transform: none;
        }
        .zz-ts[data-tip]:hover::after,
        .zz-ts[data-tip]:hover::before {
            opacity: 1;
            visibility: visible;
        }
    </style>
    <form method="post" action="plugin.php?action=setting&plugin=zhizhulanjie" id="zz-form">
            <div class="card shadow mb-4 zz-kapian">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        流量识别规则
                    </h6>
                    <span class="badge badge-info">支持 UA & Referer 双重检测</span>
                </div>
                <div class="card-body">
                    <div class="form-group mb-4">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="kaiguan" name="kaiguan" value="1" <?= $kaiguan ? 'checked' : '' ?>>
                            <label class="custom-control-label font-weight-bold" for="kaiguan">启用蜘蛛拦截（总开关）</label>
                        </div>
                        <small class="form-text text-muted">关闭后所有拦截规则立即失效，搜索引擎白名单也不再生效。</small>
                    </div>

                    <div class="row">
                        <?php foreach ($gzKapi as $key => $kp): ?>
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-3">
                            <div class="card border-left-<?= str_replace('badge-', '', $kp['badge']) === 'secondary' ? 'secondary' : 'primary' ?> shadow h-100 py-2 zz-gz-kapian">
                                <div class="card-body py-2">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="gz_<?= $key ?>" name="gz_<?= $key ?>" value="1" <?= !empty($guize[$key]) ? 'checked' : '' ?>>
                                            <label class="custom-control-label font-weight-bold" for="gz_<?= $key ?>"><?= htmlspecialchars($kp['title']) ?></label>
                                        </div>
                                        <span class="zz-ts zz-ts-zuo" data-tip="<?= htmlspecialchars($kp['jieshao'], ENT_QUOTES, 'UTF-8') ?>">
                                            ?
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <div class="col-xl-4 col-lg-6 col-md-6 mb-3">
                            <div class="card border-left-success shadow h-100 py-2 zz-gz-kapian">
                                <div class="card-body py-2">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="zhiwen" name="zhiwen" value="1" <?= $zhiwen ? 'checked' : '' ?>>
                                            <label class="custom-control-label font-weight-bold" for="zhiwen">智能指纹识别</label>
                                        </div>
                                        <span class="zz-ts zz-ts-zuo" data-tip="拦截伪装成普通 Chrome 但缺失 Client Hints 头部（Sec-CH-UA）的流量（推荐开启）。">
                                            ?
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

     
            <div class="card shadow mb-4 zz-kapian">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        反制策略
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">IP 白名单（每行一个，支持 CIDR）</label>
                                <textarea class="form-control" name="ipbaiming" rows="7" placeholder="127.0.0.1&#10;1.2.3.4&#10;10.0.0.0/8"><?= htmlspecialchars($ipBaiming) ?></textarea>
                                <small class="form-text text-muted">白名单 IP 完全跳过检测。可填写服务器 IP、本地 127.0.0.1、Cloudflare 回源 IP 等。支持 <code>#</code> 注释。</small>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="font-weight-bold">拦截处置 (HTTP Code)</label>
                                <select class="form-control" name="zhuangtaima">
                                    <option value="403" <?= $zhuangtaima == 403 ? 'selected' : '' ?>>403 Forbidden</option>
                                    <option value="444" <?= $zhuangtaima == 444 ? 'selected' : '' ?>>444 直接断开连接</option>
                                    <option value="200" <?= $zhuangtaima == 200 ? 'selected' : '' ?>>200 返回空白页</option>
                                    <option value="429" <?= $zhuangtaima == 429 ? 'selected' : '' ?>>429 Too Many Requests</option>
                                    <option value="503" <?= $zhuangtaima == 503 ? 'selected' : '' ?>>503 Service Unavailable</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold">自定义提示</label>
                                <input type="text" class="form-control" name="tishi" value="<?= $tishi ?>" placeholder="你爬出什么东西了？">
                                <small class="form-text text-muted">拦截页面展示的提示文案。</small>
                            </div>
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">拦截日志</label>
                                <div class="custom-control custom-switch mb-2">
                                    <input type="checkbox" class="custom-control-input" id="rizhi" name="rizhi" value="1" <?= $rizhi ? 'checked' : '' ?>>
                                    <label class="custom-control-label" for="rizhi">记录拦截日志</label>
                                </div>
                                <div class="form-inline mb-2">
                                    <label class="mr-2 small">保留天数：</label>
                                    <input type="number" class="form-control form-control-sm" name="tianshu" value="<?= $tianshu ?>" min="1" max="3650" style="width:90px;">
                                </div>
                                <small class="form-text text-muted">默认仅保存最近30天。当前共拦截 <?= (int)$tongji['total'] ?> 次。</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <div class="card shadow mb-4 zz-kapian">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        异常特征标记
                    </h6>
                    <span class="badge badge-secondary">自定义UA关键字</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">自定义UA关键字</label>
                                <textarea class="form-control" name="zidingyi" rows="10" placeholder="HeadlessChrome&#10;ElevenlabsCrawler&#10;Not_A Brand"><?= $ziding ?></textarea>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="alert alert-light border mb-0 small">
                                <div class="font-weight-bold mb-1">这里填 特征片段 就行，不要整段复制UA</div>
                                <ul class="mb-2 pl-3">
                                    <li>每行一个，不区分大小写，UA里只要出现这段字符就拦。</li>
                                    <li>判定标准是这段字符只出现在它身上，正常浏览器不会有。</li>
                                    <li>带空格可以，但别加引号；别填 <code>Mozilla</code>、<code>Chrome</code>、<code>Windows</code> 这类大众词，会把全部访客拦掉。</li>
                                    <li>搜索引擎白名单优先级更高，填 <code>Google</code> 也拦不到 Googlebot。</li>
                                </ul>
                                <div class="mb-1">对照示例：</div>
                                <table class="table table-sm table-borderless mb-0" style="font-size:12px">
                                    <tr>
                                        <td class="pl-0 text-nowrap text-muted">无头浏览器 UA</td>
                                        <td><code>HeadlessChrome</code>　或更精确的 <code>HeadlessChrome;v=</code>、<code>Not_A Brand</code></td>
                                    </tr>
                                    <tr>
                                        <td class="pl-0 text-nowrap text-muted">AI 抓取器</td>
                                        <td><code>ElevenlabsCrawler</code>　（想连同一家都拦就填 <code>ElevenLabs</code>）</td>
                                    </tr>
                                    <tr>
                                        <td class="pl-0 text-nowrap text-muted">自家压测脚本</td>
                                        <td><code>MyCompany-Bench</code>　（自造标识，只拦自己的测试流量）</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

      
            <div class="card shadow mb-4 zz-kapian">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        白名单管理
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="font-weight-bold text-success">
                                    搜索引擎 SEO 白名单
                                    <span class="zz-ts" data-tip="以下搜索引擎爬虫将被放行，即使命中其他规则也不会被拦截。每行一个，可自由增删。">
                                        ?
                                    </span>
                                </label>
                                <div class="text-muted small mb-2">永久放行，不影响收录。每行一个UA关键字，可自行编辑、删除、新增。</div>
                                <textarea class="form-control zz-bm-box" name="seobaiming" rows="12" placeholder="Googlebot&#10;Baiduspider&#10;bingbot"><?= htmlspecialchars($seoBaiming) ?></textarea>
                                <div class="text-muted small mt-2">
                                    <span class="zz-xx" style="vertical-align:-2px;">i</span> 精确区分：<code>Googlebot</code> 放行，但 <code>Google-Extended</code>/<code>GoogleOther</code>（AI 训练）仍拦截；<code>Applebot</code> 放行，<code>Applebot-Extended</code> 拦截。
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="font-weight-bold text-primary">
                                    UA 白名单
                                    <span class="zz-ts" data-tip="在此填写的 UA 关键字，只要出现在 User-Agent 中即放行，不会被拦截。适合放行你自己的监控脚本、健康检查、特定工具等。每行一个。">
                                        ?
                                    </span>
                                </label>
                                <div class="text-muted small mb-2">填写的 UA 不会被拦截。每行一个关键字，UA 中包含即放行。</div>
                                <textarea class="form-control zz-bm-box" name="uabaiming" rows="12" placeholder="MyMonitorBot&#10;HealthCheck&#10;MyCompany-Crawler"><?= htmlspecialchars($uaBaiming) ?></textarea>
                                <div class="text-muted small mt-2">
                                    <span class="zz-xx" style="vertical-align:-2px;">i</span> 适合放行你自己的监控脚本、健康检查、RSS 抓取器等特定 UA。命中后跳过所有拦截规则。
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <button type="submit" class="btn btn-primary">
                    保存全局配置
                </button>
            </div>
        </form>

       
        <div class="row">
            <div class="col-12">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                        <h6 class="m-0 font-weight-bold text-primary">
                            拦截日志
                            <span class="badge badge-danger ml-2">共 <?= (int)$tongji['total'] ?> 条</span>
                        </h6>
                        <form method="post" action="plugin.php?action=setting&plugin=zhizhulanjie" onsubmit="return confirm('确定要清空所有拦截日志吗？此操作不可恢复。');">
                            <input type="hidden" name="dongzuo" value="qingkong">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="icofont-trash"></i> 清空日志
                            </button>
                        </form>
                    </div>
                    <div class="card-body p-0">
                        <?php
                        $dangqianYe = max(1, (int)Input::getIntVar('page', 1, 1, 1000000));
                        $meiYe = 20;
                        $rizhiData = zhizhu_rizhi($dangqianYe, $meiYe);
                        $rizhiList = $rizhiData['list'];
                        $zongye = $rizhiData['totalPages'];
                        ?>
                        <?php if (empty($rizhiList)): ?>
                            <div class="p-4 text-center text-muted">暂无拦截记录。</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width:70px;">ID</th>
                                            <th style="width:120px;">类别</th>
                                            <th>命中规则</th>
                                            <th style="width:130px;">IP</th>
                                            <th>User-Agent</th>
                                            <th style="width:170px;">URL</th>
                                            <th style="width:150px;">时间</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rizhiList as $log): ?>
                                            <tr>
                                                <td><?= (int)$log['id'] ?></td>
                                                <td><span class="badge badge-warning"><?= htmlspecialchars(zhizhu_leibie($log['category'])) ?></span></td>
                                                <td><code><?= htmlspecialchars($log['rule']) ?></code></td>
                                                <td><code><?= htmlspecialchars($log['ip']) ?></code></td>
                                                <td class="small text-muted" style="max-width:260px;word-break:break-all;"><?= htmlspecialchars($log['ua']) ?></td>
                                                <td class="small" style="max-width:170px;word-break:break-all;"><?= htmlspecialchars($log['url']) ?></td>
                                                <td class="small text-muted"><?= date('Y-m-d H:i:s', (int)$log['date']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                         
                            <?php if ($zongye > 1): ?>
                            <nav class="p-3">
                                <ul class="pagination pagination-sm justify-content-center mb-0">
                                    <?php if ($dangqianYe > 1): ?>
                                        <li class="page-item"><a class="page-link" href="plugin.php?plugin=zhizhulanjie&page=<?= $dangqianYe - 1 ?>">上一页</a></li>
                                    <?php else: ?>
                                        <li class="page-item disabled"><span class="page-link">上一页</span></li>
                                    <?php endif; ?>
                                    <li class="page-item disabled"><span class="page-link">第 <?= $dangqianYe ?> / <?= $zongye ?> 页</span></li>
                                    <?php if ($dangqianYe < $zongye): ?>
                                        <li class="page-item"><a class="page-link" href="plugin.php?plugin=zhizhulanjie&page=<?= $dangqianYe + 1 ?>">下一页</a></li>
                                    <?php else: ?>
                                        <li class="page-item disabled"><span class="page-link">下一页</span></li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php
}

/**
 * 拦截统计
 * @return array
 */
function zhizhu_tongji()
{
    $zz = ZhizhuFangyu::getShili();
    $cfg = $zz->getPeizhi();
    if (!$cfg['rizhi']) {
        return array('total' => 0, 'today' => 0);
    }
    $zz->jianBiao();
    $biao = $zz->getBiao();
    $db = Database::getInstance();

    $jieguo = $db->once_fetch_array("SELECT COUNT(*) AS c FROM `$biao`");
    $total = isset($jieguo['c']) ? (int)$jieguo['c'] : 0;

    $jieguoJintian = $db->once_fetch_array("SELECT COUNT(*) AS c FROM `$biao` WHERE `date` >= " . strtotime('today'));
    $today = isset($jieguoJintian['c']) ? (int)$jieguoJintian['c'] : 0;

    return array('total' => $total, 'today' => $today);
}


function zhizhu_rizhi($page = 1, $pageSize = 20)
{
    $zz = ZhizhuFangyu::getShili();
    $zz->jianBiao();
    $biao = $zz->getBiao();
    $db = Database::getInstance();

    $page = max(1, (int)$page);
    $pageSize = max(1, (int)$pageSize);

    // 总数
    $countJieguo = $db->once_fetch_array("SELECT COUNT(*) AS c FROM `$biao`");
    $total = isset($countJieguo['c']) ? (int)$countJieguo['c'] : 0;
    $totalPages = (int)ceil($total / $pageSize);
    if ($page > $totalPages && $totalPages > 0) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $pageSize;
    $result = $db->query("SELECT * FROM `$biao` ORDER BY `id` DESC LIMIT $offset, $pageSize");
    $list = array();
    while ($hang = $db->fetch_array($result)) {
        $list[] = $hang;
    }

    return array(
        'list'       => $list,
        'total'      => $total,
        'page'       => $page,
        'pageSize'   => $pageSize,
        'totalPages' => $totalPages,
    );
}


function zhizhu_leibie($category)
{
    $duizhao = array(
        'ai'          => 'AI爬虫',
        'cesu'        => '测速工具',
        'yingxiao'    => '营销采集',
        'jiaoben'     => '脚本工具',
        'wutou'       => '无头浏览器',
        'ziding'      => '自定义规则',
        'zhiwen'      => '智能指纹',
        'shenming'    => '未登记爬虫',
    );
    return isset($duizhao[$category]) ? $duizhao[$category] : $category;
}
