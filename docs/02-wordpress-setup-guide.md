# 阶段 2：本地 WordPress 环境搭建指南（Windows）

> 目标：在你本机搭一个 `whbkzf.local` 的 WordPress 站点，作为后续主题开发和内容导入的环境。
> 全程预计 30-40 分钟。

---

## 🔧 第 1 步：安装 PHPStudy（小皮面板）

PHPStudy 是 Windows 下最方便的 PHP+MySQL+Nginx/Apache 一键环境。

1. 打开浏览器访问：**https://www.xp.cn/**
2. 下载 **"小皮面板 Windows 版"**（直接点首页"立即下载"，约 200MB）
3. 默认安装到 `D:\phpstudy_pro\`（**路径不要带中文和空格**）
4. 安装完打开"小皮面板"主程序

## 🔧 第 2 步：启动套件

在小皮面板首页：

1. 把以下服务**切换到运行状态**（点击右侧"启动"按钮）：
   - **Nginx** 1.25.x 任意版本
   - **MySQL** 5.7.x（**不要用 8.0**，5.7 兼容性最好）
   - **PHP** 8.1.x（点"软件商店"装 PHP 8.1 套件）

2. 看到三个绿色"运行中"标识就 OK 了

## 🔧 第 3 步：创建数据库

1. 小皮面板左侧菜单 → **"数据库"** → **"创建数据库"**
2. 填写：
   - 数据库名：`whbkzf`
   - 用户名：`whbkzf`
   - 密码：`whbkzf123456`（本地随便填，记住即可）
   - 编码：`utf8mb4`
3. 点"确认"

## 🔧 第 4 步：下载 WordPress 中文版

1. 访问：**https://cn.wordpress.org/download/**
2. 下载 **"WordPress 6.x.x"** 中文版 zip 包
3. 解压到：`D:\phpstudy_pro\WWW\whbkzf\`
   （解压后路径下应该能看到 `wp-config-sample.php`、`wp-admin/`、`wp-content/` 等文件夹）

## 🔧 第 5 步：创建本地站点

1. 小皮面板左侧菜单 → **"网站"** → **"创建网站"**
2. 填写：
   - **域名**：`whbkzf.local`
   - **端口**：80
   - **根目录**：`D:\phpstudy_pro\WWW\whbkzf`
   - **PHP 版本**：8.1
   - **数据库**：选择刚才创建的 `whbkzf`（如果有这个绑定选项；没有就跳过，WordPress 安装时再填）
3. 点"确认"
4. **重要**：小皮面板会自动改 Windows hosts 文件，但有时候需要重启 Nginx：在小皮面板"软件管理"里点 Nginx 的"重启"

## 🔧 第 6 步：执行 WordPress 安装向导

1. 打开浏览器访问：**http://whbkzf.local**
2. 进入 WordPress 安装向导：
   - 语言选 **"简体中文"** → 继续
   - 数据库信息：
     - 数据库名：`whbkzf`
     - 用户名：`whbkzf`
     - 密码：`whbkzf123456`
     - 数据库主机：`localhost`
     - 表前缀：`wp_`（保持默认）
   - 点"提交" → "现在安装"
3. 填站点信息：
   - 站点标题：`武汉博科智丰科技有限公司`
   - 用户名：`admin`（建议改个不容易猜的，比如 `bkadmin`）
   - 密码：自定义一个强密码（**记下来**）
   - 邮箱：你的邮箱
   - 搜索引擎可见度：**勾上"建议搜索引擎不索引本站点"**（开发阶段不让搜索引擎收录）
4. 点"安装 WordPress" → "登录"

## 🔧 第 7 步：登录后台 + 基础设置

1. 用刚才的账号登录 `http://whbkzf.local/wp-admin/`
2. **设置 → 固定链接 → 选择"文章名"** → 保存（让 URL 变成 `/case/xxx/` 这种友好格式）
3. **设置 → 常规 → 时区选"上海"** → 保存

## 🔧 第 8 步：安装必要插件

后台 → **"插件" → "安装插件"**，搜索并安装以下插件（都是免费的）：

| 插件名 | 用途 |
|---|---|
| **Smart Slider 3** | 首页轮播图 |
| **Contact Form 7** | 在线留言表单 |
| **Flamingo** | 存储 CF7 收到的留言（防丢） |
| **Classic Editor** | 经典编辑器（导入内容更兼容，可选） |

安装后**点"启用"**。

## 🔧 第 9 步：安装父主题 Astra

1. 后台 → **"外观" → "主题" → "添加新主题"**
2. 搜索 **"Astra"** → 安装 → **不要启用**（我们要装子主题后再启用子主题）

---

## ✅ 验证清单

全部完成后，回答这几个问题确认环境 OK：

- [ ] 浏览器访问 `http://whbkzf.local` 能看到 WordPress 默认主题首页
- [ ] 后台 `http://whbkzf.local/wp-admin/` 能登录
- [ ] 「插件」列表里能看到 Smart Slider 3、Contact Form 7、Flamingo、Classic Editor 都已启用
- [ ] 「外观 → 主题」里 Astra 主题已安装（但未启用）
- [ ] 「设置 → 固定链接」选了"文章名"

---

## ⚠️ 常见问题

**Q1：访问 `http://whbkzf.local` 提示"无法访问该网站"？**
- 检查小皮面板 Nginx 是否运行中
- Windows 管理员身份打开命令行，运行 `ipconfig /flushdns`
- 检查 `C:\Windows\System32\drivers\etc\hosts` 文件里是否有 `127.0.0.1 whbkzf.local`，没有就手动加上

**Q2：WordPress 安装时"建立数据库连接出错"？**
- 数据库名/用户名/密码大小写要完全一致
- 数据库主机如果 `localhost` 不行，试试 `127.0.0.1`
- 检查 MySQL 是否在运行

**Q3：装完插件后台白屏？**
- 删掉最后装的那个插件的目录：`D:\phpstudy_pro\WWW\whbkzf\wp-content\plugins\插件文件夹/`
- 通常是 PHP 版本不兼容，重装一个兼容版本

---

## 📞 装好后告诉我

环境装好后，回复我：**"WordPress 装好了"**，我就开始写**阶段 3：自定义子主题**的代码——
预计 4-6 小时（我写代码，你只需要把代码放进去就行）。
