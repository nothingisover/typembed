<?php

function is_admin() { return $GLOBALS['editing']; }
function plugins_url($unused, $file) { return 'http://example.test/plugins/smartideo'; }
function home_url($path) { return 'https://example.test' . $path; }
function add_action($hook, $callback) {}
function wp_is_mobile() { return $GLOBALS['mobile']; }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }

function get_option($name)
{
    if ($name !== 'smartideo_option') {
        throw new RuntimeException('WordPress option key changed');
    }
    return $GLOBALS['saved_options'];
}

function wp_embed_unregister_handler($id)
{
    unset($GLOBALS['handlers'][$id]);
}

function wp_embed_register_handler($id, $pattern, $callback)
{
    $GLOBALS['handlers'][$id] = array($pattern, $callback);
}

function apply_filters($hook, $html, $matches, $attr, $url, $rawattr)
{
    $GLOBALS['filter_call'] = array($hook, $html, $matches, $attr, $url, $rawattr);
    return $html;
}

function render($url)
{
    $rawattr = array('width' => 600);
    $attr = $rawattr + array('height' => 400);
    foreach ($GLOBALS['handlers'] as $handler) {
        if (preg_match($handler[0], $url, $matches)) {
            $html = call_user_func($handler[1], $matches, $attr, $url, $rawattr);
            if ($html !== false) {
                return $html;
            }
        }
    }
    return false;
}

function check($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

$handlers = array();
$editing = $mobile = false;
$saved_options = array(
    'response' => 0,
    'width' => '640px',
    'height' => '400px',
    'width_mobile' => '95%',
    'height_mobile' => '225px',
    'tips_status' => 1,
    'tips_content' => 'Open "original" \ mobile',
    'tips_content_mobile' => 'Open on mobile',
    'youtube_nocookie' => 1,
    'jump_play' => 0,
);

require __DIR__ . '/fixture.php';
$entry = isset($argv[1]) ? $argv[1] : plugin_fixture('wordpress', 'smartideo.php');
require $entry;

check(strpos(render('https://b23.tv/BV1xx411c7mD'), 'bvid=BV1xx411c7mD') !== false, 'Bilibili BV from b23.tv');
check(array_slice(array_keys($handlers), 0, 11) === array('smartideo_youtube', 'smartideo_b23', 'smartideo_bilibili', 'smartideo_douyin', 'smartideo_youku', 'smartideo_qq', 'smartideo_sohu', 'smartideo_acfun', 'smartideo_56', 'smartideo_music163', 'smartideo_musicqq'), 'legacy handler IDs and order');
$url = 'https://www.bilibili.com/video/BV1xx411c7mD/index_2.html';
$html = render($url);
check(strpos($html, 'page=2') !== false, 'legacy Bilibili page');
check($filter_call[0] === 'embed_bilibili' && $filter_call[1] === $html, 'legacy filter name and HTML');
check($filter_call[2]['video_id'] === '1xx411c7mD' && $filter_call[2]['video_id2'] === '2', 'legacy named capture values');
check($filter_call[2][0] === 'https://www.bilibili.com/video/BV1xx411c7mD/index_2', 'legacy Bilibili full match excludes suffix');
check($filter_call[3] === array('width' => 600, 'height' => 400) && $filter_call[4] === $url && $filter_call[5] === array('width' => 600), 'legacy filter attributes and source URL');

$padded = " \nhttps://www.youtube.com/watch?v=A_ID-123 \n";
check(strpos(render($padded), 'https://www.youtube-nocookie.com/embed/A_ID-123') !== false, 'padded embed shortcode URL uses native handler');
check($filter_call[2][0] === trim($padded) && $filter_call[4] === $padded, 'padded URL preserves original filter argument and unpadded match');
render('https://www.56.com/u12/v_abc.html');
check($filter_call[2][0] === 'https://www.56.com/u12/v_abc', 'legacy 56 full match excludes suffix');
render('https://my.tv.sohu.com/us/12/34.shtml');
check($filter_call[2][0] === 'https://my.tv.sohu.com/us/12/34', 'legacy Sohu full match excludes suffix');

check(render('https://music.163.com/song') === false, 'unknown media falls back to WordPress');
check($smartideo->smartideo_embed_handler_music163(array(), array(), 'https://music.163.com/song', array()) === false, 'handler lets WordPress continue after failed resolution');
check(strpos(render('https://www.dailymotion.com/video/x9abc'), '/embed/video/x9abc') !== false, 'Dailymotion via native handler');
$spotify = 'https://open.spotify.com/episode/7makk4oTQel546B0PZlDM5';
check(strpos(render(" \n" . $spotify . " \n"), 'src="https://open.spotify.com/embed/episode/7makk4oTQel546B0PZlDM5"') !== false, 'Spotify via padded native embed');
check($filter_call[0] === 'embed_spotify', 'Spotify uses the standard plugin hook');
foreach (array(
    'vimeo' => array('https://vimeo.com/76979871', 'player.vimeo.com/video/76979871'),
    'soundcloud' => array('https://soundcloud.com/forss/flickermood', 'w.soundcloud.com/player/'),
    'applemusic' => array('https://music.apple.com/us/album/abc/123?i=456', 'embed.music.apple.com/us/album/abc/123?i=456'),
    'tiktok' => array('https://www.tiktok.com/@scout2015/video/6718335390845095173', 'www.tiktok.com/player/v1/6718335390845095173'),
    'twitch' => array('https://www.twitch.tv/videos/40464143', 'video=v40464143&amp;parent=example.test&amp;autoplay=false'),
) as $provider => $case) {
    check(strpos(render($case[0]), $case[1]) !== false && $filter_call[0] === 'embed_' . $provider, 'Native handler for ' . $provider);
}
$html = render('https://youtu.be/A_ID-123');
check(strpos($html, 'https://www.youtube-nocookie.com/embed/A_ID-123') !== false, 'privacy mode for youtu.be');
check(strpos($html, '--typembed-width: 640px;') !== false && strpos($html, '--typembed-height: 400px;') !== false, 'legacy desktop sizing');
check(strpos($html, 'Open &quot;original&quot; \ mobile') !== false && strpos($html, 'Open on mobile') !== false, 'legacy tips with quotes and backslashes');
$mobile = true;
$html = render('https://youtu.be/A_ID-123');
check(strpos($html, '--typembed-mobile-width: 95%;') !== false && strpos($html, '--typembed-mobile-height: 225px;') !== false, 'legacy mobile sizing');
check(strpos(render('https://y.qq.com/n/ryqq/songDetail/1234'), '--typembed-height: 66px;') !== false, 'legacy music height');
check(strpos(render('https://music.163.com/#/song?id=347230'), '--typembed-mobile-width: 95%;') !== false, 'WordPress NetEase uses its configured mobile width');

$douyinUrl = 'https://www.douyin.com/video/7717244858222024118';
$douyinModal = 'https://www.douyin.com/discover?modal_id=7717244858222024118';
foreach (array($douyinUrl, $douyinModal) as $url) {
    $html = render($url);
    check(strpos($html, 'typembed-portrait smartideo-douyin') !== false, 'Douyin receives the portrait layout');
    check(strpos($html, 'width="324" height="720"') !== false, 'Douyin has portrait frame dimensions');
    check(strpos($html, '--typembed-mobile-height: 225px;') === false, 'Douyin bypasses generic mobile height');
    check($filter_call[0] === 'embed_douyin' && $filter_call[4] === $url, 'Douyin keeps its existing filter and source');
}

$saved_options['jump_play'] = 1;
new smartideo();
$html = render('https://youtu.be/A_ID-123');
check(strpos($html, '<iframe') === false && strpos($html, 'href="https://youtu.be/A_ID-123"') !== false, 'legacy source playback');
check(strpos($html, 'class="typembed-tips tips"') !== false && strpos($html, 'Open on mobile') !== false, 'WordPress source mode still shows enabled tips');
check(strpos(render($spotify), 'href="' . $spotify . '"') !== false, 'Spotify retains source playback mode');
$html = render($douyinUrl);
check(strpos($html, '<iframe') === false && strpos($html, 'href="' . $douyinUrl . '"') !== false, 'Douyin preserves source playback');
$editing = true;
new smartideo();
$html = render('https://youtu.be/A_ID-123');
check(strpos($html, '<iframe') !== false && strpos($html, '--typembed-height: 400px;') !== false, 'editor renders the saved canonical dimensions');
check(strpos($html, 'class="typembed-tips tips"') === false, 'editor omits front-end tips');
check(strpos(render($douyinUrl), 'width="324" height="720"') !== false, 'editor iframe has portrait dimensions even without front-end CSS');
$editing = false;
$saved_options['source_providers'] = array('spotify');
new smartideo();
check(strpos(render($spotify), '<iframe') === false, 'Selected Spotify links open the original site');
check(strpos(render($douyinUrl), '<iframe') !== false, 'An unselected platform remains embedded even with a legacy enabled flag');
$saved_options = false;
new smartideo();
check(strpos(render('https://youtu.be/A_ID-123'), 'class="typembed-wrap smartideo typembed-responsive"') !== false, 'fresh install uses shared responsive layout');
echo "WordPress: native handlers, compatibility hooks and legacy options passed\n";
