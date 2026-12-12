#!/usr/bin/env bash
# 安装扩展的 Composer 依赖。
# 背景：AntiSpoof、CommentStreams 等扩展的运行依赖在 vendor/ 里，vendor/ 不进 git，
#       重建站点或换机器后必须重跑 composer install，否则会 500。
# 用法（在扩展仓库根目录执行）：
#   bash scripts/install-extension-deps.sh
# 可选环境变量：COMPOSER=/usr/local/bin/composer

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSER="${COMPOSER:-composer}"
installed=0
skipped=0
failed=0
failed_list=""

for dir in "$ROOT"/*/; do
    name="$(basename "$dir")"
    [ -f "$dir/composer.json" ] || continue
    if [ -d "$dir/vendor" ]; then
        skipped=$((skipped + 1))
        continue
    fi
    printf 'deps  %s ... ' "$name"
    if ( cd "$dir" && "$COMPOSER" install --no-dev --no-interaction --no-progress >/tmp/deps-"$name".log 2>&1 ); then
        echo ok
        installed=$((installed + 1))
    else
        echo FAIL
        failed=$((failed + 1))
        failed_list="$failed_list $name"
    fi
done

echo "----"
echo "安装 $installed 个，跳过 $skipped 个（已有 vendor），失败 $failed 个"
if [ "$failed" -gt 0 ]; then
    echo "失败清单:$failed_list"
    echo "日志在 /tmp/deps-<扩展名>.log"
    echo "注意：CommentStreams 缺 vendor 会导致全站 500，不要跳过。"
    exit 1
fi

cat <<'TIP'
提示：CommentStreams 还需要 LoadExtensions.php 中这一行（在 wfLoadExtension 之前）：
  require_once "$lfcwikiExtensionsPath/CommentStreams/vendor/autoload.php";
TIP
