# Typembed

Typembed 为 Typecho 和 WordPress 文章嵌入视频和音乐播放器。在编辑器里单独一行粘贴媒体播放页的完整链接即可。

支持 YouTube（含 `youtu.be`）、哔哩哔哩、Dailymotion、抖音、优酷、腾讯视频、搜狐视频、AcFun、56 视频、网易云音乐、QQ 音乐、Spotify、Vimeo、SoundCloud、Apple Music、TikTok 和 Twitch。

Spotify 支持 `open.spotify.com` 上的单曲、专辑、歌单、艺人、单集播客和播客节目。普通分享地址、带地区前缀的地址和官方嵌入地址都可识别。使用完整分享地址可获得两版一致的嵌入效果。

音乐启用源站播放时会显示横向收听卡片，桌面最小高度 84px、移动端最小高度 76px，宽度随各端设置，最大 640px。

在「源站播放」中勾选的平台会跳转至源站，未勾选的平台使用内嵌播放。旧版的总开关会在升级后映射为全选或全不选，首次保存时写入平台列表。

| 平台 | 支持的地址和播放器行为 |
| --- | --- |
| Vimeo | 视频地址和官方播放器地址。保留非公开视频的分享哈希，实际播放遵循视频隐私与域名限制。 |
| SoundCloud | 曲目及 `/sets/` 播放列表完整地址。使用官方播放器。 |
| Apple Music | 带地区的单曲、专辑和歌单地址。保留专辑链接里的单曲参数 `i`，未登录时以播放器提供的试听为准。 |
| TikTok | 视频、图文帖和 `/player/v1/` 播放器地址。使用竖屏播放器。 |
| Twitch | 直播频道、回放和剪辑。自动使用 CMS 站点域名作为 `parent`。正式站须使用 HTTPS，内容栏窄于 400px 时显示源站按钮。 |

## 安装与升级

- **Typecho**。从 [GitHub Releases](https://github.com/nothingisover/typembed/releases) 下载 `Typembed.zip`，解压至 `usr/plugins/`，然后在后台启用 Typembed。已有用户沿用 `Typembed` 目录升级。
- **WordPress**。在后台安装或更新 Typembed（原 Smartideo）。手动安装时上传 `smartideo.zip`。WordPress.org 的目录标识仍是 [smartideo](https://wordpress.org/plugins/smartideo/)，已有站点继续通过原渠道升级，沿用原来的插件设置。

## 从源码构建

```sh
sh scripts/build.sh typecho dist
sh scripts/build.sh wordpress dist
```

安装包和对应的解压目录都位于 `dist/`。共享解析器、播放器和后台字段定义在 `src/`，两套适配层在 `platforms/`。测试命令为 `php tests/player.php`、`php tests/resolve.php`、`php tests/typecho.php`、`php tests/wordpress.php` 和 `sh tests/packages.sh`。

## 界面语言

Typembed 支持简体中文、繁体中文和英文。Typecho 跟随站点语言，未设置时使用简体中文。WordPress 前台跟随站点语言，后台跟随管理员的个人语言设置。台湾与香港共用繁体译文。已有自定义播放提示会原样保留。

两版的文案集中在 `src/messages.json`。构建 WordPress 安装包需要 Python 3，它会生成 `smartideo` 翻译域的语言文件及供 WordPress.org 提取的英语原文。Typecho 从同一份文案表读取译文。

## 发布

1. 在 Typembed 发行标签构建两个安装包。将 `Typembed.zip` 附到 Typembed GitHub Release。
2. 将构建后的 `dist/smartideo/` 内容同步到现有 Smartideo Git 仓库根目录，保留该仓库的 GitHub Actions 工作流，清理旧包独有的播放器 CSS 和 JS。同步提交需记录 Typembed 的来源标签或 SHA。
3. 确认安装包内容和同步文件相同，并核对插件头、版本常量和 `readme.txt` 的版本号。Smartideo 仓库的相应版本标签触发已有的 WordPress.org 发布工作流。
