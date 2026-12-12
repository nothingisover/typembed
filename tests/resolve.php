<?php

$resolver = dirname(__DIR__) . '/src/Resolver.php';
if (!file_exists($resolver)) {
    fwrite(STDERR, "Shared resolver is missing\n");
    exit(1);
}
require $resolver;

function verify($condition, $description)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $description . "\n");
        exit(1);
    }
}

$cases = array(
    array('youtube', 'https://www.youtube.com/watch?v=A_ID-123', '/embed/A_ID-123'),
    array('youtube', 'https://youtu.be/A_ID-123?t=15', '/embed/A_ID-123'),
    array('bilibili', 'https://www.bilibili.com/video/av123', 'aid=123'),
    array('bilibili', 'https://www.bilibili.com/video/BV1xx411c7mD/index_2.html', 'bvid=BV1xx411c7mD'),
    array('bilibili', 'https://b23.tv/BV1xx411c7mD', 'bvid=BV1xx411c7mD'),
    array('bilibili', 'https://b23.tv/av123', 'aid=123'),
    array('dailymotion', 'https://www.dailymotion.com/video/x9abc', '/embed/video/x9abc'),
    array('douyin', 'https://www.douyin.com/video/1234', 'vid=1234'),
    array('douyin', 'https://www.douyin.com/discover?modal_id=1234', 'vid=1234'),
    array('youku', 'https://v.youku.com/v_show/id_XYz==.html', '/embed/XYz=='),
    array('youku', 'https://v.youku.com/v_show/id_XYz==', '/embed/XYz=='),
    array('youku', 'https://v.youku.com/v_show/id_0.html', '/embed/0'),
    array('youku', 'https://v.youku.com/video?vid=XYz==', '/embed/XYz=='),
    array('qq', 'https://v.qq.com/x/page/k0123.html', 'vid=k0123'),
    array('qq', 'https://v.qq.com/x/cover/test.html?from=share&vid=k0123', 'vid=k0123'),
    array('qq', 'https://v.qq.com/x/cover/test.html?vid=0', 'vid=0'),
    array('sohu', 'https://my.tv.sohu.com/us/12/34.shtml', '#34_'),
    array('sohu', 'https://my.tv.sohu.com/pl/12/34.shtml', '#34_'),
    array('acfun', 'https://www.acfun.cn/v/ac1234', '/player/ac1234'),
    array('acfun', 'https://www.acfun.tv/v/ac1234', '/player/ac1234'),
    array('56', 'https://www.56.com/u12/v_abc.html', '/iframe/abc'),
    array('56', 'https://56.com/u12/play_album-aid-123_vid-abc.html', '/iframe/abc'),
    array('56', 'https://56.com/u12/play_album-aid-123_vid-0.html', '/iframe/0'),
    array('music163', 'https://music.163.com/#/song?id=1234', 'id=1234'),
    array('music163', 'https://music.163.com/song/1234', 'id=1234'),
    array('music163', 'https://music.163.com/song?id=1234', 'id=1234'),
    array('musicqq', 'https://y.qq.com/n/ryqq/songDetail/1234', 'songid=1234'),
    array('musicqq', 'https://y.qq.com/n/yqq/song/1234.html', 'songid=1234'),
    array('spotify', 'https://open.spotify.com/track/0Lr4kGOYn9l83EjuK6cZFQ?si=shared', 'https://open.spotify.com/embed/track/0Lr4kGOYn9l83EjuK6cZFQ'),
    array('spotify', 'https://open.spotify.com/intl-pt-br/album/0Lr4kGOYn9l83EjuK6cZFQ/', '/embed/album/0Lr4kGOYn9l83EjuK6cZFQ'),
    array('spotify', 'https://open.spotify.com/playlist/0Lr4kGOYn9l83EjuK6cZFQ', '/embed/playlist/0Lr4kGOYn9l83EjuK6cZFQ'),
    array('spotify', 'https://open.spotify.com/artist/0Lr4kGOYn9l83EjuK6cZFQ', '/embed/artist/0Lr4kGOYn9l83EjuK6cZFQ'),
    array('spotify', 'https://open.spotify.com/embed/episode/7makk4oTQel546B0PZlDM5?utm_source=generator', '/embed/episode/7makk4oTQel546B0PZlDM5'),
    array('spotify', 'https://open.spotify.com/show/0Lr4kGOYn9l83EjuK6cZFQ', '/embed/show/0Lr4kGOYn9l83EjuK6cZFQ'),
    array('vimeo', 'https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871'),
    array('vimeo', 'https://vimeo.com/76979871/abc123?share=copy', '/video/76979871?h=abc123'),
    array('vimeo', 'https://player.vimeo.com/video/76979871?autoplay=1&h=abc123', '/video/76979871?h=abc123'),
    array('soundcloud', 'https://soundcloud.com/forss/flickermood?utm_source=share', 'url=https%3A%2F%2Fsoundcloud.com%2Fforss%2Fflickermood&auto_play=false'),
    array('soundcloud', 'https://m.soundcloud.com/forss/sets/example', 'url=https%3A%2F%2Fsoundcloud.com%2Fforss%2Fsets%2Fexample'),
    array('applemusic', 'https://music.apple.com/us/album/abc/123?uo=4&i=456', 'https://embed.music.apple.com/us/album/abc/123?i=456'),
    array('applemusic', 'https://embed.music.apple.com/hk/song/title/456', 'https://embed.music.apple.com/hk/song/title/456'),
    array('applemusic', 'https://music.apple.com/us/playlist/abc/pl.a123', 'https://embed.music.apple.com/us/playlist/abc/pl.a123'),
    array('tiktok', 'https://www.tiktok.com/@scout2015/video/6718335390845095173', 'https://www.tiktok.com/player/v1/6718335390845095173?autoplay=0'),
    array('tiktok', 'https://www.tiktok.com/@demo/photo/6718335390845095173', '/player/v1/6718335390845095173?autoplay=0'),
    array('tiktok', 'https://www.tiktok.com/player/v1/6718335390845095173', '/player/v1/6718335390845095173?autoplay=0'),
    array('twitch', 'https://www.twitch.tv/twitchdev', '?channel=twitchdev&parent=example.test&autoplay=false'),
    array('twitch', 'https://www.twitch.tv/videos/40464143', '?video=v40464143&parent=example.test&autoplay=false'),
    array('twitch', 'https://www.twitch.tv/twitchdev/clip/Slug-Ab123', 'https://clips.twitch.tv/embed?clip=Slug-Ab123&parent=example.test&autoplay=false'),
    array('twitch', 'https://clips.twitch.tv/Slug-Ab123', 'https://clips.twitch.tv/embed?clip=Slug-Ab123&parent=example.test&autoplay=false'),
);

$site = 'https://example.test:8443/blog/';
foreach (array('typecho', 'wordpress') as $platform) {
    foreach ($cases as $case) {
        list($provider, $url, $fragment) = $case;
        $result = Typembed_Resolver::resolve($url, $platform, array(), $site);
        verify($result !== null, "$platform handles $url");
        verify($result['provider'] === $provider, "$platform provider for $url");
        $type = in_array($provider, array('music163', 'musicqq', 'spotify', 'soundcloud', 'applemusic'), true) ? 'music' : 'video';
        verify($result['media_type'] === $type, "$platform media type for $url");
        verify(strpos($result['embed_url'], $fragment) !== false, "$platform player URL for $url");
        verify($result === Typembed_Resolver::resolve($url, 'typecho', array(), $site), "Unified player URL for $url");
    }

    foreach (array(
        'https://www.youtube.com/watch',
        'https://www.youtube.com.evil.test/watch?v=123',
        'https://www.youtube.com@evil.test/watch?v=123',
        'http://evil.test/?url=https://www.youtube.com/watch?v=123',
        'https://music.163.com/song',
        'https://b23.tv/Short1',
        'https://www.bilibili.com/video/av',
        'https://www.bilibili.com/video/av123xyz',
        'https://spotify.link/example',
        'https://open.spotify.com.evil.test/track/0Lr4kGOYn9l83EjuK6cZFQ',
        'https://open.spotify.com/track/not-a-spotify-id',
        'https://open.spotify.com/track/0Lr4kGOYn9l83EjuK6cZFQ/extra',
        'https://open.spotify.com/user/0Lr4kGOYn9l83EjuK6cZFQ',
        'https://vimeo.com/example/76979871',
        'https://soundcloud.com/discover/sets',
        'https://soundcloud.com/forss',
        'https://music.apple.com/us/artist/abc/123',
        'https://music.apple.com/us/album/abc/pl.example',
        'https://vm.tiktok.com/example/',
        'https://www.twitch.tv/directory',
    ) as $url) {
        verify(Typembed_Resolver::resolve($url, $platform, array(), $site) === null, "$platform declines $url");
    }
}
verify(Typembed_Resolver::resolve('https://www.twitch.tv/twitchdev', 'typecho') === null, 'Twitch requires a site host');

$url = 'https://www.bilibili.com/video/BV1xx411c7mD/index_2.html';
verify(strpos(Typembed_Resolver::resolve($url, 'typecho')['embed_url'], 'page=2&autoplay=0') !== false, 'Typecho shares Bilibili page and autoplay rules');
verify(strpos(Typembed_Resolver::resolve($url, 'wordpress')['embed_url'], 'page=2') !== false, 'WordPress preserves legacy Bilibili page');
verify(Typembed_Resolver::resolve('https://youtu.be/A_ID-123', 'wordpress', array('youtube_nocookie' => 1))['embed_url'] === 'https://www.youtube-nocookie.com/embed/A_ID-123', 'WordPress YouTube privacy mode');
printf("Resolver: %d URL cases in both CMS modes, fallback and player defaults passed\n", count($cases));
