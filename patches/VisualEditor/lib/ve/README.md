# VisualEditor 内层 `lib/ve` 本站补丁

本站对 VisualEditor 内层内核仓 `lib/ve` 的定制，按编号存为补丁，由 `scripts/apply-patches.sh` 幂等重放：

| 补丁 | 范围 |
| --- | --- |
| `0001-table-touch-dblclick.patch` | 表格触屏：点选不弹键盘、长按拖选、双击进格、宽表格横滚浮层收敛 |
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
// lfcwiki: 触屏上选中只是选中，不该带走软键盘。用 showAsActivated 形式收回，
// 选择框与行列按钮仍按激活态上色，键盘由内部的 removeRangesAndBlur 收掉。
if ( ve.ce.TableNode.isCoarsePointer() ) {
	this.surface.deactivate( true );
}
```

关键在 `deactivate` 的第一个参数 `showAsActivated = true`：

- 内部照样执行 `removeRangesAndBlur()`（清原生选区 + blur，这是上游注释写明的“hide all virtual keyboards”手段）
- 但 `isShownAsDeactivated()` 返回 `false`，`ve.ce.TableNodeOverlay-deactivated` 不会被挂上

后果是选择框保持 `#6da9f7` 蓝、描边保持蓝、行列按钮保持 `#d3e5fd` 浅蓝，不会掉成 `rgba(0,0,0,.3)` / `#ddd` 的灰。

> 早先用的是裸的 `removeRangesAndBlur()`，会触发 `onDocumentBlur → deactivate( false, true )`，把表格画成“未聚焦”的灰色，所以第一下选中是灰的、第二下才变蓝。

### 2. 拖选要先长按 同文件

```js
} else if ( e.type === 'touchstart' ) {
	// 触屏按下先不进入拖选——手指移动应该留给页面滚动。
	// 只有长按之后，移动才被解释成扩展选区。
	this.queueTouchSelect( e );
} else if ( !ve.ce.TableNode.isCoarsePointer() ) {
	this.surface.$document.on( { 'mousemove touchmove': ... } );
}
```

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
	// 长按用于多选，不能让浏览器原生长按选词/弹菜单把它打断
	-webkit-touch-callout: none;
	-webkit-user-select: none;
	user-select: none;

	&-editing,
	.ve-ce-tableCellNode-editing {
		-webkit-user-select: text;
		user-select: text;
	}
}
```

`touch-action: manipulation` 去掉双击缩放。`user-select: none` 是后补的：单元格里有文字时，长按会先触发浏览器原生的选词（iOS 还会弹放大镜和菜单），那个手势抢在我们的 400ms 定时器前面，长按就被打断了。

VE 的 `.ve-ce-surface` 上本来就有 `user-select: none`，但 `contenteditable` 元素默认的 `text` 会盖过继承值，所以表格要显式声明一次。进入编辑态必须还回来（`-editing`），否则单元格里选不了字。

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
| 长按拖选 | `e.type === 'touchstart'` | 走 `mousedown`，正常绑定拖选 |
| 双击识别 | `e.type === 'touchstart'` | 走浏览器原生 `dblclick` |
| 拦默认行为 | `e.type !== 'touchstart'` | 照旧拦，与上游一致 |
| 禁选词 | 样式，桌面也会生效 | 桌面靠 mousedown 拖选，不依赖原生选词，无影响 |

桌面 VE 的单击选中、双击编辑、拖选全部按原路径走。

## 0002 上下文卡片窄屏

### 为什么打

窄屏（≤639.98px）点选表格 / 模板 / 段落后，桌面上下文卡片（`ve.ui.DesktopContext` / OOUI `PopupWidget`）有三类问题：

1. 卡片整体偏右，右侧动作按钮（「删除」「属性」等）被视口边缘裁掉，左边反而空一块；
2. 上下滚动时卡片水平位置漂移，锚点容器被带着往左滑、逐步移出屏幕；
3. 锚点三角（朝上小箭头）显隐不正常：窄屏整个消失，或贴底浮层时该藏的还露着。

宽屏（桌面 / 平板）上游行为保持原样，不允许回归。

### 根因

**偏右：clamp 以带皮肤边距的 surface 为边界，把居中卡片误判左出界。**
PopupWidget 的边缘收敛（clamp）用 `$container`（surface view `.ve-ce-surface`）作边界。这个容器左右带 Citizen 皮肤边距、比视口窄。卡片在视口居中后，落入表面左边距的那段被 clamp 误判为「左出界」，于是把卡片往右推。

**纵滚漂移：定位只能调锚点容器，不能读浮层实测位置反推。**
锚点容器是 0 宽定位元素（PopupWidget 的 `$floatableContainer`，与 `this.$element` 同一元素），浮层位置由 OOUI 按它的几何计算。读浮层实测位置反推容器坐标，会和 OOUI 的滚动重算形成开环，纵滚时逐次累积漂移。所以只改容器坐标，不碰浮层内联 `left`。

**首次显示不居中：宽度刚定型，需主动重算一次。**
首次弹出时卡片宽度才刚算出来，不主动触发定位会停在之前宽度的旧位置，要等下一次滚动 / 缩放顺带触发才归位。

### 改了什么

只动 `lib/ve` 三个文件，不碰站点 CSS、不碰皮肤。

**`src/ui/contexts/ve.ui.DesktopContext.js`**

- 构造 PopupWidget 时按窄屏判定定型 `containerPadding`：窄屏给一个极远阈值（`-10000`）把 clamp 推挤阈值放到边界外，等于禁用 clamp 的二次推挤；同时记下上游默认值供宽屏恢复。必须在构造时定型——`computePosition` 中途就先读到默认 padding，末尾再覆盖时序太晚。
- `updateDimensions` 窄屏段：去掉上游表格分支可能刚加上的 `embedded` 样式，`setAlignment('center')`，`position.x` 喂视口中线。
- `setPopupSizeAndPosition` 末尾：窄屏把锚点容器 `left` 钉到视口中线（视口中线减去 `offsetParent` 的 left 换算成容器相对坐标），再主动 `popup.position()` 重算；宽屏恢复默认 `containerPadding`，避免跨断点缩放被窄屏设置误伤。完整定位与滚动重算两条路径都套这段。

**`src/ui/styles/ve.ui.DesktopContext.less`**：窄屏卡片 `max-width: calc(100vw - 20px)`，留左右边距，避免右侧按钮被裁。

**`src/ui/styles/contextitems/ve.ui.LinearContextItem.less`**：窄屏标题 `min-width:0` + 省略号收缩让位，动作按钮 `flex-shrink:0` 不被挤压。

### 锚点三角

交回上游 `!floating && !embeddable` 自动显隐，窄屏不主动调 `toggleAnchor`：强制关会让贴节点下方的箭头也消失，强制开会让贴底浮层该藏的三角露着。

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
- `pointer: coarse` 在「带触摸屏但主指针是鼠标」的笔记本上为 `false`，那类设备不走触屏分支
- 若某设备双击仍不可用，退路是「保留单击进编辑 + 补 `nodeContext` 边框按钮」，而不是牺牲滚动与多选

**0002 上下文卡片：**

- 窄屏卡片整体视口居中，三角在卡片中点朝上，不跟随选中节点的左右位置；要跟随需另调 anchorOffset
- 窄屏阈值 639.98px 写死，跨断点恢复由末尾段按当前 `innerWidth` 重判
