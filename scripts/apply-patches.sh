#!/usr/bin/env bash
# 把 patches/ 下的补丁应用到对应的子仓库。
#
# 目录约定：patches/<子仓库相对路径>/<编号>-<名称>.patch
#   例：patches/VisualEditor/lib/ve/0001-table-touch-edit.patch
#       → 目标为 VisualEditor/lib/ve
#
# 用法：
#   bash scripts/apply-patches.sh          应用所有尚未应用的补丁
#   bash scripts/apply-patches.sh --check  只检查，不修改文件
#
# 退出码：0 全部已应用；1 有缺失或应用失败。
#
# 没有开 set -e：单个补丁失败要继续处理后面的，最后统一以退出码汇报，
# 否则第一个失败就会掩盖其余补丁的状态。

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CHECK=0
if [ "${1:-}" = "--check" ]; then
	CHECK=1
fi

errfile="$(mktemp)"
trap 'rm -f "$errfile"' EXIT

fail=0
found=0

while IFS= read -r patch; do
	found=1
	rel="${patch#"$ROOT"/patches/}"
	repo_rel="$(dirname "$rel")"
	label="${repo_rel}/$(basename "$patch")"

	if [ "$repo_rel" = "." ]; then
		echo "✘ 位置不对    $label（补丁必须放在子目录里）"
		fail=1
		continue
	fi

	repo="$ROOT/$repo_rel"
	if ! git -C "$repo" rev-parse --git-dir >/dev/null 2>&1; then
		echo "✘ 找不到仓库  $label"
		fail=1
		continue
	fi

	if git -C "$repo" apply --reverse --check "$patch" >/dev/null 2>&1; then
		echo "✔ 已应用      $label"
		continue
	fi

	if [ "$CHECK" = 1 ]; then
		echo "✘ 未应用      $label"
		fail=1
		continue
	fi

	# 先试普通 apply：它是原子的，失败不留痕迹，适合「补丁与工作区一致」的常规情形。
	# 失败再试 --3way：升级上游后上下文必然漂移，这时靠补丁头里的 index 行做三方
	# 合并，比直接拒绝要有用得多；代价是冲突会在文件里留下标记，需要人介入。
	if git -C "$repo" apply "$patch" 2>"$errfile"; then
		echo "✔ 新应用      $label"
	elif git -C "$repo" apply --3way "$patch" 2>"$errfile"; then
		echo "✔ 新应用(三方) $label"
	else
		echo "✘ 应用失败    $label"
		sed 's/^/    /' "$errfile"
		echo "    可能原因："
		echo "      1. 工作区残留旧版补丁（补丁已改写，文件还是上一版应用后的样子）"
		echo "         → git -C $repo checkout -- . 还原后再跑"
		echo "      2. 上游改过同一段代码，三方合并也冲突"
		echo "         → 手工改文件后重跑，或重新生成补丁"
		echo "      3. 目标文件还有其他未提交改动"
		echo "    当前工作区状态："
		git -C "$repo" status --short | sed 's/^/        /'
		fail=1
	fi
done < <(find "$ROOT/patches" -type f -name '*.patch' 2>/dev/null | sort)

if [ "$found" = 0 ]; then
	echo "patches/ 下没有补丁"
fi

exit "$fail"
