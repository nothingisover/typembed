<?php

require_once dirname(__FILE__) . '/Settings.php';

class Typembed_Player
{
    const PORTRAIT_WIDTH = 324;
    const PORTRAIT_HEIGHT = 720;

    public static function render($media, $source, $settings, $preview = false, $locale = 'en_US')
    {
        $source = trim($source);
        $link = self::escape($source);
        $jump = $settings['jump_play'] === '1' && !$preview;
        $portrait = $media['provider'] === 'douyin' && !$jump;
        $classes = 'typembed-wrap smartideo' . ($jump ? ' typembed-source-mode' : '');
        $style = self::layout($media, $settings, $portrait, $jump, $classes);

        if ($jump) {
            $label = self::escape(Typembed_Messages::text('play_original', $locale));
            if ($media['media_type'] === 'music') {
                $name = self::escape(Typembed_Messages::text($media['provider'], $locale));
                $action = self::escape(Typembed_Messages::text('listen_original', $locale));
                $label = '<span class="typembed-source-copy"><strong>' . $name . '</strong><span>' . $action . '</span></span>';
            }
            $body = '<a class="typembed-source smartideo-play-link" href="' . $link
                . '" target="_blank" rel="noopener"><span class="typembed-source-button">'
                . '<span class="typembed-play-button smartideo-play-button" aria-hidden="true"></span>'
                . $label . '</span></a>';
        } else {
            $size = $portrait
                ? ' width="' . self::PORTRAIT_WIDTH . '" height="' . self::PORTRAIT_HEIGHT . '"'
                : ' width="100%" height="100%"';
            $provider = Typembed_Messages::text($media['provider'], $locale);
            $title = sprintf(Typembed_Messages::text('player_title', $locale), $provider);
            $permissions = $media['provider'] === 'spotify' ? ' allow="encrypted-media; picture-in-picture"' : '';
            $body = '<iframe src="' . self::escape($media['embed_url']) . '" title="'
                . self::escape($title) . '"' . $size
                . ' loading="lazy" sandbox="allow-scripts allow-same-origin allow-presentation"'
                . ' referrerpolicy="strict-origin-when-cross-origin"' . $permissions . ' allowfullscreen></iframe>';
        }

        $tips = '';
        if (!$preview && $settings['tips_status'] === '1') {
            foreach (array('desktop' => 'tips_content', 'mobile' => 'tips_content_mobile') as $size => $key) {
                if ($settings[$key] !== '') {
                    $tips .= '<a class="smartideo-tips typembed-tip-' . $size . '" href="' . $link
                        . '" target="_blank" rel="nofollow noopener">' . self::escape($settings[$key]) . '</a>';
                }
            }
            if ($tips !== '') {
                $tips = '<div class="typembed-tips tips">' . $tips . '</div>';
            }
        }

        // CSS accepts these markers at stylesheet level, and strip_tags() removes the whole HTML comment.
        return '<div class="' . $classes . '"' . ($style === '' ? '' : ' style="' . self::escape($style) . '"')
            . '><div class="typembed-player player">' . $body . '</div>' . $tips
            . "<style><!--\n" . self::styles() . "\n--></style></div>";
    }

    private static function layout($media, $settings, $portrait, $jump, &$classes)
    {
        if ($portrait) {
            $classes .= ' typembed-portrait smartideo-douyin';
            $width = self::PORTRAIT_WIDTH;
            $height = self::PORTRAIT_HEIGHT;
            return "--typembed-portrait-width: {$width}px; --typembed-portrait-height: {$height}px;"
                . " --typembed-portrait-ratio: {$width}/{$height};";
        }

        $width = Typembed_Settings::cssLength($settings['width']);
        $height = Typembed_Settings::cssLength($settings['height']);
        $mobile_width = Typembed_Settings::cssLength($settings['mobile_width']);
        $mobile_height = Typembed_Settings::cssLength($settings['mobile_height']);
        $ratio_css = '';

        if ($media['media_type'] === 'music') {
            $classes .= ' typembed-music';
            if ($jump) {
                $height = '84px';
                $mobile_height = '76px';
            } else {
                $height = $media['height'] ?? ($media['provider'] === 'musicqq' ? '66px' : '110px');
                $mobile_height = $height;
            }
        } elseif ($settings['layout'] === 'responsive') {
            $classes .= ' typembed-responsive';
            $ratio = Typembed_Settings::customAspectRatio($settings);
            if ($ratio !== null) {
                $classes .= ' typembed-custom-ratio';
                $ratio_css = " --typembed-ratio: {$ratio};";
            }
        }

        return "--typembed-width: {$width}; --typembed-mobile-width: {$mobile_width};"
            . " --typembed-height: {$height}; --typembed-mobile-height: {$mobile_height};" . $ratio_css;
    }

    private static function escape($value)
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private static function styles()
    {
        static $css;
        if ($css === null) {
            $css = file_get_contents(dirname(__FILE__) . '/player.css');
        }
        return $css;
    }
}
