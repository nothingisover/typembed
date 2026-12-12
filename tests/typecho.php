<?php

namespace Typecho\Plugin {
    interface PluginInterface {}
    class Exception extends \Exception {}
}

namespace Typecho {
    class Plugin
    {
        public static $hooks;

        public static function factory($name)
        {
            if ($name !== 'Widget_Abstract_Contents') {
                throw new \RuntimeException('Unexpected Typecho hook owner: ' . $name);
            }
            if (!self::$hooks) {
                self::$hooks = new \stdClass();
            }
            return self::$hooks;
        }
    }

    class Widget
    {
        public static $options;

        public static function widget($name)
        {
            return new self();
        }

        public function plugin($name)
        {
            if ($name !== 'Typembed') {
                throw new \RuntimeException('Typecho plugin key changed');
            }
            return self::$options;
        }
    }
}

namespace Widget {
    class Archive {}
    class Options
    {
        public static $locale;

        public static function alloc()
        {
            return (object) array('lang' => self::$locale, 'siteUrl' => 'https://example.test/');
        }
    }
}

namespace {
    function contains($html, $fragment)
    {
        if (strpos($html, $fragment) === false) {
            fwrite(STDERR, "Missing " . $fragment . " in " . $html . "\n");
            exit(1);
        }
    }

    define('__TYPECHO_ROOT_DIR__', __DIR__);
    require __DIR__ . '/fixture.php';
    $entry = isset($argv[1]) ? $argv[1] : plugin_fixture('typecho', 'Plugin.php');
    require $entry;

    \Typecho\Widget::$options = (object) array(
        'jump_play' => 0,
        'width' => '640',
        'height' => '360',
        'mobile_width' => '95%',
        'mobile_height' => '220',
    );

    \TypechoPlugin\Typembed\Plugin::activate();
    $archive = new \Widget\Archive();
    $content = \Typecho\Plugin::$hooks->contentEx;
    $excerpt = \Typecho\Plugin::$hooks->excerptEx;
    $qq = '<p>https://v.qq.com/x/cover/test.html?from=share&amp;vid=k0123</p>';
    $video = call_user_func($content, $qq, $archive, null);
    contains($video, 'vid=k0123');
    contains($video, '--typembed-ratio: 640/360;');
    contains($video, '--typembed-mobile-width: 95%;');
    contains($video, '--typembed-mobile-height: 220px;');
    $excerptHtml = call_user_func($excerpt, '', $archive, $qq . '<p>Text after the player.</p>');
    contains($excerptHtml, 'vid=k0123');
    contains($excerptHtml, '<style>');
    if (strip_tags($excerptHtml) !== 'Text after the player.') {
        throw new \RuntimeException('Plain text excerpts must exclude the player stylesheet');
    }

    $douyin = '<p><a href="https://www.douyin.com/video/1234">https://www.douyin.com/video/1234</a></p>';
    $portrait = call_user_func($content, $douyin, $archive, null);
    contains($portrait, 'open.douyin.com/player/video?vid=1234');
    contains($portrait, 'typembed-portrait smartideo-douyin');
    contains($portrait, 'width="324" height="720"');
    contains($portrait, 'transform: scale(tan(atan2(100cqw, var(--typembed-portrait-width))))');
    $modal = call_user_func($content, '<p>https://www.douyin.com/discover?modal_id=1234</p>', $archive, null);
    contains($modal, 'typembed-portrait smartideo-douyin');
    $music = call_user_func($content, '<p>https://y.qq.com/n/ryqq/songDetail/1234</p>', $archive, null);
    contains($music, 'songid=1234');
    contains($music, '--typembed-height: 66px;');
    contains($music, '--typembed-mobile-width: 95%;');
    $netease = '<p>https://music.163.com/#/song?id=347230</p>';
    $music = call_user_func($content, $netease, $archive, null);
    contains($music, '--typembed-mobile-width: 640px;');
    contains($music, '--typembed-mobile-height: 110px;');
    \Typecho\Widget::$options->layout = 'fixed';
    \Typecho\Widget::$options->width = 'auto';
    contains(call_user_func($content, $netease, $archive, null), '--typembed-mobile-width: 100%;');
    unset(\Typecho\Widget::$options->layout);
    \Typecho\Widget::$options->width = '640';
    contains(call_user_func($content, '<p>https://v.youku.com/video?vid=XYz==</p>', $archive, null), '/embed/XYz==');
    $spotify = 'https://open.spotify.com/intl-de/track/0Lr4kGOYn9l83EjuK6cZFQ?si=shared';
    $spotifyHtml = call_user_func($content, '<p><a href="' . $spotify . '">' . $spotify . '</a></p>', $archive, null);
    contains($spotifyHtml, 'src="https://open.spotify.com/embed/track/0Lr4kGOYn9l83EjuK6cZFQ"');
    contains($spotifyHtml, 'title="Spotify 播放器"');
    $twitch = call_user_func($content, '<p>https://www.twitch.tv/twitchdev</p>', $archive, null);
    contains($twitch, 'channel=twitchdev&amp;parent=example.test&amp;autoplay=false');
    $tiktok = call_user_func($content, '<p>https://www.tiktok.com/@scout2015/video/6718335390845095173</p>', $archive, null);
    contains($tiktok, 'width="325" height="578"');

    $text = '<p>More about <a href="https://www.douyin.com/video/1234">this clip</a>.</p>';
    if (call_user_func($content, $text, $archive, null) !== $text) {
        throw new \RuntimeException('Inline links must remain unchanged');
    }
    $customLink = '<p><a href="https://example.test/news" class="custom">https://example.test/news</a></p>';
    if (call_user_func($content, $customLink, $archive, null) !== $customLink) {
        throw new \RuntimeException('Unknown links must keep their markup');
    }
    contains(call_user_func($content, '<p>https://www.douyin.com/unsupported</p>', $archive, null), '<a href="https://www.douyin.com/unsupported"');
    if (call_user_func($content, $qq, new \stdClass(), null) !== $qq) {
        throw new \RuntimeException('Non-archive widgets must keep original content');
    }

    \Typecho\Widget::$options->youtube_nocookie = 1;
    \Typecho\Widget::$options->tips_status = 1;
    \Typecho\Widget::$options->tips_content = '打开源站';
    $youtube = '<p>https://youtu.be/M7lc1UVf-VE</p>';
    $privacy = call_user_func($content, $youtube, $archive, null);
    contains($privacy, 'https://www.youtube-nocookie.com/embed/M7lc1UVf-VE');
    contains($privacy, '打开源站');

    \Typecho\Widget::$options->jump_play = 1;
    $jump = call_user_func($content, $qq, $archive, null);
    contains($jump, 'href="https://v.qq.com/x/cover/test.html?from=share&amp;vid=k0123"');
    contains($jump, '前往源站播放');
    if (strpos($jump, '<iframe') !== false) {
        throw new \RuntimeException('Source playback must not render an iframe');
    }
    $douyinJump = call_user_func($content, $douyin, $archive, null);
    contains($douyinJump, '--typembed-ratio: 640/360;');
    contains($douyinJump, 'href="https://www.douyin.com/video/1234"');
    contains(call_user_func($content, '<p>' . $spotify . '</p>', $archive, null), 'href="' . $spotify . '"');
    \Widget\Options::$locale = 'zh_HK';
    contains(call_user_func($content, $youtube, $archive, null), '前往原網站播放');
    \Widget\Options::$locale = 'en_US';
    contains(call_user_func($content, $youtube, $archive, null), 'Watch on the original site');
    \Typecho\Widget::$options = (object) array();
    contains(call_user_func($content, $youtube, $archive, null), 'class="typembed-wrap smartideo typembed-responsive"');
    echo "Typecho: content, excerpt, fallback and legacy options passed\n";
}
