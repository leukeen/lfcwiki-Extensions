# 晽方手册 Wiki 扩展仓库

MediaWiki 1.47 的扩展集合，独立于内核仓库、独立于站点根目录部署。

站点：https://wiki.leukeen.com （`http://wiki.s4.pw`）
内核仓库：[leukeen/mediawiki](https://github.com/leukeen/mediawiki)，分支 `1.47-leukeen`

## 为什么不放在 `w/extensions` 里

内核仓库只管 MediaWiki 本体和自己打的补丁，扩展单独一个仓库管：

- 内核与上游 diff 保持最小，升级 MediaWiki 时冲突面小
- 一套扩展集合可以复用到别的站点
- 扩展的增删、版本固定、二次开发补丁，都在这个仓库里留痕

部署位置在站点根目录之外（`/www/wwwroot/mw-utils/lfcwiki-Extensions`），浏览器访问不到源码目录。

## 结构

```
extensions/
├── .gitmodules            # 80 个扩展的上游地址与分支
├── LoadExtensions.php     # 扩展加载清单（唯一需要手改的文件）
├── README.md
├── docs/
│   └── 部署-扩展外置.md
├── patches/              # 未 fork 扩展的本站补丁清单，apply-patches.sh 幂等重放
├── scripts/
│   ├── install-extension-deps.sh  # 重建后补装 Composer 依赖
│   └── apply-patches.sh            # 重放 patches/ 下的补丁
├── AbuseFilter/           # 子模块
├── CategoryTree/          # 子模块
└── ...
```

每个扩展目录都是 `git submodule`，锁定上游 `REL1_47` 分支的具体提交。

## 日常操作

拉取全部扩展源码（首次或换机器）：

```bash
git clone --recurse-submodules -b 1.47-leukeen https://github.com/leukeen/lfcwiki-Extensions.git
```

已克隆过，补拉子模块：

```bash
git submodule update --init --recursive
```

重放本站补丁（`patches/`，幂等）：`bash scripts/apply-patches.sh`

补装扩展的 Composer 依赖（`vendor/` 不进 git，AntiSpoof、CommentStreams 缺了会 500）：

```bash
bash scripts/install-extension-deps.sh
```

新增一个扩展：

```bash
git submodule add -b REL1_47 https://github.com/wikimedia/mediawiki-extensions-新扩展名.git 新扩展名
```

然后在 `LoadExtensions.php` 对应字母段加一行
`wfLoadExtension( '新扩展名', "$lfcwikiExtensionsPath/新扩展名/extension.json" );`

把某个扩展整体升到上游最新：

```bash
git submodule update --remote 扩展名
git add 扩展名 .gitmodules
git commit -m "chore(ext): 升级 扩展名 到上游最新 REL1_47"
```

给某个扩展打自己的补丁（重要）：

1. 在 GitHub fork 一份上游仓库
2. 改 `.gitmodules` 里该扩展的 `url` 指向你的 fork
3. 进入子模块目录改造、提交、**推送到 fork**
4. 回到本仓库 `git add 扩展名` 提交指针

> 只改子模块目录而不推送到 fork，指针指向的提交在别人机器上取不到，拉取会直接失败。

暂不 fork 的小改动，补丁存 `patches/`，由 `scripts/apply-patches.sh` 幂等重放。见 [patches/VisualEditor/lib/ve/README.md](patches/VisualEditor/lib/ve/README.md)。

## 部署

见 [docs/部署-扩展外置.md](docs/部署-扩展外置.md)。核心要点：仓库克隆到 `/www/wwwroot/mw-utils/lfcwiki-Extensions`，
并由内核 `LocalSettings.php` 通过 `$wgExtensionDirectory` + `LoadExtensions.php` 接入。

## 许可

各扩展版权归各自上游作者所有，许可协议见各子模块目录内的 `COPYING` / `LICENSE`。本仓库自身只包含
`LoadExtensions.php`、`.gitmodules`、`scripts/`、`docs/`、`patches/` 与本说明文档。
