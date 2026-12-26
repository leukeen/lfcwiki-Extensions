<?php
/**
 * 晽方手册 Wiki 扩展加载清单
 *
 * 本文件由媒体维基内核的 LocalSettings.php 引入，所有扩展的启用与顺序集中在此处维护，
 * 内核仓库不再逐条书写 wfLoadExtension()。
 *
 * 部署位置：/www/wwwroot/mw-utils/lfcwiki-Extensions（站点根目录之外）
 * 说明文档：docs/部署-扩展外置.md
 *
 * 分组方式与 Special:Version（特殊:版本）的分栏同源：页面上看到的「解析器钩子 / 特殊页面 /
 * 编辑器 / 垃圾预防 / API / 媒体文件处理程序 / 其他 / wiki家族」就是各扩展 extension.json 里
 * 的 type 字段。这里按同一套语义分段，查找时两边对照得上，不必按字母满文件翻。
 * 注意：页面上的分栏最终由每个扩展自己声明，本文件的分段只影响加载顺序与可读性。
 *
 * 要新增扩展：先在仓库里 git submodule add（记录分支），再回到本文件对应分段按字母追加一行。
 * 要停用扩展：注释掉对应行，不要删除，方便回滚。
 */

// 扩展根目录（绝对路径，指向站点根目录之外的部署位置）
$lfcwikiExtensionsPath = "/www/wwwroot/mw-utils/lfcwiki-Extensions";

/* ------------------------------------------------------------------
 * 一、解析器与模板（标签、解析器函数、魔术字）
 * 搬求闻/有兽焉模板时改动最频繁的一栏。
 * ------------------------------------------------------------------ */

wfLoadExtension( 'CategoryTree', "$lfcwikiExtensionsPath/CategoryTree/extension.json" );      // <categorytree>
wfLoadExtension( 'Cite', "$lfcwikiExtensionsPath/Cite/extension.json" );                      // <ref>，模板引用体系的地基
wfLoadExtension( 'CSS', "$lfcwikiExtensionsPath/CSS/extension.json" );                        // {{#css}}，页内样式
wfLoadExtension( 'DynamicPageList4', "$lfcwikiExtensionsPath/DynamicPageList4/extension.json" ); // <dpl> 与 {{#dpl:}}，四站首页/导航硬依赖
wfLoadExtension( 'ImageMap', "$lfcwikiExtensionsPath/ImageMap/extension.json" );              // <imagemap>
wfLoadExtension( 'InputBox', "$lfcwikiExtensionsPath/InputBox/extension.json" );              // <inputbox>
wfLoadExtension( 'LabeledSectionTransclusion', "$lfcwikiExtensionsPath/LabeledSectionTransclusion/extension.json" ); // <section>、{{#lst}}
wfLoadExtension( 'Math', "$lfcwikiExtensionsPath/Math/extension.json" );                      // <math>
wfLoadExtension( 'MobileDetect', "$lfcwikiExtensionsPath/MobileDetect/extension.json" );      // <mobileonly> / <nomobile>
wfLoadExtension( 'NoTitle', "$lfcwikiExtensionsPath/NoTitle/extension.json" );                // __NOTITLE__
wfLoadExtension( 'ParserFunctions', "$lfcwikiExtensionsPath/ParserFunctions/extension.json" ); // #if / #switch / #time
wfLoadExtension( 'Poem', "$lfcwikiExtensionsPath/Poem/extension.json" );                      // <poem>
wfLoadExtension( 'Scribunto', "$lfcwikiExtensionsPath/Scribunto/extension.json" );            // Lua 模块引擎（LuaSandbox）
// ── Lua 引擎：Scribunto 走 LuaSandbox ──
// LuaSandbox 4.1.3 由 PECL 源码编译，链接系统 liblua5.1（Debian 包 lua5.1、liblua5.1-0-dev）
// 扩展本体已在 php.ini 与 php-cli.ini 注册，缺失时 Scribunto 会直接报 no engine
$wgScribuntoDefaultEngine = 'luasandbox';
$wgScribuntoEngineConf['luasandbox']['cpuLimit'] = 10;
$wgScribuntoEngineConf['luasandbox']['memoryLimit'] = 52428800;

wfLoadExtension( 'ShortDescription', "$lfcwikiExtensionsPath/ShortDescription/extension.json" ); // {{SHORTDESC}}，喂给搜索卡片与标题下 tagline
// 简短描述（ShortDescription）：标题下方显示 tagline，同时供搜索卡片使用
$wgShortDescriptionEnableTagline = true;

wfLoadExtension( 'SyntaxHighlight_GeSHi', "$lfcwikiExtensionsPath/SyntaxHighlight_GeSHi/extension.json" ); // <syntaxhighlight>，实际由 Pygments 驱动
// ── 代码高亮：SyntaxHighlight_GeSHi ──
// 在 LoadExtensions.php 的 S 段加载。自带 pygments 2.21.0，需要 python3 与 proc_open
// （proc_open 未在 disable_functions 内，ability-shell 检查通过）

wfLoadExtension( 'TabberNeue', "$lfcwikiExtensionsPath/TabberNeue/extension.json" );          // <tabber> / <notabtoc>
wfLoadExtension( 'TemplateData', "$lfcwikiExtensionsPath/TemplateData/extension.json" );      // 模板参数说明，可视化编辑器依赖
wfLoadExtension( 'TemplateStyles', "$lfcwikiExtensionsPath/TemplateStyles/extension.json" );  // <templatestyles>
wfLoadExtension( 'TemplateStylesExtender', "$lfcwikiExtensionsPath/TemplateStylesExtender/extension.json" ); // 放开 TemplateStyles 的选择器与 @media；必须排在 TemplateStyles 之后
wfLoadExtension( 'Variables', "$lfcwikiExtensionsPath/Variables/extension.json" );            // {{#var}} 系列
wfLoadExtension( 'VariablesLua', "$lfcwikiExtensionsPath/VariablesLua/extension.json" );      // Lua 读写 Variables；依赖 Variables 与 Scribunto，排在两者之后
wfLoadExtension( 'MyVariables', "$lfcwikiExtensionsPath/MyVariables/extension.json" ); // {{CURRENTUSER}}、{{PAGEIMAGE}} 等只读变量
wfLoadExtension( 'Cargo', "$lfcwikiExtensionsPath/Cargo/extension.json" ); // {{#cargo_query}} 结构化数据表；建表需 update.php

/* ------------------------------------------------------------------
 * 二、特殊页面与维护工具
 * ------------------------------------------------------------------ */

wfLoadExtension( 'CheckUser', "$lfcwikiExtensionsPath/CheckUser/extension.json" );            // Special:CheckUser，需 checkuser 权限
wfLoadExtension( 'CiteThisPage', "$lfcwikiExtensionsPath/CiteThisPage/extension.json" );      // Special:CiteThisPage
wfLoadExtension( 'ContributionScores', "$lfcwikiExtensionsPath/ContributionScores/extension.json" ); // Special:ContributionScores，按编辑量排行
// 贡献分数（ContributionScores）：Special:ContributionScores 展示 7 天 / 30 天两个榜单
$wgContribScoreReports              = [ [ 7, 10 ], [ 30, 10 ] ];
$wgContribScoreIgnoreBots           = true;
$wgContribScoreIgnoreBlockedUsers   = true;

wfLoadExtension( 'Disambiguator', "$lfcwikiExtensionsPath/Disambiguator/extension.json" );    // __DISAMBIG__ 标记，Special:DisambiguationPages
wfLoadExtension( 'Linter', "$lfcwikiExtensionsPath/Linter/extension.json" );                  // Special:Linter，标记不合规 wikitext
wfLoadExtension( 'Nuke', "$lfcwikiExtensionsPath/Nuke/extension.json" );                      // 批量删除某用户贡献
wfLoadExtension( 'OATHAuth', "$lfcwikiExtensionsPath/OATHAuth/extension.json" );              // 两步验证
wfLoadExtension( 'Purge', "$lfcwikiExtensionsPath/Purge/extension.json" );                    // 页面顶部「刷新缓存」标签
// 刷新缓存（Purge）：扩展 2.0.0 注册的是 MW 1.35 之前的老钩子名 SkinTemplateNavigation，
// 1.47 只剩 SkinTemplateNavigation::Universal，钩子不触发，所以菜单里一直没有入口。
// 这里按同一语义补链接，并挂上扩展自带的 ext.purge.js——它走 api.php POST 后 reload，
// 避免 GET action=purge 落进 OOUI 确认表单。扩展代码不动。
$wgHooks['SkinTemplateNavigation::Universal'][] = static function ( $skinTemplate, &$links ) {
	$title = $skinTemplate->getRelevantTitle();
	if ( $title->getNamespace() === NS_SPECIAL ) {
		return;
	}
	if ( !$skinTemplate->getAuthority()->isAllowed( 'purge' ) ) {
		return;
	}
	$links['actions']['purge'] = [
		'text' => wfMessage( 'purge' )->text(),
		'href' => $title->getLocalUrl( 'action=purge' ),
	];
	$skinTemplate->getOutput()->addModules( 'ext.purge' );
};

// 允许行政员编辑 Special:Interwiki 的跨 wiki 前缀表

wfLoadExtension( 'ReplaceText', "$lfcwikiExtensionsPath/ReplaceText/extension.json" );        // 正则批量替换，默认只对 sysop 开放
wfLoadExtension( 'SoftRedirector', "$lfcwikiExtensionsPath/SoftRedirector/extension.json" );  // 软重定向（{{softredirect}}），入链加标记
// 消歧义（Disambiguator）与软重定向（SoftRedirector）：入链加虚线提示，避免读者点错
$wgDisambiguatorIndicateLinks  = true;
$wgSoftRedirectorIndicateLinks = true;

wfLoadExtension( 'UrlShortener', "$lfcwikiExtensionsPath/UrlShortener/extension.json" );      // Special:UrlShortener，短码指向 /r/；需 nginx 重写 + urlshortcodes 表
// 短链接（UrlShortener）：/r/xxxx → Special:UrlRedirect/xxxx
// 短码字符集由扩展自带（UrlShortenerIdSet 去掉了 0O1lI 等易混字符），随机生成，无需配置。
// 域名白名单留 false 时自动取 $wgServer；nginx 侧需把 /r/ 重写进 index.php。
$wgUrlShortenerTemplate     = '/r/$1';
$wgUrlShortenerEnableSidebar = true;   // 侧栏「获取短链接」
$wgUrlShortenerEnableQrCode  = true;

wfLoadExtension( 'OrphanedTalkPages', "$lfcwikiExtensionsPath/OrphanedTalkPages/extension.json" ); // Special:OrphanedTalkPages，列出没有内容页的讨论页

/* ------------------------------------------------------------------
 * 三、编辑器
 * ------------------------------------------------------------------ */

wfLoadExtension( 'CodeMirror', "$lfcwikiExtensionsPath/CodeMirror/extension.json" );          // wikitext 语法高亮
wfLoadExtension( 'RevisionSlider', "$lfcwikiExtensionsPath/RevisionSlider/extension.json" );  // 版本差异页的可拖拽时间轴
wfLoadExtension( 'SandboxLink', "$lfcwikiExtensionsPath/SandboxLink/extension.json" );        // 个人工具栏「我的沙盒」入口
wfLoadExtension( 'TemplateSandbox', "$lfcwikiExtensionsPath/TemplateSandbox/extension.json" ); // Special:TemplateSandbox，模板改动的沙盒预览
wfLoadExtension( 'TwoColConflict', "$lfcwikiExtensionsPath/TwoColConflict/extension.json" );  // 双栏编辑冲突解决
// 双栏编辑冲突（TwoColConflict）：默认登记为 Beta 功能，关掉门控让所有人直接用到
$wgTwoColConflictBetaFeature = true;

wfLoadExtension( 'VisualEditor', "$lfcwikiExtensionsPath/VisualEditor/extension.json" );      // 可视化编辑
wfLoadExtension( 'WikiEditor', "$lfcwikiExtensionsPath/WikiEditor/extension.json" );          // 传统编辑工具栏
wfLoadExtension( 'TemplateWizard', "$lfcwikiExtensionsPath/TemplateWizard/extension.json" );  // 模板插入向导；requires TemplateData 与 WikiEditor，必须排在两者之后
wfLoadExtension( 'PageForms', "$lfcwikiExtensionsPath/PageForms/extension.json" ); // 用表单填模板参数建页/改页；与 Cargo 配套

/* ------------------------------------------------------------------
 * 四、反滥用与安全
 * ------------------------------------------------------------------ */

wfLoadExtension( 'AbuseFilter', "$lfcwikiExtensionsPath/AbuseFilter/extension.json" );        // 编辑行为自动判定
wfLoadExtension( 'AntiSpoof', "$lfcwikiExtensionsPath/AntiSpoof/extension.json" ); // 阻止与既有用户名形近的账号注册
wfLoadExtension( 'ConfirmEdit', "$lfcwikiExtensionsPath/ConfirmEdit/extension.json" );        // 验证码框架（模块另配）
wfLoadExtension( 'SecureLinkFixer', "$lfcwikiExtensionsPath/SecureLinkFixer/extension.json" ); // 外链 http 自动升 https
wfLoadExtension( 'SpamBlacklist', "$lfcwikiExtensionsPath/SpamBlacklist/extension.json" );    // 外链黑名单
wfLoadExtension( 'TitleBlacklist', "$lfcwikiExtensionsPath/TitleBlacklist/extension.json" );  // 标题/用户名黑名单
wfLoadExtension( 'Lockdown', "$lfcwikiExtensionsPath/Lockdown/extension.json" ); // 按命名空间/页面限制某用户组的查看与编辑

/* ------------------------------------------------------------------
 * 五、接口与数据（给 API 与摘要卡片供料）
 * ------------------------------------------------------------------ */

wfLoadExtension( 'PageImages', "$lfcwikiExtensionsPath/PageImages/extension.json" );          // 页面主图
wfLoadExtension( 'TextExtracts', "$lfcwikiExtensionsPath/TextExtracts/extension.json" );      // 纯文本摘要
wfLoadExtension( 'JsonConfig', "$lfcwikiExtensionsPath/JsonConfig/extension.json" ); // 用 wiki 页面存带 schema 校验的 JSON 配置

/* ------------------------------------------------------------------
 * 六、媒体文件处理程序
 * ------------------------------------------------------------------ */

wfLoadExtension( 'MultimediaViewer', "$lfcwikiExtensionsPath/MultimediaViewer/extension.json" ); // 点图放大
wfLoadExtension( 'PdfHandler', "$lfcwikiExtensionsPath/PdfHandler/extension.json" );          // PDF 转图，需 Ghostscript + ImageMagick
wfLoadExtension( 'CommonsMetadata', "$lfcwikiExtensionsPath/CommonsMetadata/extension.json" ); // 从文件页模板抽作者/许可/来源，供信息卡与 API

/* ------------------------------------------------------------------
 * 七、通知、社区与用户偏好
 * ------------------------------------------------------------------ */

wfLoadExtension( 'BetaFeatures', "$lfcwikiExtensionsPath/BetaFeatures/extension.json" );      // 偏好设置里的「测试功能」框架，RelatedArticles 等以它登记
wfLoadExtension( 'DiscussionTools', "$lfcwikiExtensionsPath/DiscussionTools/extension.json" ); // 讨论页回复工具
wfLoadExtension( 'Echo', "$lfcwikiExtensionsPath/Echo/extension.json" );                      // 通知中心（Citizen 铃铛）
wfLoadExtension( 'Gadgets', "$lfcwikiExtensionsPath/Gadgets/extension.json" );                // 小工具框架
wfLoadExtension( 'LoginNotify', "$lfcwikiExtensionsPath/LoginNotify/extension.json" );        // 异地登录提醒，依赖 Echo，必须排在其后
wfLoadExtension( 'MatomoAnalytics', "$lfcwikiExtensionsPath/MatomoAnalytics/extension.json" ); // Matomo 统计：埋点注入 + Special:Analytics 面板（Miraheze 版）

// MatomoAnalytics 配置（埋点由扩展在 SkinAfterBottomScripts 注入，页面里不另写 <script>）
// ⚠ ServerURL 硬编码了测试域名，上线时要改（见站点仓库 上线切换清单 主题文档）
// 令牌不在仓库里：与站点密钥同处 lfcwiki-Settings/SecretKeys.php
// viewanalytics 权限在站点仓库 LocalSettings.php 的「用户组和权限信息」区
$wgMatomoAnalyticsServerURL = 'https://test.wiki.leukeen.com/matomo/';
$wgMatomoAnalyticsSiteID    = 1;
$wgMatomoAnalyticsUseDB     = false;  // 单站部署，不用它按 wiki 分站点的表

wfLoadExtension( 'ReadingLists', "$lfcwikiExtensionsPath/ReadingLists/extension.json" );      // 跨设备阅读清单
wfLoadExtension( 'Thanks', "$lfcwikiExtensionsPath/Thanks/extension.json" );                  // 感谢按钮，依赖 Echo
wfLoadExtension( 'UserProfileV2', "$lfcwikiExtensionsPath/UserProfileV2/extension.json" ); // 用户主页（头像、简介、全局编辑数），替代 SocialProfile
// CommentStreams 依赖 mwstake 的 componentloader/events，这两个包只写在扩展自己的 vendor 里，
// MediaWiki 不会自动加载扩展的 vendor，所以先手动 require 它的 autoload（提供 mwsInitComponents()）。
require_once "$lfcwikiExtensionsPath/CommentStreams/vendor/autoload.php";
wfLoadExtension( 'CommentStreams', "$lfcwikiExtensionsPath/CommentStreams/extension.json" ); // 页面底部评论区（回复/点赞）；依赖 mwstake 组件，vendor 已随目录安装
wfLoadExtension( 'CreateUserPage', "$lfcwikiExtensionsPath/CreateUserPage/extension.json" ); // 用户首次登录自动生成用户页
$wgCreateUserPage_AutoCreateUser = 'New user page'; // 用户页编辑归因到该系统账号
$wgCreateUserPage_PageContent    = '{{用户页}}';     // 模板尚未建立，建好后自动生效
wfLoadExtension( 'NewSignupPage', "$lfcwikiExtensionsPath/NewSignupPage/extension.json" ); // 注册页插入宣传文案
wfLoadExtension( 'DarkMode', "$lfcwikiExtensionsPath/DarkMode/extension.json" ); // 独立的深浅色切换开关

/* ------------------------------------------------------------------
 * 八、界面增强与预览
 * 读页体验类：悬停预览、页脚相关条目。两者都吃第五段的 PageImages / TextExtracts，
 * 所以必须排在其后。
 * ------------------------------------------------------------------ */

wfLoadExtension( 'Popups', "$lfcwikiExtensionsPath/Popups/extension.json" );                  // 悬停预览弹窗（摘要 + 主图）

// 悬停预览（Popups）：摘要与主图分别来自 TextExtracts 与 PageImages，两者已在第五段。
// 隐藏偏好页里的开关，等于装完即对所有人生效；想关的人仍可在偏好里找到。
$wgPopupsHideOptInOnPreferencesPage = true;

wfLoadExtension( 'RelatedArticles', "$lfcwikiExtensionsPath/RelatedArticles/extension.json" ); // 页脚「相关条目」，走 CirrusSearch
// 相关条目（RelatedArticles）：卡片只在白名单皮肤里渲染，
// 默认只有 minerva / vector / timeless，本站默认皮肤是 citizen，必须显式加进来。
$wgRelatedArticlesFooterAllowedSkins = [ 'citizen', 'vector', 'vector-2022', 'minerva' ];
$wgRelatedArticlesUseCirrusSearch     = true;  // 已跑 CirrusSearch，不用 SQL 兜底
$wgRelatedArticlesOnlyUseCirrusSearch = true;
$wgRelatedArticlesCardLimit           = 3;

wfLoadExtension( 'CookieWarning', "$lfcwikiExtensionsPath/CookieWarning/extension.json" ); // 页面顶部 Cookie 使用提示，可关闭
wfLoadExtension( 'DismissableSiteNotice', "$lfcwikiExtensionsPath/DismissableSiteNotice/extension.json" ); // 可关闭的全站公告条
wfLoadExtension( 'UploadsLink', "$lfcwikiExtensionsPath/UploadsLink/extension.json" ); // 个人工具栏「我的上传」入口
wfLoadExtension( 'InterwikiDispatcher', "$lfcwikiExtensionsPath/InterwikiDispatcher/extension.json" ); // 多级 interwiki 前缀展开（$wgIWDPrefixes）
// InterwikiDispatcher：多级跨 wiki 前缀（$1 页面、$2 域名、$3 语言）。
// 前提：本站 interwiki 表里必须已有同名基础前缀（fandom、mh 已用 SQL 写入），否则规则不生效。
$wgIWDPrefixes[] = [
	'interwiki' => 'fandom',
	'url'       => 'https://$2.fandom.com/wiki/$1',
	'urlInt'    => 'https://$2.fandom.com/$3/wiki/$1',
];

$wgIWDPrefixes[] = [
	'interwiki' => 'mh',
	'url'       => 'https://$2.miraheze.org/wiki/$1',
];

// 其余三家 wiki 农场的多级前缀（与 fandom、mh 同一套机制）。
$wgIWDPrefixes[] = [
	'interwiki' => 'wt',
	'url'       => 'https://$2.wikitide.org/wiki/$1',
];

$wgIWDPrefixes[] = [
	'interwiki' => 'wgg',
	'url'       => 'https://$2.wiki.gg/wiki/$1',
	'urlInt'    => 'https://$2.wiki.gg/$3/wiki/$1',
];

$wgIWDPrefixes[] = [
	'interwiki' => 'woasis',
	'url'       => 'https://$2.wikioasis.org/wiki/$1',
];


/* ------------------------------------------------------------------
 * 九、消息文案（版权协议文本的本地覆盖）
 * 覆盖内核自带的 CC/GFDL 授权文本：站外 interwiki 前缀统一到本站已有的 qwbk / wikipedia，
 * creativecommons: 内链改为 https 外链。无依赖，不参与解析，位置不影响页面输出。
 * ------------------------------------------------------------------ */

wfLoadExtension( 'lfcwikiMessages', "$lfcwikiExtensionsPath/lfcwikiMessages/extension.json" ); // CC 与 GFDL 授权文案本地化

// 测试功能「基于段落的编辑冲突」默认开启：BetaFeatures 会把 beta 功能默认压成 false，
// 这里在其后覆写回 true；用户在偏好里显式关闭后写入数据库，优先于该默认值。
$wgHooks['UserGetDefaultOptions'][] = static function ( array &$defaultOptions ) {
	$defaultOptions['twocolconflict'] = true;
};

/* ------------------------------------------------------------------
 * 十、搜索栈（顺序敏感，放在最后）
 * 三条不能调换：AdvancedSearch 的 extension.json 声明依赖 CirrusSearch，
 * CirrusSearch 声明依赖 Elastica。按字母顺序加载必然报 “requires ...”。
 * ------------------------------------------------------------------ */

wfLoadExtension( 'Elastica', "$lfcwikiExtensionsPath/Elastica/extension.json" );
wfLoadExtension( 'CirrusSearch', "$lfcwikiExtensionsPath/CirrusSearch/extension.json" );
// ── 搜索：CirrusSearch（OpenSearch 3.x，本机 Docker） ──
// 扩展本体在 LoadExtensions.php 末尾加载，顺序 Elastica → CirrusSearch → AdvancedSearch。
// 这一行只负责把搜索请求从核心 SQL 后端切走，必须写在扩展加载之后。
// 搜索引擎只监听 127.0.0.1:9200，不对外开放。
// 必须用 $wgCirrusSearchClusters 且 host / port 分开写：
// $wgCirrusSearchServers 一旦存在就切到 easy mode，字符串条目会被当成纯 host，
// 端口再默认补 9200，于是 127.0.0.1:9200:9200 变成 Malformed URL。
$wgSearchType           = 'CirrusSearch';
$wgCirrusSearchClusters = [
	'default' => [
		[ 'host' => '127.0.0.1', 'port' => 9200 ],
	],
];

// 中文分词：CirrusSearch 的 chinese 分支要求 analysis-stconvert + analysis-smartcn
// 双插件同时在场（AnalysisConfigBuilder::searchLanguageAnalyzersFromPlugins），
// 而 OpenSearch 官方仓库没有 stconvert，中文因此退回 standard 分词器、一字一 token。
// 这里直接覆盖 text / text_search 两个 analyzer，用 smartcn_tokenizer 分词，
// 只放弃繁简转换（t2s）。
$wgHooks['CirrusSearchAnalysisConfig'][] = static function ( array &$config ) {
	$zh = [
		'type'      => 'custom',
		'tokenizer' => 'smartcn_tokenizer',
		'filter'    => [ 'lowercase' ],
	];
	$config['analyzer']['text']        = $zh;
	$config['analyzer']['text_search'] = $zh;
};

wfLoadExtension( 'AdvancedSearch', "$lfcwikiExtensionsPath/AdvancedSearch/extension.json" );
wfLoadExtension( 'MediaSearch', "$lfcwikiExtensionsPath/MediaSearch/extension.json" ); // Special:MediaSearch，按类型/尺寸/许可筛媒体；依赖 CirrusSearch
wfLoadExtension( 'SearchDigest', "$lfcwikiExtensionsPath/SearchDigest/extension.json" );      // Special:SearchDigest，统计零结果搜索词
// SearchDigest：记录零结果搜索词（Special:SearchDigest）。
// 默认要累计 10 次才入库，测试期改成 1，方便装完立刻看到数据。
$wgSearchDigestMinimumMisses = 1;


unset( $lfcwikiExtensionsPath );