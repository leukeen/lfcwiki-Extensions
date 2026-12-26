# VisualEditor 内层 `lib/ve` 本站补丁

本站对 VisualEditor 内层内核仓 `lib/ve` 的定制，按编号存为补丁，由 `scripts/apply-patches.sh` 幂等重放：

| 补丁 | 范围 |
| --- | --- |
| `0001-table-touch-dblclick.patch` | 表格触屏：点选不弹键盘、多选点格回单选、长按拖选、双击进格、宽表格横滚浮层收敛 |
| `0002-context-narrow-card.patch` | 上下文卡片窄屏：≤639.98px 视口居中、按钮不被裁、纵滚不漂、锚点三角交回上游自动显隐 |

---

## 0001 表格触屏

### 为什么打

本站（晽方手册 Wiki / wiki.leukeen.com）**没有装 MobileFrontend**。而 `OO.ui.isMobile()` 的实现是：

```js
// W/resources/src/ooui-local.js
isMobile = !!mw.config.get( 'wgMFMode' );
```

`wgMFMode` 由 MobileFrontend 设置。没装它，`OO.ui.isMobile()` 在所有手机上都返回 `false`，VE 里 50 处移动端分支全部按桌面走。

结果是桌面 VE 的表格语义在触屏上直接坏掉：点一下就弹软键盘、双击被当成缩放、手指按在表格上拖不动。

### 触屏上的交互约定

按手机上表格类应用的通行做法（Google Sheets、Numbers 手机版都是这一套）分层：

| 手势 | 含义 |
| --- | --- |
| 单指点一下 | 选中一个单元格，**不弹键盘** |
| 单指拖动 | 滚动页面 / 横滑宽表格，**不扩展选区** |
| 长按 400ms 后拖 | 扩展选区（多格选择） |
| 双击 | 进入该单元格编辑，弹键盘 |

理由：手机上「点一下」的意图太杂，看、定位、选中都是同一下；而宽表格最常做的事是滚动。多格选择是低频操作，值得换一个更明确的手势，而不是让它霸占最自然的拖动。

### 改了什么

只动 `lib/ve` 两个文件，不碰站点 CSS、不碰皮肤。

### 1. 选中后收回键盘，但保持激活视觉 `src/ce/nodes/ve.ce.TableNode.js`

```js
this.surface.activate();
// lfcwiki: 触屏点格若不收键盘会直接拉起软键盘（真机实测）。用 showAsActivated
// 形式 deactivate：内部 removeRangesAndBlur 收掉原生选区与焦点，选框与行列按钮
// 仍按激活态上亮蓝。代价是 surface 进入失焦态，点别处不再走原生变灰（见已知限制）。
if ( ve.ce.TableNode.isCoarsePointer() ) {
	this.surface.deactivate( true );
}
```

关键在 `deactivate` 的第一个参数 `showAsActivated = true`：

- 内部照样执行 `removeRangesAndBlur()`（清原生选区 + blur，这是上游注释写明的“hide all virtual keyboards”手段）
- 但 `isShownAsDeactivated()` 返回 `false`，`ve.ce.TableNodeOverlay-deactivated` 不会被挂上

后果是选择框保持 `#6da9f7` 蓝、描边保持蓝、行列按钮保持 `#d3e5fd` 浅蓝，不会掉成 `rgba(0,0,0,.3)` / `#ddd` 的灰。

> 早先用的是裸的 `removeRangesAndBlur()`，会触发 `onDocumentBlur → deactivate( false, true )`，把表格画成“未聚焦”的灰色，所以第一下选中是灰的、第二下才变蓝。

#### 多选后点其中一格要回到单选 同文件

上游 `onTableMouseDown` 有一条保留选区分支：右键，或 surface 处于失焦态，且点中的格落在当前 `TableSelection` 内 → 保留原选区不重选（防止失焦点一下丢选区）。

触屏选中后失焦标志已置真，`isDeactivated()` 返回 `true`，会误命中这条保护，多选之后点其中一格不回落单选。桌面 surface 处于激活态，不命中，行为正常。修法：该分支条件把 `isDeactivated()` 判定对粗指针排除——

```js
} else if (
	( e.which === OO.ui.MouseButtons.RIGHT ||
		// lfcwiki: 触屏 deactivate(true) 会置失焦标志，不能套用上游「失焦点选区
		// 内部保留选区」的保护，否则多选后点其中一格不会回到单选；粗指针下排除。
		( !ve.ce.TableNode.isCoarsePointer() && this.surface.isDeactivated() ) ) &&
	selection instanceof ve.dm.TableSelection &&
	selection.containsCell( endCell )
) {
```

右键、桌面真失焦、选区外格的行为保持上游原样。

### 2. 拖选要先长按 同文件

```js
} else if ( e.type === 'touchstart' ) {
	// 触屏按下先不进入拖选——手指移动应该留给页面滚动。
	// 只有长按之后，移动才被解释成扩展选区。
	this.queueTouchSelect( e );
} else {
	// 鼠标拖选不按 coarse 分流：coarse 自页面加载起缓存、DevTools 切换模拟不刷新，
	// 若在这里按 coarse 挡绑定，模拟手机加载后切回桌面，鼠标 mousemove 不会挂上，
	// 拖选失效。触屏 touchmove 由 queueTouchSelect 的长按队列单独绑定。
	this.surface.$document.on( {
		'mouseup': this.onTableMouseUpHandler,
		'mousemove': this.onTableMouseMoveHandler
	} );
}
```

鼠标拖选绑定**不按 coarse 分流**：桌面鼠标是 PC 固有交互，而 coarse 判定在页面加载时一次性缓存，DevTools 设备模拟切换不会刷新。早期版本在这里按 coarse 挡绑定，先模拟手机加载（缓存 coarse=true）再切回桌面时，`mousemove` 没被挂上，鼠标只能单选、拖不动多选；直接打开桌面浏览器则正常。现在鼠标事件无条件绑定，触屏的 `touchmove` 仍由 `queueTouchSelect` 长按队列单独挂，互不干扰。

`queueTouchSelect` 起一个 400ms 定时器；期间只要手指移动超过 10px 就取消（判定为滚动）。定时器到点才把 `touchmove` 接到 `onTableMouseMoveHandler` 上，开始扩展选区。

长按生效之后，滚动必须自己拦下来。这里有两个坑，都踩过：

1. `document` 上的 `touchmove` 默认是 passive 的，jQuery 处理器里调 `preventDefault()` 会被浏览器直接忽略，必须原生 `addEventListener` 并显式 `{ passive: false }`。
2. 光这样还不够。浏览器是在 `touchstart` 那一刻，按当时祖先链上的监听器快照决定「这次触摸能不能直接交给合成器滚动」。等 400ms 定时器到点再挂监听，滚动已经在合成器上跑起来了，`preventDefault()` 拦不住。

所以监听必须是**常驻**的：节点构造时就挂到 `$element` 上，只用一个 `this.touchBlocking` 开关决定拦不拦。

```js
this.$element[ 0 ].addEventListener( 'touchmove', this.touchMoveBlocker, { passive: false } );
```

代价是表格区域的滚动要主线程参与判定，不再是合成器直通。抬手或取消时把 `touchBlocking` 复位（`cancelTouchSelect`）。

还有一个反过来把自己整死的坑：长按门槛落地时注册过一个「手指移动超过 10px 就取消」的 `touchmove.ve-ce-tableSelect`。长按生效后手指一动，位移必然超过 10px，它会立刻调 `cancelTouchSelect()` 把 `touchBlocking` 关掉——多选看着起来了，滚动拦截却当场失效。所以定时器回调的第一件事就是撤掉这个判定：

```js
this.surface.$document.off( 'touchmove.ve-ce-tableSelect' );
```

门槛判定只服务于「长按之前」，长按之后的生命周期由 `touchUpHandler`（抬手/取消）负责。

同时触屏上**不再 `preventDefault()`**：

```js
if ( e.type !== 'touchstart' ) {
	// 触屏上不能拦默认行为，否则宽表格滚不动
	e.preventDefault();
}
```

这是这次最重要的改动——`touchstart` 上拦默认行为，iOS 会连带把滚动一起掐掉，而宽表格在手机上最需要的恰恰是滑动。

### 3. 自己识别双击 同文件

```js
if ( e.type === 'touchstart' ) {
	const touch = e.originalEvent.changedTouches[ 0 ];
	const lastTouch = this.lastTouchStart;
	if ( lastTouch && lastTouch.cell === cellNode &&
		e.timeStamp - lastTouch.time < 350 &&
		Math.abs( touch.clientX - lastTouch.x ) < 30 &&
		Math.abs( touch.clientY - lastTouch.y ) < 30
	) {
		this.lastTouchStart = null;
		this.cancelTouchSelect();
		this.enterCellEditingFromTouch( cellNode, touch );
		return;
	}
	...
}
```

放行默认行为之后，浏览器是否合成 `dblclick` 不可靠（还要看 viewport 缩放），所以两次落在同一单元格、间隔 <350ms、位移 <30px 就自己认成双击。

`enterCellEditingFromTouch` 里先 `activate( true )` 恢复 surface（选择阶段被收回过），再 `setEditing( true, true )`，用 `Touch` 的 `pageX/pageY` 定位光标，最后 `cellNode.$element[0].focus()`——**这一下 focus 必须在用户手势的同步栈里**，否则 iOS 不弹键盘。

### 4. 禁掉双击缩放与长按选词 `src/ce/styles/nodes/ve.ce.TableNode.less`

```less
.ve-ce-tableNode {
	touch-action: manipulation;
}

// 只在触屏上禁选词；桌面不套，鼠标选区保持上游原样
@media ( pointer: coarse ) {
	.ve-ce-tableNode {
		-webkit-touch-callout: none;
		-webkit-user-select: none;
		user-select: none;

		&-editing,
		.ve-ce-tableCellNode-editing {
			-webkit-user-select: text;
			user-select: text;
		}
	}
}
```

`touch-action: manipulation` 去掉双击缩放，全局生效（桌面双击进编辑，不会触发缩放）。`user-select: none` 只放在 `@media (pointer: coarse)` 里：单元格里有文字时，长按会先触发浏览器原生的选词（iOS 还会弹放大镜和菜单），那个手势抢在我们的 400ms 定时器前面，长按就被打断了；桌面不套这层，鼠标选区保持上游原样。

VE 的 `.ve-ce-surface` 上本来就有 `user-select: none`，但 `contenteditable` 元素默认的 `text` 会盖过继承值，所以触屏表格要显式声明一次。进入编辑态必须还回来（`-editing`），否则单元格里选不了字。

### 5. 宽表格横滚时选框跟随 `src/ce/nodes/ve.ce.TableNode.js`

表格选框（`$overlay`）的位置全部是 `updateOverlay()` 用 `getBoundingClientRect()` 算出来再写死成 `top/left` 的，不是跟着表格 DOM 自动走的。上游只在 window 滚动时重算一次（`surface.$scrollListener`），而宽表格的横向滚动发生在内部容器上，那时 window 没滚，重算不触发，选框就停在原地、表格滚走了。

`scroll` 事件不冒泡，所以要挂 capture：

```js
this.onAnyScroll = () => {
	if ( this.active && !this.scrollFrame ) {
		this.scrollFrame = window.requestAnimationFrame( () => {
			this.scrollFrame = null;
			this.updateOverlay();
		} );
	}
};
document.addEventListener( 'scroll', this.onAnyScroll, true );
```

用 `requestAnimationFrame` 合一帧里的多次滚动事件，跟滚动同步刷新，不会滞后。`destroy()` 里连 `touchmove` 的那份监听一起清掉。

### 6. 浮层收敛到表格可见框 `src/ce/nodes/ve.ce.TableNode.js`

宽表格的选框会画到表格外面去：深蓝选区块按单元格真实宽度画（那列可能比表格宽得多），而浮层挂在 surface 的 blockers 上，**不是表格的子元素**，表格的 `overflow` 裁不到它。列选择条同理，它的右端由 `getViewportDimensions()` 限制，而那里面写的是 `$window.width()`，用的是窗口宽而不是表格宽。溢出的盒子还会撑宽文档的可滚动区域，于是整个页面多出一条横向滚动条。

不去动坐标计算——`getViewportDimensions()` 是 `ve.ui.Surface` 的全局 API，`DesktopContext`、`PositionedTargetToolbar` 都在用，改它等于动整个浮层体系。改为在 `updateOverlay()` 末尾加一次收敛：

```js
// lfcwiki: 浮层挂在 surface 的 blockers 上，不在表格的裁剪容器里，
// 所以容器的 overflow 裁不到它。坐标算完后在这里按真实几何夹取。
this.clipOverlayToContainer();
```

`clipOverlayToContainer()` 逐项处理四个盒子：

| 盒子 | 处理 | 方法 |
| --- | --- | --- |
| `$selectionBox` / `$selectionBoxAnchor` | 与表格 border box 求交，结果换算回浮层坐标 | `resizeBoxToTable()` |
| 列选择条（`colContext.icon`） | 只夹 `left` / `width`，纵向由样式表负责 | `resizeBoxHorizontallyToTable()` |
| 行手柄（`rowContext.icon`） | 基准从浮层左边界换成表格左边界，外缩原样加回 | 内联 |
| 浮层自身 | 按表格右边界收 `width` | 内联 |

行手柄那一步要注意外缩：手柄相对浮层定位，样式表已经给它「厚度 + 间距」的外缩（`ve.ui.TableLineContext.less` 的 `@contextThickness` / `@contextSpacing`）。外缩值只从样式表读一次并缓存（`rowHandleOffset`），不能读自己的内联值——否则每帧都把上一帧的结果当基准，手柄会一路漂到表格左边很远的地方。

### 为什么不用 clip-path

试过，不成立：`clip-path` 只裁绘制，盒子尺寸不变，撑宽文档的横向滚动条还在；而且它裁的是整个浮层，贴在表格外侧的行列手柄会一起消失。给浮层设 `overflow: hidden` 或 `overflow-x: clip` 同样会裁掉手柄（两版实测确认）。只有改真实几何、且只改选框这一层的几何，才能既不越界又不丢手柄。

收敛每帧执行是安全的：`updateOverlay()` 先把原始几何写回去，再与表格 border box 求交，盒子已经在里面时结果不变，天然幂等。

### 7. 首次点击为什么也要管

`touchstart.ve-ce-tableNode` 只在表格**已激活**后才绑定（上游注释：避免滚动时误聚焦表格）。所以第一次点表格时 `onTableMouseDown` 只在合成的 `mousedown` 上跑一次——这也是第 1 条把收回动作放在 `mousedown` 路径而不是 `touchstart` 路径的原因。

### 为什么不改成「单击即编辑」

这是 MobileFrontend 的做法（`OO.ui.isMobile()` 分支会 `setTimeout` 直接调 `onTableDblClick`），本站照抄会丢：多格选择、宽表格滚动、以及“点一下不等于要打字”的容错。

MF 能这么干，是因为它有表格边框那三个按钮（`ve.ui.TableLineContext` 的 table 组）当显式入口，随时切回选择模式。本站没装 MF，没有这套兜底。

### 为什么不覆盖 OO.ui.isMobile

它回答的是「这个页面是不是被 MobileFrontend 接管了」，不是「这台设备有没有触屏」。覆盖它会波及 OOUI 全部组件（`oojs-ui-core.js` 里还有模块级缓存），副作用不可控。

### 桌面为什么不受影响

| 入口 | 条件 | 桌面 |
| --- | --- | --- |
| 收回键盘 | `isCoarsePointer()`（`pointer: coarse`） | 鼠标为 `false`，不执行 |
| 触屏长按分流 | `e.type === 'touchstart'` | 走 `mousedown` 分支挂鼠标事件 |
| 双击识别 | `e.type === 'touchstart'` | 走浏览器原生 `dblclick` |
| 拦默认行为 | `e.type !== 'touchstart'` | 照旧拦，与上游一致 |
| 双击缩放（`touch-action`） | 样式全局生效 | 桌面双击进编辑，不触发缩放，无影响 |
| 长按选词（`user-select` 等） | 仅 `@media (pointer: coarse)` | 桌面不套，鼠标选区保持上游原样 |

桌面 VE 的单击选中、双击编辑、拖选全部按原路径走。鼠标拖选事件无条件绑定，不经过 coarse 判定。

## 0002 上下文卡片窄屏

### 为什么打

窄屏（≤639.98px）点选表格 / 模板 / 段落后，桌面上下文卡片（`ve.ui.DesktopContext` / OOUI `PopupWidget`）有四类问题：

1. 卡片整体偏右，右侧动作按钮（「删除」「属性」等）被视口边缘裁掉，左边反而空一块；
2. 上下滚动时卡片水平位置漂移，锚点容器被带着往左滑、逐步移出屏幕；
3. 锚点三角（朝上小箭头）显隐不正常：窄屏整个消失，或贴底浮层时该藏的还露着；
4. 卡片整卡视口居中后，锚点三角停在卡片正中，对不到偏左 / 偏右的选中节点。

宽屏（桌面 / 平板）上游行为保持原样，不允许回归。

### 根因

**偏右：** clamp 以带皮肤边距、比视口窄的 surface 内容区为边界，把视口居中的卡片误判左出界而右推。

**纵滚漂移：** 锚点容器是 0 宽定位元素，只能调它的坐标；读浮层实测位置反推会和 OOUI 滚动重算形成开环、逐次累积漂移，故不碰浮层内联 `left`。

**首次显示：** 卡片宽度刚定型，需主动 `position()` 重算一次，否则停在旧宽度的旧位置。

**三角不跟随：** 卡片被钉到视口中线后，浮层中心不再等于节点中心；OOUI 默认按浮层中心画三角，于是三角落在卡片正中。OOUI 又把锚点基准和浮层位置绑在同一个锚定容器上，且自绑了容器滚动 / 窗口缩放的重算，手写一次 `left` 会被它复位回写，所以要在定位接口上拦一道，让每次重算都按节点中心对齐。

### 改了什么

只动 `lib/ve` 三个文件，不碰站点 CSS、不碰皮肤。

**`src/ui/contexts/ve.ui.DesktopContext.js`**

- 构造 PopupWidget 时定型 `containerPadding`：窄屏给 `-10000` 禁用 clamp 推挤，记下上游默认值供宽屏恢复（须构造时定型，末尾覆盖时序太晚）。
- `updateDimensions` 窄屏段：去 `embedded` 样式、`setAlignment('center')`，`position.x` 喂视口中线。
- `setPopupSizeAndPosition` 末尾：窄屏把锚点容器钉到视口中线并主动 `position()`；宽屏恢复默认 `containerPadding`。
- 构造时包住本实例的 `computePosition`：每次 OOUI 定位结束后，窄屏由 `adjustNarrowAnchorOffset` 按节点包围框中心重算锚点水平偏移（夹到卡片两侧安全边距内）。覆写的是本实例方法，不影响其他 PopupWidget；OOUI 自绑的滚动 / 缩放重算也会经过这层校正，不会被复位到卡片正中。

**`src/ui/styles/ve.ui.DesktopContext.less`**：窄屏卡片 `max-width: calc(100vw - 20px)`，留左右边距，避免右侧按钮被裁。

**`src/ui/styles/contextitems/ve.ui.LinearContextItem.less`**：窄屏标题 `min-width:0` + 省略号收缩让位，动作按钮 `flex-shrink:0` 不被挤压。

### 锚点三角

**显隐**交回上游 `!floating && !embeddable` 自动判定，窄屏不主动调 `toggleAnchor`：强制关会让贴节点下方的箭头也消失，强制开会让贴底浮层该藏的三角露着。

**水平偏移**是另一套：窄屏卡片居中后由 `adjustNarrowAnchorOffset` 按节点中心校正三角位置，允许三角偏离卡片正中；节点偏到卡片水平范围外时，偏移被夹到两侧安全边距内，三角贴卡片边沿指向节点方向。

### 桌面为什么不受影响

窄屏判定是 `innerWidth <= 639.98`，宽屏不进窄屏分支：`containerPadding` 恢复上游默认 10，锚定节点、clamp 收敛、锚点三角全部按上游原路径走。

## 升级后怎么重贴

```bash
cd /www/wwwroot/mw-utils/lfcwiki-Extensions
git submodule update --init VisualEditor      # 或 pull 上游
bash scripts/apply-patches.sh                 # 幂等，已应用的会跳过
bash scripts/apply-patches.sh --check         # 只检查：0=全已应用
```

补丁打的是 `VisualEditor/lib/ve`（嵌套子仓库，有自己的 `.git`），路径是 `src/...` 而不是 `lib/ve/src/...`。apply 脚本按 `patches/<子仓库相对路径>/*.patch` 反推目标仓库。

## 已知限制

**0001 表格触屏：**

- 长按阈值 400ms、位移阈值 10px、双击阈值 350ms / 30px，都写死不可配
- 浮层收敛只处理「表格自身是横向滚动容器」这一形态（Citizen 的 `table{ max-width:max-content; overflow-x:auto }` 就是这种）；若宽表格是靠某个外层容器横滚的，仍然走上游行为
- 收敛是几何夹取而非裁剪：滚出表格可见区的单元格，其选框会贴住表格边界不动，不再跟着内容走，要看全需横向滚动
- 夹取按帧执行且无过渡动画，快速甩动时可以观察到选框滞后一帧
- 放行 `touchstart` 之后，单击时浏览器仍可能先聚焦一次再被 `deactivate` 收掉，个别机型上键盘可能闪一下
- **触屏选中后点别处不走原生变灰**：收键盘要求 blur 掉原生焦点，而上游原生失焦变灰链路要求 surface 保持 `focused`，组件内没有现成方法兼得。真机触屏点别处时选框保持亮蓝，不掉成未激活灰色；桌面直开走原生失焦链路，变灰正常
- `isCoarsePointer()` 在页面加载时一次性缓存 `matchMedia('(pointer: coarse)')`，DevTools 设备模拟在加载后切换不会刷新。先模拟手机加载再切回桌面，桌面鼠标会被误判触屏、误套收键盘分支，点别处不变灰；真实桌面加载取 `false`、真机触屏取 `true`，缓存值本就正确，线上用户碰不到，属调试场景残留，故不做实时读取改造
- `pointer: coarse` 在「带触摸屏但主指针是鼠标」的笔记本上为 `false`，那类设备不走触屏分支
- 若某设备双击仍不可用，退路是「保留单击进编辑 + 补 `nodeContext` 边框按钮」，而不是牺牲滚动与多选

**0002 上下文卡片：**

- 窄屏卡片视口居中，三角按节点中心偏移；节点落到卡片水平范围之外时，三角被夹到两侧安全边距贴边，不再继续跟着节点横向走
- 锚点偏移只按 ltr 的 `left` 计算，未处理 rtl 方向（本站为中文 ltr 站）
- 窄屏阈值 639.98px 写死，跨断点恢复由末尾段按当前 `innerWidth` 重判
