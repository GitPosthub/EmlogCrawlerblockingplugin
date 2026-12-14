<?php
/*
Plugin Name: 蜘蛛拦截
Version: 1.0.0
Plugin URL: https://30b.top/
Description: 拦截恶意爬虫、AI大模型采集、测速压测工具与脚本自动化采集，保护服务器资源与原创文章；对搜索引擎SEO爬虫（百度/Google/Bing/搜狗/360等）白名单放行，不影响收录。
Author: 三十的博客
Author URL: https://30b.top/
*/

!defined('EMLOG_ROOT') && exit('access denied!');

class ZhizhuFangyu
{
    const PLUGIN_NAME = 'zhizhulanjie';
    const KEY_KAIGUAN = 'kaiguan';              // 总开关 1/0
    const KEY_RIZHI = 'rizhi';                  // 是否记录拦截日志 1/0
    const KEY_TIANSHU = 'tianshu';              // 日志保留天数，默认 30
    const KEY_ZHUANGTAIMA = 'zhuangtaima';      // 拦截状态码 403/444/200
    const KEY_TISHI = 'tishi';                  // 自定义提示文案
    const KEY_IPBAIMING = 'ipbaiming';          // IP 白名单(数组)
    const KEY_ZIDINGYI = 'zidingyi';            // 自定义 UA 关键字(数组)
    const KEY_SEOBAIMING = 'seobaiming';        // SEO 搜索引擎白名单(数组)
    const KEY_UABAIMING = 'uabaiming';          // UA 白名单(数组)
    const KEY_GUIZE = 'guize';                  // 各类规则开关(数组)
    const KEY_ZHIWEN = 'zhiwen';                // 智能指纹识别 1/0

    private static $_shili = null;
    private $_shujuku = null;
    private $_cunchu = null;
    private $_peizhi = null;

    public static function getShili()
    {
        if (self::$_shili === null) {
            self::$_shili = new self();
        }
        return self::$_shili;
    }

    private function __construct()
    {
    }

 
    public function qidong()
    {
        // 这里是直接用emlog的菜单钩子，在后台左侧功能栏下加一个彩单
        addAction('adm_menu', array($this, 'houTaiCaidan'));
    }


    private function cunchu()
    {
        if ($this->_cunchu === null) {
            $this->_cunchu = Storage::getInstance(self::PLUGIN_NAME);
        }
        return $this->_cunchu;
    }

    /**
     * 这一段是读取插件配置
     * UA拦截的选择以及自定义的拦截
     */
    public function getPeizhi()
    {
        if ($this->_peizhi !== null) {
            return $this->_peizhi;
        }
        $s = $this->cunchu();

        $morenGuize = array(
            'ai'         => 1,   // AI大模型爬虫
            'cesu'       => 1,   // 测速/压测工具
            'yingxiao'   => 1,   // 恶意营销/采集爬虫
            'jiaoben'    => 1,   // 脚本/命令行工具
            'wutou'      => 1,   // Headless 浏览器
            'shenming'   => 0,   // 未登记爬虫自述声明（默认关闭，避免误伤 RSS 订阅器）
        );

        $cfg = array(
            self::KEY_KAIGUAN    => $this->buer($s->getValue(self::KEY_KAIGUAN), true),
            self::KEY_RIZHI      => $this->buer($s->getValue(self::KEY_RIZHI), true),
            self::KEY_TIANSHU    => (int)$s->getValue(self::KEY_TIANSHU) > 0 ? (int)$s->getValue(self::KEY_TIANSHU) : 30,
            self::KEY_ZHUANGTAIMA=> (int)$s->getValue(self::KEY_ZHUANGTAIMA) ? (int)$s->getValue(self::KEY_ZHUANGTAIMA) : 403,
            self::KEY_TISHI      => (string)$s->getValue(self::KEY_TISHI) ?: '爬出什么东西了？',
            self::KEY_IPBAIMING  => $this->zhuanShuzu($s->getValue(self::KEY_IPBAIMING)),
            self::KEY_ZIDINGYI   => $this->zhuanShuzu($s->getValue(self::KEY_ZIDINGYI)),
            self::KEY_SEOBAIMING => $this->baimingHuoMoren($s->getValue(self::KEY_SEOBAIMING), $this->morenSeoBaiming()),
            self::KEY_UABAIMING  => $this->zhuanShuzu($s->getValue(self::KEY_UABAIMING)),
            self::KEY_GUIZE      => $this->hebingGuize($s->getValue(self::KEY_GUIZE), $morenGuize),
            self::KEY_ZHIWEN     => $this->buer($s->getValue(self::KEY_ZHIWEN), false),
        );

        $this->_peizhi = $cfg;
        return $cfg;
    }

    private function buer($v, $moren = false)
    {
        if ($v === false) {
            return $moren;
        }
        return (bool)$v;
    }

    private function zhuanShuzu($v)
    {
        if (is_array($v)) {
            return $v;
        }
        if (is_string($v) && $v !== '') {
            return array_map('trim', explode("\n", $v));
        }
        return array();
    }

    
     //白名单：已保存过则用保存值
    private function baimingHuoMoren($yicun, $moren)
    {
        if ($yicun === false || $yicun === null) {
            return $moren;
        }
        $arr = $this->zhuanShuzu($yicun);
        return $arr;
    }

    private function hebingGuize($yicun, $moren)
    {
        if (is_array($yicun)) {
            return array_merge($moren, $yicun);
        }
        return $moren;
    }

    private function guizeKai($cfg, $key)
    {
        $guize = $cfg[self::KEY_GUIZE];
        return isset($guize[$key]) && (int)$guize[$key] === 1;
    }

  //链接数据库然后操作写库
    private function shujuku()
    {
        if ($this->_shujuku !== null) {
            return $this->_shujuku;
        }
        $this->_shujuku = Database::getInstance();
        return $this->_shujuku;
    }

    public function getBiao()
    {
        return DB_PREFIX . 'zhizhulanjie_log';
    }

    //写入日志，这里各位博友要注意这里需要在数据库建表，如果你服务器有mysql防护，可能被安全问题拦截。
    public function jianBiao()
    {
        $biao = $this->getBiao();
        $sql = "CREATE TABLE IF NOT EXISTS `$biao` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `category` VARCHAR(64) NOT NULL DEFAULT '',
            `rule` VARCHAR(128) NOT NULL DEFAULT '',
            `ip` VARCHAR(64) NOT NULL DEFAULT '',
            `ua` VARCHAR(512) NOT NULL DEFAULT '',
            `url` VARCHAR(512) NOT NULL DEFAULT '',
            `referer` VARCHAR(512) NOT NULL DEFAULT '',
            `date` INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            KEY `idx_date` (`date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $this->shujuku()->query($sql);
    }

  //这一段就是针对各大UA的词库，在这里也可改，插件设置里也可以更改的
    public function getGuizeCi()
    {
        return array(
            'ai' => array(
                'GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'OpenAI', 'ClaudeBot', 'Claude-Web',
                'anthropic-ai', 'Google-Extended', 'GoogleOther', 'Applebot-Extended', 'CCBot',
                'PerplexityBot', 'meta-externalagent', 'meta-externalfetcher', 'Amazonbot',
                'cohere-ai', 'YouBot', 'AndiBot', 'Exabot', 'ImagesiftBot', 'DataForSeoBot',
                'Meltwater', 'Brandwatch', 'ia_archiver', 'TurnitinBot', 'ScooperBot',
                'ElevenlabsCrawler', 'ElevenLabs',
                'Google-CloudVertexBot', 'MistralAI', 'PanguBot', 'Timpibot', 'Webzio-Extended',
                'Diffbot', 'Omgili', 'Omgilibot',
            ),
            'cesu' => array(
                'ITDOG', 'itdog', 'Chinaz', 'chinaz', '17ce', 'boce', 'Boce', 'BOce',
                'tianyan', 'TianYan', 'sucuri', 'Updown', 'CheckHost', 'UptimeRobot',
                'Pingdom', 'Hyperspin', 'Site24x7', 'Monitor', 'BlackSwan',
            ),
            'yingxiao' => array(
                'Bytespider', 'PetalBot', 'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot',
                'GrapeshotCrawler', 'YandexBot', 'Barkrowler', 'BLEXBot', 'Uptimebot',
                'Dataprovider', 'CMS-Checker', 'BigCrawl', 'dulenobot', 'FemtosearchBot',
                'ZoominfoBot', 'SerpstatBot', 'Petalbot', 'Sogou web spider', 'YetiBot',
                'LinkpadBot', 'Nimbostratus-Bot', 'panscient', 'serpstat', 'seoscanners',
                'TheNetworkBot', 'NetAPI',
            ),
            'jiaoben' => array(
                'curl/', 'wget/', 'libwww-perl', 'Python-urllib', 'python-requests',
                'Python/', 'aiohttp', 'urllib3', 'Go-http-client', 'okhttp', 'Java/',
                'node-fetch', 'axios/', 'HttpClient', 'HTTPie', 'PycURL', 'Java 1.',
                'Ruby', 'scrapy', 'Scrapy', 'Jakarta Commons-HttpClient', 'WinHttp',
                'PHP/', 'aria2', 'Lynx/', 'Mozilla/5.0 (X11; Linux x86_64; rv:', 'Puppeteer',
            ),
            'wutou' => array(
                'HeadlessChrome', 'Headless', 'PhantomJS', 'SlimerJS', 'CasperJS',
                'Selenium', 'WebDriver', 'Playwright', 'Nightmare',
               //这里是检测UA是不是伪造的，因为正常的不会是这样写的
                'Not_A Brand', 'Not A Brand',
            ),
        );
    }


    /**
     * 这一段是SEO白马单
     * 白名单设置里耶讷改，这里是默认的配置
     */
    private function morenSeoBaiming()
    {
        return array(
            // 谷歌
            'Googlebot', 'Google-InspectionTool', 'GoogleRead-Aloud', 'Google Favicon', 'AdsBot-Google',
            // 必应
            'bingbot', 'Bingbot', 'msnbot', 'MSNBot', 'bingpreview',
            // 百度
            'Baiduspider',
            // 搜狗 360 神马 宜搜
            'Sogou', '360Spider', 'HaosouSpider', 'Shenma', 'YisouSpider',
            // 苹果的搜索
            'Applebot',
            // 其他引擎
            'DuckDuckBot', 'Slurp', 'YandexBot/3.0', 'SogouPicBot', 'Baiduspider-render',
            // 这里是脸书这些自媒体的，如果禁止后分享链接时没有文章的摘要出现
            'facebookexternalhit', 'Twitterbot', 'LinkedInBot', 'Pinterestbot',
            'TelegramBot', 'Slackbot', 'Discordbot', 'WhatsApp', 'Viber',
            'SkypeUriPreview', 'Iframely', 'Embedly', 'Quora Link Preview',
            // RSS
            'Feedly', 'Inoreader', 'NewsBlur', 'Feedspot', 'Feedbin', 'Miniflux',
            'Tiny Tiny RSS', 'FreshRSS', 'The Old Reader',
        );
    }

    /**
     * 搜索引擎SEO爬虫白名单
     * 这里博友们要注意顺序，白名单判断优先于拦截规则
     */
    public function getSeoBaiming()
    {
        return $this->getPeizhi()[self::KEY_SEOBAIMING];
    }

 
    /**
     * 前台请求拦截入口
     * 在插件被include时文件末尾顶层代码直接调用。
     */
    public function lanjie()
    {
        if ($this->shiHoutai()) {
            return;
        }
        $cfg = $this->getPeizhi();
        if (!$cfg[self::KEY_KAIGUAN]) {
            return;
        }
        $ip = getIp();
        $ua = getUA();
        if ($this->ipZaiBaiming($ip, $cfg[self::KEY_IPBAIMING])) {
            return;
        }

        if ($this->pipeiUaBaiming($ua, $cfg[self::KEY_UABAIMING])) {
            return;
        }

        if ($this->pipeiSeoBaiming($ua)) {
            return;
        }

        $mingzhong = $this->pipeiGuize($ua, $cfg);
        if ($mingzhong === false) {
            $mingzhong = $this->pipeiToubu($cfg);
        }
        if ($mingzhong === false) {
            return;
        }
        $leibie = $mingzhong['category'];
        $guize = $mingzhong['rule'];

        if ($cfg[self::KEY_RIZHI]) {
            $this->xieRizhi($leibie, $guize, $ip, $ua);
        }

        $this->zhixingLanJie($cfg, $leibie);
        exit;
    }

    /**
     * 判断是不是后台入口，后台请求一律放行
     * 用emlog登录态，未登录时通过后台目录名判断，目录名
     */
    private function shiHoutai()
    {
        if (defined('ISLOGIN') && ISLOGIN === true) {
            return true;
        }

        $adminDir = $this->houTaiMuLu();
        if ($adminDir === '') {
            return false;
        }

        $filenames = [
            isset($_SERVER['SCRIPT_FILENAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']) : '',
            isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '',
            isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '',
        ];
        foreach ($filenames as $path) {
            if ($path !== '' && preg_match('#/' . preg_quote($adminDir, '#') . '/#i', $path)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 这里我需要解释下，各位博友要注意，如果你的后台目录更改过，在这里就要注意插件是否起作用
     * 默认是admin目录为后台，优先判断admin目录，如果不是admin目录就用emlog的地址判断
     * ADMIN_TEMPLATE_PATH常量和EMLOG_ROOT下第一段目录
     */
    private function houTaiMuLu()
    {
        // 这里是判断方式一，用emlog官方常量ADMIN_TEMPLATE_PATH = EMLOG_ROOT
        if (defined('ADMIN_TEMPLATE_PATH')) {
            $root = str_replace('\\', '/', EMLOG_ROOT);
            $tmpl = str_replace('\\', '/', ADMIN_TEMPLATE_PATH);
            // 去掉 EMLOG_ROOT 前缀，得到自定义的真实目录
            if (strpos($tmpl, $root) === 0) {
                $rel = ltrim(substr($tmpl, strlen($root)), '/');
                $seg = explode('/', $rel);
                if (!empty($seg[0]) && $seg[0] !== 'views') {
                    return $seg[0];
                }
            }
        }
        // 方式二是扫描EMLOG_ROOT下真实存在的后台目录
        // 后台目录特征是包含globals.php且含account.php
        if (defined('EMLOG_ROOT') && is_dir(EMLOG_ROOT)) {
            foreach (glob(EMLOG_ROOT . '/*', GLOB_ONLYDIR) as $dir) {
                $name = basename($dir);
                if (is_file($dir . '/globals.php') && is_file($dir . '/account.php')) {
                    return $name;
                }
            }
        }
        // 方式三识别不到就返回空，按前台处理
        return '';
    }

    //判断IP是否在白名单
    private function ipZaiBaiming($ip, $baiming)
    {
        if (empty($ip) || empty($baiming)) {
            return false;
        }
        foreach ($baiming as $hang) {
            $hang = trim($hang);
            if ($hang === '' || $hang[0] === '#') {
                continue;
            }
            if (strpos($hang, '/') !== false) {
                // CIDR
                if ($this->ipZaiCidr($ip, $hang)) {
                    return true;
                }
            } else {
                if ($ip === $hang) {
                    return true;
                }
            }
        }
        return false;
    }

    private function ipZaiCidr($ip, $cidr)
    {
        list($ziwang, $wei) = explode('/', $cidr);
        if (!filter_var($ziwang, FILTER_VALIDATE_IP) || !is_numeric($wei)) {
            return false;
        }
        $wei = (int)$wei;

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && filter_var($ziwang, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            if ($wei < 0 || $wei > 32) {
                return false;
            }
            if ($wei === 0) {
                return true; // 0.0.0.0/0 匹配所有 IPv4
            }
            $yanma = -1 << (32 - $wei);
            $ipLong = ip2long($ip);
            $ziwangLong = ip2long($ziwang);
            if ($ipLong === false || $ziwangLong === false) {
                return false;
            }
            return ($ipLong & $yanma) === ($ziwangLong & $yanma);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) && filter_var($ziwang, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $ipBin = inet_pton($ip);
            $ziwangBin = inet_pton($ziwang);
            if ($ipBin === false || $ziwangBin === false) {
                return false;
            }
            $zijie = intdiv($wei, 8);
            $yushu = $wei % 8;
            if ($zijie > 0) {
                if (substr($ipBin, 0, $zijie) !== substr($ziwangBin, 0, $zijie)) {
                    return false;
                }
            }
            if ($yushu > 0) {
                $yanma = (0xFF << (8 - $yushu)) & 0xFF;
                if ((ord($ipBin[$zijie]) & $yanma) !== (ord($ziwangBin[$zijie]) & $yanma)) {
                    return false;
                }
            }
            return true;
        }

        return false;
    }

    //匹配UA白名单
    private function pipeiUaBaiming($ua, $baiming)
    {
        if ($ua === '' || empty($baiming)) {
            return false;
        }
        foreach ($baiming as $w) {
            $w = trim($w);
            if ($w !== '' && stripos($ua, $w) !== false) {
                return true;
            }
        }
        return false;
    }

    //匹配SEO白名单
    private function pipeiSeoBaiming($ua)
    {
        if ($ua === '') {
            return false;
        }
        $baiming = $this->getSeoBaiming();
        foreach ($baiming as $w) {
            if (stripos($ua, $w) !== false) {
                if ($w === 'Googlebot' && (stripos($ua, 'Google-Extended') !== false || stripos($ua, 'GoogleOther') !== false)) {
                    continue;
                }
                if ($w === 'Applebot' && stripos($ua, 'Applebot-Extended') !== false) {
                    continue;
                }
                return true;
            }
        }
        return false;
    }

    /**
     * 匹配拦截规则
     * 返回 ['category'=>..., 'rule'=>...] 或 false
     */
    private function pipeiGuize($ua, $cfg)
    {
        $guanjianci = $this->getGuizeCi();

        // 追加自定义UA关键字，单独作为custom类处理
        $zidingUa = $cfg[self::KEY_ZIDINGYI];
        if (!empty($zidingUa)) {
            foreach ($zidingUa as $kw) {
                $kw = trim($kw);
                if ($kw !== '' && stripos($ua, $kw) !== false) {
                    return array('category' => 'ziding', 'rule' => $kw);
                }
            }
        }

        foreach ($guanjianci as $leibie => $kws) {
            // 该类规则未启用则跳过
            if (!$this->guizeKai($cfg, $leibie)) {
                continue;
            }
            foreach ($kws as $kw) {
                if ($kw === '') {
                    continue;
                }
                if (stripos($ua, $kw) !== false) {
                    return array('category' => $leibie, 'rule' => $kw);
                }
            }
        }

        // 智能指纹识别,伪装成普通Chrome但缺失Client Hints头
        if ($cfg[self::KEY_ZHIWEN]) {
            if ($this->shiChromeQueHint($ua)) {
                return array('category' => 'zhiwen', 'rule' => 'Chrome-like-missing-client-hints');
            }
        }

        // 伪造品牌列表,UA中出现 "Chromium;v=131" / "Not_A Brand;v=24" 这类 Sec-CH-UA 片段
        // 原理是真实浏览器只会把这些放进请求头，写进UA的一定是脚本伪造
        if ($this->guizeKai($cfg, 'wutou') && preg_match('/(Not[_: ]?A?[-_ ]?Brand|Chromium|Google Chrome|Microsoft Edge)["]?\s*;\s*v=\d+/i', $ua)) {
            return array('category' => 'wutou', 'rule' => 'forged-brand-list');
        }

        // 未登记爬虫自述声明，比如 "Mozilla/5.0 (compatible; XXXBot/1.0; +https://...)"
        // 用于兜住规则库还没收录的新爬虫
        if ($this->guizeKai($cfg, 'shenming') && stripos($ua, '+http') !== false && stripos($ua, 'compatible;') !== false) {
            $mingzi = 'bot-self-declaration';
            if (preg_match('/compatible;\s*([^;)]+)/i', $ua, $m)) {
                $mingzi = trim($m[1]);
            }
            return array('category' => 'shenming', 'rule' => $mingzi);
        }

        return false;
    }

    /**
     * 检测测速工具的特征请求头
     * 针对IT狗这种测试平台，但是不能拦截ping模式
     */
    private function pipeiToubu($cfg)
    {
        if (!$this->guizeKai($cfg, 'cesu')) {
            return false;
        }

        //ITDOG
        if (isset($_SERVER['HTTP_CHECKMODE']) && $_SERVER['HTTP_CHECKMODE'] !== '') {
            $moshi = strtolower(trim($_SERVER['HTTP_CHECKMODE']));
            if ($moshi === 'fast' || $moshi === 'slow') {
                return array('category' => 'cesu', 'rule' => 'ITDOG-checkmode:' . $moshi);
            }
        }

        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
        if ($referer !== '') {
            $cesuYuming = array('itdog.cn', '17ce.com', 'boce.com', 'chinaz.com', 'webkaka.com', 'ce8.com');
            $refererXiao = strtolower($referer);
            foreach ($cesuYuming as $yuming) {
                if (strpos($refererXiao, $yuming) !== false) {
                    return array('category' => 'cesu', 'rule' => 'referer:' . $yuming);
                }
            }
        }

        return false;
    }

    /**
     * 判断是否伪装成Chrome但缺Client头
     * 仅对带Headless自动化标记的Chrome的UA做ClientHints校验，
     * 避免误伤正常浏览器真实浏览器都会发送Sec-CH-UA
     */
    private function shiChromeQueHint($ua)
    {
        // 必须是Chrome类UA
        if (stripos($ua, 'Chrome/') === false) {
            return false;
        }

        // 仅对可疑的Headless自动化UA做指纹校验，不误伤正常Chrome
        $keyiBiaoji = array('Headless', 'headless', 'Puppeteer', 'Selenium', 'PhantomJS', 'Chrome/10', 'Chrome/9', 'Chrome/8', 'Chrome/7');
        $shiKeyi = false;
        foreach ($keyiBiaoji as $biaoji) {
            if (stripos($ua, $biaoji) !== false) {
                $shiKeyi = true;
                break;
            }
        }
        if (!$shiKeyi) {
            return false;
        }

        // 检查是否缺失Sec-CH-UA
        $youChUa = isset($_SERVER['HTTP_SEC_CH_UA']) && $_SERVER['HTTP_SEC_CH_UA'] !== '';
        $youChPingTai = isset($_SERVER['HTTP_SEC_CH_UA_PLATFORM']) && $_SERVER['HTTP_SEC_CH_UA_PLATFORM'] !== '';
        $youChShouJi = isset($_SERVER['HTTP_SEC_CH_UA_MOBILE']) && $_SERVER['HTTP_SEC_CH_UA_MOBILE'] !== '';

        // 若完全缺失ClientHints判定为可疑
        return !($youChUa || $youChPingTai || $youChShouJi);
    }

   //日志
    private function xieRizhi($leibie, $guize, $ip, $ua)
    {
        $this->jianBiao();
        $biao = $this->getBiao();
        $url = $this->dangqianUrl();
        $referer = isset($_SERVER['HTTP_REFERER']) ? substr($_SERVER['HTTP_REFERER'], 0, 500) : '';

        $db = $this->shujuku();
        $leibie = $db->escape_string(substr($leibie, 0, 64));
        $guize = $db->escape_string(substr($guize, 0, 128));
        $ip = $db->escape_string(substr($ip, 0, 64));
        $ua = $db->escape_string(substr($ua, 0, 500));
        $url = $db->escape_string(substr($url, 0, 500));
        $referer = $db->escape_string($referer);
        $date = time();

        $sql = "INSERT INTO `$biao` (`category`, `rule`, `ip`, `ua`, `url`, `referer`, `date`)
                VALUES ('$leibie', '$guize', '$ip', '$ua', '$url', '$referer', $date)";
        $db->query($sql);

        //清理超过保留天数的旧日志
        $this->qingliRizhi();
    }

   //清理日志 默认记住30天
    public function qingliRizhi()
    {
        $cfg = $this->getPeizhi();
        $tianshu = (int)$cfg[self::KEY_TIANSHU];
        if ($tianshu <= 0) {
            $tianshu = 30;
        }
        $biao = $this->getBiao();
        $zhiqian = time() - $tianshu * 86400;
        $this->shujuku()->query("DELETE FROM `$biao` WHERE `date` < $zhiqian");
    }

    private function dangqianUrl()
    {
        $xieyi = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            $xieyi = 'https';
        }
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
        $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
        return $xieyi . '://' . $host . $uri;
    }

    private function zhixingLanJie($cfg, $leibie)
    {
        $code = (int)$cfg[self::KEY_ZHUANGTAIMA];
        $msg = $cfg[self::KEY_TISHI];
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if ($code === 444) {
            // 444,直接断开连接
            // 注意PHP无法真正实现444
            // 若设置Connection: close会被FastCGI默认补成200，爬虫会误以为访问成功。
            // 因此这里返回明确的403空响应
            http_response_code(403);
            header('Connection: close');
            header('Content-Type: text/html; charset=UTF-8');
            header('X-Robots-Tag: noindex, nofollow');
            exit;
        }

        if ($code === 200) {
            // 返回假页面
            header('Content-Type: text/html; charset=UTF-8');
            echo '<html><head><title></title></head><body></body></html>';
            exit;
        }

        // 默认403
        if ($code < 400) {
            $code = 403;
        }
        http_response_code($code);
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Robots-Tag: noindex, nofollow');
        $anquanMsg = htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
            . '<meta name="robots" content="noindex, nofollow">'
            . '<title>' . $code . '</title></head><body style="margin:0;padding:40px;'
            . 'background:#f7f7f7;color:#666;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',sans-serif;'
            . 'text-align:center;">'
            . '<div style="font-size:48px;font-weight:700;color:#333;">' . $code . '</div>'
            . '<p style="font-size:16px;margin-top:8px;">' . $anquanMsg . '</p>'
            . '</body></html>';
        exit;
    }

    

    public function houTaiCaidan()
    {
        echo '<li class="nav-item" id="menu_plug_zhizhulanjie">'
            . '<a class="nav-link" href="plugin.php?plugin=zhizhulanjie">'
            . '<i class="icofont-shield-alt"></i><span>蜘蛛拦截</span></a></li>';
    }
}

$zhizhu = ZhizhuFangyu::getShili();
$zhizhu->qidong();

if (PHP_SAPI !== 'cli') {
    $zhizhu->lanjie();
}
