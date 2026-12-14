# 蜘蛛拦截（ZhizhuLanjie）· emlog 版

一款轻量级的 emlog 插件，用于识别并拦截恶意爬虫、AI 大模型采集、测速压测工具与脚本自动化采集，保护服务器资源与原创文章。

对搜索引擎 SEO 爬虫（百度、Google、Bing、搜狗、360 等）白名单放行，不影响正常收录。

## 功能特性

### 六类流量识别规则

| 类别 | 拦截目标 |
| --- | --- |
| AI 爬虫 | GPTBot、ClaudeBot、Google-Extended、Applebot-Extended、Bytespider 等 AI 训练抓取 |
| 测速压测 | ITDog、17ce、ApacheBench、JMeter 等 |
| 营销采集 | AhrefsBot、SemrushBot、MJ12bot 等 SEO 采集工具 |
| 脚本工具 | curl、Wget、python-requests、Go-http-client 等 |
| 无头浏览器 | HeadlessChrome、PhantomJS、Puppeteer、Playwright、Selenium |
| 爬虫声明 | 在 UA 中自报 bot/spider/crawler 身份的可疑请求 |

### 配套防护能力

- **智能指纹识别**：校验 `Sec-CH-UA` 等客户端提示头，区分真实浏览器与「伪装成 Chrome 的脚本」，识破伪造 UA
- **SEO 白名单**：百度、Google、Bing、搜狗、360 等正常收录不受影响，并精确区分 `Googlebot`（放行）与 `Google-Extended`（拦截）
- **IP 白名单 / UA 白名单 / 自定义特征**：灵活放行或新增拦截规则
- **拦截日志**：记录命中时间、规则类别、IP、UA、URL，支持自定义保留天数
- **自定义状态码与提示**：可配置拦截返回码（默认 403）与提示文案
- **后台目录自适应**：自动识别后台目录名，即使后台目录已改名也能正确放行，不影响管理操作

## 技术原理

插件基于 emlog 的插件加载机制实现，在页面渲染前执行拦截，开销极低、无需额外服务。

- **挂载时机**：插件被 include 时即执行，在每个请求进入控制器前拦截
- **后台放行**：通过 `ISLOGIN` 登录态 + 后台目录动态识别，自动放行后台请求，避免误伤管理操作
- **拦截流程**：解析 `User-Agent` → IP 白名单 → UA 白名单 → SEO 白名单 → 六类规则匹配 → 命中即返回配置状态码并写入日志
- **配置存储**：通过 emlog `Storage` 组件序列化存储
- **日志存储**：独立数据表，插件启用时自动创建

## 安装

1. 下载本仓库，将 `zhizhulanjie` 目录整个上传到 emlog 的 `content/plugins/` 目录下
2. 登录后台，进入「插件」
3. 找到「蜘蛛拦截」，点击「启用」
4. 启用后进入插件设置页，按需开启规则并保存

## 环境要求

- emlog 6.x / emlog Pro 2.x
- PHP 7.0+

## 目录结构

```
zhizhulanjie/
├── zhizhulanjie.php          # 插件主文件（拦截逻辑、规则匹配、配置读写）
├── zhizhulanjie_setting.php  # 后台设置页（卡片式 UI）
└── README.md
```

## 作者

- 作者：三十的博客
- 博客：https://30b.top

## 许可证

MIT License
