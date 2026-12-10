<?php
/**
 * 晽方手册 Wiki 扩展加载清单
 *
 * 本文件由媒体维基内核的 LocalSettings.php 引入，所有扩展的启用与顺序集中在此处维护，
 * 内核仓库不再逐条书写 wfLoadExtension()。
 *
 * 部署位置：/www/wwwroot/mw-utils/Leukeen-Extensions（站点根目录之外）
 * 说明文档：docs/部署-扩展外置.md
 *
 * 要新增扩展：先在仓库里 git submodule add，再回到本文件对应字母段追加一行。
 * 要停用扩展：注释掉对应行即可，不要删除，方便回滚。
 */

// 扩展根目录（绝对路径，指向站点根目录之外的部署位置）
$leukeenExtensionsPath = "/www/wwwroot/mw-utils/Leukeen-Extensions";

// A
wfLoadExtension( 'AbuseFilter', "$leukeenExtensionsPath/AbuseFilter/extension.json" );

// C
wfLoadExtension( 'CategoryTree', "$leukeenExtensionsPath/CategoryTree/extension.json" );
wfLoadExtension( 'CheckUser', "$leukeenExtensionsPath/CheckUser/extension.json" );
wfLoadExtension( 'Cite', "$leukeenExtensionsPath/Cite/extension.json" );
wfLoadExtension( 'CiteThisPage', "$leukeenExtensionsPath/CiteThisPage/extension.json" );
wfLoadExtension( 'CodeMirror', "$leukeenExtensionsPath/CodeMirror/extension.json" );
wfLoadExtension( 'ConfirmEdit', "$leukeenExtensionsPath/ConfirmEdit/extension.json" );

// D
wfLoadExtension( 'DiscussionTools', "$leukeenExtensionsPath/DiscussionTools/extension.json" );

// E
wfLoadExtension( 'Echo', "$leukeenExtensionsPath/Echo/extension.json" );

// G
wfLoadExtension( 'Gadgets', "$leukeenExtensionsPath/Gadgets/extension.json" );

// I
wfLoadExtension( 'ImageMap', "$leukeenExtensionsPath/ImageMap/extension.json" );
wfLoadExtension( 'InputBox', "$leukeenExtensionsPath/InputBox/extension.json" );

// L
wfLoadExtension( 'Linter', "$leukeenExtensionsPath/Linter/extension.json" );
wfLoadExtension( 'LoginNotify', "$leukeenExtensionsPath/LoginNotify/extension.json" );

// M
wfLoadExtension( 'Math', "$leukeenExtensionsPath/Math/extension.json" );
wfLoadExtension( 'MultimediaViewer', "$leukeenExtensionsPath/MultimediaViewer/extension.json" );

// N
wfLoadExtension( 'Nuke', "$leukeenExtensionsPath/Nuke/extension.json" );

// O
wfLoadExtension( 'OATHAuth', "$leukeenExtensionsPath/OATHAuth/extension.json" );

// P
wfLoadExtension( 'PageImages', "$leukeenExtensionsPath/PageImages/extension.json" );
wfLoadExtension( 'ParserFunctions', "$leukeenExtensionsPath/ParserFunctions/extension.json" );
wfLoadExtension( 'PdfHandler', "$leukeenExtensionsPath/PdfHandler/extension.json" );
wfLoadExtension( 'Poem', "$leukeenExtensionsPath/Poem/extension.json" );

// R
wfLoadExtension( 'ReplaceText', "$leukeenExtensionsPath/ReplaceText/extension.json" );

// S
wfLoadExtension( 'Scribunto', "$leukeenExtensionsPath/Scribunto/extension.json" );
wfLoadExtension( 'SecureLinkFixer', "$leukeenExtensionsPath/SecureLinkFixer/extension.json" );
wfLoadExtension( 'SpamBlacklist', "$leukeenExtensionsPath/SpamBlacklist/extension.json" );

// T
wfLoadExtension( 'TemplateData', "$leukeenExtensionsPath/TemplateData/extension.json" );
wfLoadExtension( 'TemplateStyles', "$leukeenExtensionsPath/TemplateStyles/extension.json" );
wfLoadExtension( 'TextExtracts', "$leukeenExtensionsPath/TextExtracts/extension.json" );
wfLoadExtension( 'Thanks', "$leukeenExtensionsPath/Thanks/extension.json" );
wfLoadExtension( 'TitleBlacklist', "$leukeenExtensionsPath/TitleBlacklist/extension.json" );

// V
wfLoadExtension( 'VisualEditor', "$leukeenExtensionsPath/VisualEditor/extension.json" );

// W
wfLoadExtension( 'WikiEditor', "$leukeenExtensionsPath/WikiEditor/extension.json" );

unset( $leukeenExtensionsPath );