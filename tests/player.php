<?php

$root = dirname(__DIR__);
if (!is_file($root . '/src/Player.php')) {
    fwrite(STDERR, "Shared player is missing\n");
    exit(1);
}
require $root . '/src/Player.php';

function assert_player($condition, $description)
{
    if (!$condition) {
        throw new RuntimeException($description);
    }
}

$tc = Typembed_Settings::normalize(array(), 'typecho');
$wp = Typembed_Settings::normalize(array(), 'wordpress');
assert_player($tc === $wp && $tc['layout'] === 'responsive', 'Unified defaults');
assert_player(array_keys(Typembed_Settings::fields()) === array(
    'layout', 'width', 'height', 'mobile_width', 'mobile_height',
    'source_providers', 'tips_status', 'tips_content', 'tips_content_mobile', 'youtube_nocookie',
), 'Both forms consume the same fields');
$legacy = Typembed_Settings::normalize(array('response' => '0', 'width_mobile' => '80%', 'height_mobile' => '240px'), 'wordpress');
assert_player($legacy['layout'] === 'fixed' && $legacy['mobile_width'] === '80%' && $legacy['mobile_height'] === '240px', 'Legacy WordPress fixed values');
$canonical = Typembed_Settings::normalize(array('layout' => 'fixed', 'mobile_width' => '90%', 'width_mobile' => '80%'), 'wordpress');
assert_player($canonical['mobile_width'] === '90%', 'Canonical values take precedence');
$oldTypecho = Typembed_Settings::normalize(array('width' => '640', 'height' => '360', 'jump_play' => '1'), 'typecho');
assert_player($oldTypecho['layout'] === 'responsive' && $oldTypecho['width'] === '640' && $oldTypecho['source_providers'] === Typembed_Resolver::providers(), 'Legacy Typecho source mode maps to all providers');
assert_player(Typembed_Settings::normalize(array('jump_play' => '1', 'source_providers' => array()), 'wordpress')['source_providers'] === array(), 'An explicit empty selection overrides the legacy option');
assert_player(Typembed_Settings::submittedSourceProviders(array('source_providers_present'=>'1', 'jump_play'=>'1')) === array(), 'An unchecked form clears the migrated selection');
assert_player(Typembed_Settings::submittedSourceProviders(array('tips_status'=>'1')) === null, 'Partial updates keep the source selection');

$youtube = 'https://www.youtube.com/watch?v=M7lc1UVf-VE';
$baseline = Typembed_Resolver::resolve($youtube, 'typecho', $tc);
assert_player($baseline === Typembed_Resolver::resolve($youtube, 'wordpress', $wp), 'Matching media on both CMSes');
$defaultHtml = Typembed_Player::render($baseline, $youtube, $tc);
assert_player(strpos($defaultHtml, 'typembed-responsive') !== false && strpos($defaultHtml, 'loading="lazy"') !== false, 'Default responsive playback');
assert_player($defaultHtml === Typembed_Player::render($baseline, $youtube, $wp), 'Same markup and CSS with the same settings');
assert_player(strpos($defaultHtml, 'class="typembed-player player"') !== false, 'Shared player class and legacy theme alias');
$css = file_get_contents($root . '/src/player.css');
assert_player(!preg_match('/\.(?:smartideo[\w-]*|player|tips)\b/', $css), 'Shared CSS only uses Typembed class names');
assert_player(preg_match('/\.typembed-wrap > \.typembed-player\s*\{[^}]*background:\s*transparent\s*;/', $css) === 1, 'Embedded players use a transparent outer background by default');

$private = $tc;
$private['youtube_nocookie'] = '1';
assert_player(strpos(Typembed_Resolver::resolve($youtube, 'typecho', $private)['embed_url'], 'www.youtube-nocookie.com') !== false, 'YouTube privacy applies on Typecho');
$legacyBili = 'https://www.bilibili.com/video/BV1xx411c7mD/index_2.html';
$modernBili = 'https://www.bilibili.com/video/BV1xx411c7mD/?p=2';
foreach (array($legacyBili, $modernBili) as $url) {
    $bi = Typembed_Resolver::resolve($url, 'typecho');
    assert_player($bi === Typembed_Resolver::resolve($url, 'wordpress') && strpos($bi['embed_url'], 'page=2&autoplay=0') !== false, 'Legacy and current Bilibili page syntax');
}

$douyin = 'https://www.douyin.com/video/7717244858222024118';
$portrait = Typembed_Player::render(Typembed_Resolver::resolve($douyin, 'wordpress'), $douyin, $wp);
assert_player(strpos($portrait, 'width="324" height="720"') !== false && strpos($portrait, 'typembed-portrait') !== false, 'Portrait dimensions and CSS');
$music = 'https://y.qq.com/n/ryqq/songDetail/102065756';
assert_player(strpos(Typembed_Player::render(Typembed_Resolver::resolve($music, 'wordpress'), $music, $wp), '--typembed-height: 66px;') !== false, 'Shared QQ Music height');
foreach (array('track' => 152, 'episode' => 152, 'album' => 352, 'playlist' => 352, 'artist' => 352, 'show' => 352) as $kind => $height) {
    $url = 'https://open.spotify.com/' . $kind . '/0Lr4kGOYn9l83EjuK6cZFQ';
    $result = Typembed_Resolver::resolve($url, 'typecho');
    $html = Typembed_Player::render($result, $url, $tc);
    assert_player(strpos($html, '--typembed-mobile-height: ' . $height . 'px;') !== false, 'Spotify ' . $kind . ' player height');
    assert_player(strpos($html, 'allow="encrypted-media; picture-in-picture"') !== false, 'Spotify iframe permissions');
}

$custom = Typembed_Settings::normalize(array(
    'layout' => 'fixed',
    'width' => '640',
    'height' => '400px',
    'mobile_width' => '93%',
    'mobile_height' => '230px',
    'tips_status' => '1',
    'tips_content' => 'Go to "source" <a>',
    'tips_content_mobile' => 'Mobile tip',
), 'typecho');
$customHtml = Typembed_Player::render($baseline, $youtube, $custom);
assert_player(strpos($customHtml, '--typembed-mobile-width: 93%;') !== false, 'Custom mobile width remains effective');
assert_player(strpos($customHtml, '&quot;source&quot; &lt;a&gt;') !== false && strpos($customHtml, 'Mobile tip') !== false, 'Both tips are escaped and rendered');
assert_player(strpos($customHtml, 'class="typembed-tips tips"') !== false && strpos($customHtml, 'smartideo-tips') !== false, 'Tip styles and legacy aliases');
$custom['source_providers'] = Typembed_Resolver::providers();
$jump = Typembed_Player::render($baseline, $youtube, $custom);
assert_player(strpos($jump, '<iframe') === false && strpos($jump, 'href="' . $youtube . '"') !== false, 'Source mode skips iframe');
assert_player(strpos($jump, 'class="typembed-play-button smartideo-play-button"') !== false, 'Shared source play icon and legacy alias');
assert_player(strpos($jump, 'typembed-source-mode') !== false && strpos($jump, 'class="typembed-source-button"') !== false, 'Source call to action has its own layout');
assert_player(strpos($jump, 'Watch on the original site') !== false && strpos($jump, 'typembed-source-external') === false, 'Source action has a visible label and no trailing icon');
assert_player(strpos($jump, '&quot;source&quot; &lt;a&gt;') !== false && strpos($jump, 'Mobile tip') !== false, 'Source playback still shows enabled tips');
foreach (array(
    'https://open.spotify.com/track/0Lr4kGOYn9l83EjuK6cZFQ' => 'Spotify',
    'https://soundcloud.com/forss/flickermood' => 'SoundCloud',
    'https://music.apple.com/us/song/1474833784' => 'Apple Music',
    'https://music.163.com/#/song?id=347230' => 'NetEase Cloud Music',
    $music => 'QQ Music',
) as $url => $name) {
    $media = Typembed_Resolver::resolve($url, 'typecho');
    $audioJump = Typembed_Player::render($media, $url, $custom);
    assert_player(strpos($audioJump, 'typembed-source-mode typembed-music') !== false, 'Music uses the compact source card');
    assert_player(strpos($audioJump, '--typembed-width: 640px; --typembed-mobile-width: 93%;') !== false, 'Music source cards honor configured widths');
    assert_player(strpos($audioJump, '--typembed-height: 84px; --typembed-mobile-height: 76px;') !== false, 'Compact music source heights');
    assert_player(strpos($audioJump, '<strong>' . $name . '</strong><span>Listen on the original site') !== false, 'Music source names its destination and action');
    assert_player(strpos($audioJump, '<iframe') === false && strpos($audioJump, 'Mobile tip') !== false, 'Music source keeps tips and omits the iframe');
}
$twitch = 'https://www.twitch.tv/twitchdev';
$stream = Typembed_Resolver::resolve($twitch, 'typecho', $tc, 'https://example.test/');
$streamHtml = Typembed_Player::render($stream, $twitch, $tc);
assert_player(strpos($streamHtml, 'typembed-twitch') !== false && strpos($streamHtml, 'href="' . $twitch . '"') !== false, 'Twitch includes the responsive source fallback');
$custom['tips_status'] = '0';
assert_player(strpos(Typembed_Player::render($baseline, $youtube, $custom), 'class="typembed-tips tips"') === false, 'Disabled tips remain hidden in source mode');
$selected = Typembed_Settings::normalize(array('source_providers' => array('bilibili', '56', 'spotify', 'spotify', 'b23', array('youtube'))), 'typecho');
assert_player($selected['source_providers'] === array('bilibili', '56', 'spotify'), 'The source selection uses canonical provider IDs');
assert_player(strpos(Typembed_Player::render($baseline, $youtube, $selected), '<iframe') !== false, 'Unselected YouTube remains embedded');
$b23 = 'https://b23.tv/BV1xx411c7mD';
assert_player(strpos(Typembed_Player::render(Typembed_Resolver::resolve($b23, 'typecho'), $b23, $selected), 'href="' . $b23 . '"') !== false, 'Bilibili selection also covers its alias');
$bad = Typembed_Settings::normalize(array('layout' => 'fixed', 'width' => '640px;position:fixed'), 'typecho');
assert_player($bad['width'] === $tc['width'], 'Malformed inherited dimensions fall back safely');
$computed = Typembed_Settings::normalize(array('layout' => 'fixed', 'width' => 'calc(90vmax - 20px)', 'height' => 'auto'), 'typecho');
assert_player($computed['width'] === 'calc(90vmax - 20px)' && $computed['height'] === 'auto', 'CSS dimensions retain viewport units and automatic height');
$legacyFixed = Typembed_Settings::normalize(array('width' => '320px', 'height' => '200px', 'mobile_width' => '100%'), 'typecho');
$legacyFixedHtml = Typembed_Player::render($baseline, $youtube, $legacyFixed);
assert_player($legacyFixed['layout'] === 'fixed' && strpos($legacyFixedHtml, '--typembed-mobile-width: min(320px, 100%);') !== false, 'Legacy Typecho converts to fixed with the original mobile width cap');
assert_player(Typembed_Settings::normalize($legacyFixed, 'typecho') === $legacyFixed, 'Typecho migration is idempotent');
assert_player(strpos(Typembed_Player::render($baseline, $youtube, $oldTypecho), '--typembed-ratio: 640/360;') !== false, 'Previously responsive Typecho keeps its custom ratio');
$partialWordPress = Typembed_Settings::normalize(array('response' => '0', 'width' => '640px'), 'wordpress');
$legacyWordPressHtml = Typembed_Player::render($baseline, $youtube, $partialWordPress);
assert_player(strpos($legacyWordPressHtml, '--typembed-height: 500px; --typembed-mobile-height: 250px;') !== false, 'Missing legacy heights get canonical defaults');
assert_player(Typembed_Settings::normalize(array('layout' => 'legacy', 'response' => 1), 'wordpress')['layout'] === 'responsive', 'Previously saved transitional layout maps to responsive');
assert_player(array_keys($legacy) === array_keys(Typembed_Settings::fields()), 'Legacy input yields canonical keys only');
echo "Shared player: defaults, legacy keys, platform parameters and rendering passed\n";
