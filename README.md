# Typembed

English · [简体中文](README.zh-CN.md) · [繁體中文](README.zh-TW.md)

[Typembed announcements and updates on the Typer blog](https://7yper.com/tag/Typembed/)

Typembed embeds video and audio players in Typecho and WordPress posts. Paste the full media page URL on its own line in the editor. Both editions use the same URL resolver, player, and settings.

In the WordPress block editor (6.3 or later), insert a **Typembed** block, paste a media URL, and select **Load Preview**. Published blocks follow the plugin settings and keep the original link available if the plugin is deactivated.

## Install or upgrade

| Platform | Install | Upgrade |
| --- | --- | --- |
| Typecho | Download `Typembed.zip` from [GitHub Releases](https://github.com/nothingisover/typembed/releases), extract the `Typembed` folder into `usr/plugins/`, and activate the plugin. | Replace the existing `usr/plugins/Typembed/` folder. Existing settings are read automatically. |
| WordPress | Install [Typembed](https://wordpress.org/plugins/smartideo/) from the plugin directory or upload `smartideo.zip`, then activate it. | Update the existing Smartideo installation through WordPress. The directory slug remains `smartideo` so upgrades use the existing channel and settings. |

## Supported platforms

- **Video and live streams** — YouTube (including `youtu.be`), Bilibili, Dailymotion, Douyin, Youku, Tencent Video, Sohu Video, AcFun, 56 Video, Vimeo, TikTok, and Twitch.
- **Music and podcasts** — NetEase Cloud Music, QQ Music, Spotify, SoundCloud, and Apple Music.

Use full share URLs. Spotify supports tracks, albums, playlists, artists, podcast episodes, and shows. SoundCloud supports tracks and playlists. Apple Music supports songs, albums, and playlists, with previews available when the provider offers them.

Douyin and TikTok use portrait players. Keep the share hash on unlisted Vimeo URLs. Twitch supports channels, past broadcasts, and clips. It uses the site's hostname for embeds and falls back to an original-site link when the content column is narrower than 400px. Twitch embeds on public sites require HTTPS.

## Player settings

- Choose a responsive layout or a fixed size. Set desktop and mobile dimensions separately.
- Select providers under **Play on Original Site** to open their content on the original site. Music links in this mode use compact listening cards. The old global switch maps to all or no providers when upgrading.
- Set separate desktop and mobile playback tips and optionally enable YouTube Privacy-Enhanced Mode.

Typembed provides English, Simplified Chinese, and Traditional Chinese. Typecho uses the site language and defaults to Simplified Chinese when the site language is unset. WordPress uses the site language on the front end and the current user's language in the admin area. Custom playback tips are stored as entered.

## Build and test

The shared resolver, player, and settings live in `src/`. The CMS adapters live in `platforms/`. Both packages draw their feature descriptions and current changelog from shared text in `platforms/`.

```sh
sh scripts/build.sh typecho dist
sh scripts/build.sh wordpress dist
```

The archives and extracted plugin folders are written to `dist/`. The WordPress build uses Python 3 to generate its translation files from `src/messages.json`.

```sh
php tests/player.php
php tests/resolve.php
php tests/typecho.php
php tests/wordpress.php
sh tests/packages.sh
```

## Release

1. Build both packages from the Typembed release tag. Attach `Typembed.zip` to the GitHub release.
2. Sync the contents of `dist/smartideo/` to the existing Smartideo repository. Keep its deployment workflow, remove superseded player CSS and JavaScript, and record the Typembed source tag or commit.
3. Compare the synced files with the package and check the version headers and stable tag. A matching Smartideo release tag triggers its existing WordPress.org deployment workflow.

## License

Typembed is distributed under the GNU General Public License v2.0 or later (`GPL-2.0-or-later`). See [LICENSE](LICENSE).
