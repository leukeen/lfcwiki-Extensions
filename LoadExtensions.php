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
 * 要新增扩展：先在仓库里 git submodule add，再回到本文件对应字母段追加一行。
 * 要停用扩展：注释掉对应行即可，不要删除，方便回滚。
 */

// 扩展根目录（绝对路径，指向站点根目录之外的部署位置）
$lfcwikiExtensionsPath = "/www/wwwroot/mw-utils/lfcwiki-Extensions";

// A
wfLoadExtension( 'AbuseFilter', "$lfcwikiExtensionsPath/AbuseFilter/extension.json" );

// C
wfLoadExtension( 'CategoryTree', "$lfcwikiExtensionsPath/CategoryTree/extension.json" );
wfLoadExtension( 'CheckUser', "$lfcwikiExtensionsPath/CheckUser/extension.json" );
wfLoadExtension( 'Cite', "$lfcwikiExtensionsPath/Cite/extension.json" );
wfLoadExtension( 'CiteThisPage', "$lfcwikiExtensionsPath/CiteThisPage/extension.json" );
wfLoadExtension( 'CodeMirror', "$lfcwikiExtensionsPath/CodeMirror/extension.json" );
wfLoadExtension( 'ConfirmEdit', "$lfcwikiExtensionsPath/ConfirmEdit/extension.json" );

// D
wfLoadExtension( 'DiscussionTools', "$lfcwikiExtensionsPath/DiscussionTools/extension.json" );

// E
wfLoadExtension( 'Echo', "$lfcwikiExtensionsPath/Echo/extension.json" );

// G
wfLoadExtension( 'Gadgets', "$lfcwikiExtensionsPath/Gadgets/extension.json" );

// I
wfLoadExtension( 'ImageMap', "$lfcwikiExtensionsPath/ImageMap/extension.json" );
wfLoadExtension( 'InputBox', "$lfcwikiExtensionsPath/InputBox/extension.json" );

// L
wfLoadExtension( 'Linter', "$lfcwikiExtensionsPath/Linter/extension.json" );
wfLoadExtension( 'LoginNotify', "$lfcwikiExtensionsPath/LoginNotify/extension.json" );

// M
wfLoadExtension( 'Math', "$lfcwikiExtensionsPath/Math/extension.json" );
wfLoadExtension( 'MultimediaViewer', "$lfcwikiExtensionsPath/MultimediaViewer/extension.json" );

// N
wfLoadExtension( 'Nuke', "$lfcwikiExtensionsPath/Nuke/extension.json" );

// O
wfLoadExtension( 'OATHAuth', "$lfcwikiExtensionsPath/OATHAuth/extension.json" );

// P
wfLoadExtension( 'PageImages', "$lfcwikiExtensionsPath/PageImages/extension.json" );
wfLoadExtension( 'ParserFunctions', "$lfcwikiExtensionsPath/ParserFunctions/extension.json" );
wfLoadExtension( 'PdfHandler', "$lfcwikiExtensionsPath/PdfHandler/extension.json" );
wfLoadExtension( 'Poem', "$lfcwikiExtensionsPath/Poem/extension.json" );

// R
wfLoadExtension( 'ReadingLists', "$lfcwikiExtensionsPath/ReadingLists/extension.json" );
wfLoadExtension( 'ReplaceText', "$lfcwikiExtensionsPath/ReplaceText/extension.json" );

// S
wfLoadExtension( 'Scribunto', "$lfcwikiExtensionsPath/Scribunto/extension.json" );
wfLoadExtension( 'SecureLinkFixer', "$lfcwikiExtensionsPath/SecureLinkFixer/extension.json" );
wfLoadExtension( 'SpamBlacklist', "$lfcwikiExtensionsPath/SpamBlacklist/extension.json" );
wfLoadExtension( 'SyntaxHighlight_GeSHi', "$lfcwikiExtensionsPath/SyntaxHighlight_GeSHi/extension.json" );

// T
wfLoadExtension( 'TemplateData', "$lfcwikiExtensionsPath/TemplateData/extension.json" );
wfLoadExtension( 'TemplateStyles', "$lfcwikiExtensionsPath/TemplateStyles/extension.json" );
wfLoadExtension( 'TextExtracts', "$lfcwikiExtensionsPath/TextExtracts/extension.json" );
wfLoadExtension( 'Thanks', "$lfcwikiExtensionsPath/Thanks/extension.json" );
wfLoadExtension( 'TitleBlacklist', "$lfcwikiExtensionsPath/TitleBlacklist/extension.json" );

// V
wfLoadExtension( 'VisualEditor', "$lfcwikiExtensionsPath/VisualEditor/extension.json" );

// W
wfLoadExtension( 'WikiEditor', "$lfcwikiExtensionsPath/WikiEditor/extension.json" );

// 搜索栈：三条顺序不可调换（Elastica → CirrusSearch → AdvancedSearch）
// 放在文件末尾而不按字母顺序，是因为 AdvancedSearch 的 extension.json 声明依赖 CirrusSearch，
// CirrusSearch 声明依赖 Elastica，按字母加载必然报“requires ...”错误。
wfLoadExtension( 'Elastica', "$lfcwikiExtensionsPath/Elastica/extension.json" );
wfLoadExtension( 'CirrusSearch', "$lfcwikiExtensionsPath/CirrusSearch/extension.json" );
wfLoadExtension( 'AdvancedSearch', "$lfcwikiExtensionsPath/AdvancedSearch/extension.json" );

unset( $lfcwikiExtensionsPath );