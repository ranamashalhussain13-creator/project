<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class TikTokAnalyticsService
{
    /**
     * Public TikTok data only. No credentials, signed API or private analytics.
     * Missing technical fields are deliberately returned as null.
     */
    public function video(string $videoUrl, string $videoId, TikTokVideoStatsService $counter): array
    {
        return Cache::remember('mashal:video-analyzer:v8:'.$videoId, now()->addMinutes(3), function () use ($videoUrl, $videoId, $counter) {
            // Use the public page first. Third-party metadata is always labeled
            // and used only when the official public page lacks fields.
            $state = $this->publicPage($videoUrl);
            $item = null;
            if (is_array($state)) {
                $scope = $state['__DEFAULT_SCOPE__'] ?? [];
                $item = $scope['webapp.video-detail']['itemInfo']['itemStruct']
                    ?? $scope['webapp.video-detail']['item_info']['item_struct']
                    ?? $state['ItemModule'][$videoId] ?? null;
                if (!is_array($item) || (string) ($item['id'] ?? '') !== $videoId) {
                    $item = $this->findVideo($state, $videoId);
                }
            }

            $mirror = $this->mirrorVideoDetails($videoUrl, $videoId);

            if (!is_array($item) && $mirror === []) {
                $browser = $this->browserData('video', $videoUrl, $videoId);
                if (is_array($browser['item'] ?? null)) {
                    $item = $browser['item'];
                }
            }

            $embed = $this->oembed($videoUrl);
            $stats = is_array($item) ? ($item['stats'] ?? $item['statsV2'] ?? []) : [];
            $stats = is_array($stats) ? $stats : [];
            if ($stats === []) {
                try {
                    $extra = $counter->getSupplementalTikTokStats($videoUrl, $videoId);
                    $stats = [
                        'playCount' => $extra['views'] ?? null,
                        'diggCount' => $extra['likes'] ?? null,
                        'commentCount' => $extra['comments'] ?? null,
                        'shareCount' => $extra['shares'] ?? null,
                    ];
                } catch (Throwable $e) {
                    // An absent public response is not zero views.
                }
            }

            $technical = is_array($item['video'] ?? null) ? $item['video'] : [];
            $bitrateInfo = $technical['bitrateInfo'][0] ?? [];
            $bitrateInfo = is_array($bitrateInfo) ? $bitrateInfo : [];
            $width = $this->number($technical['width'] ?? $mirror['width'] ?? null);
            $height = $this->number($technical['height'] ?? $mirror['height'] ?? null);
            $fpsOfficial = $this->frameRate($technical['fps'] ?? $technical['frameRate'] ?? null);
            $fps = $fpsOfficial ?? $this->frameRate($mirror['fps'] ?? null);
            $bitrate = $this->number($bitrateInfo['Bitrate'] ?? $bitrateInfo['bitrate'] ?? $mirror['bitrate'] ?? null);
            $size = $this->number($technical['size'] ?? $mirror['file_size'] ?? null);
            $codec = $this->normalizeCodec($technical['codecType'] ?? $technical['codec'] ?? $mirror['codec'] ?? null);

            // FPS is often absent from TikTok's JSON. When a public CDN
            // video is available, ffprobe can read the actual video-stream
            // header without downloading or transcoding the full MP4.
            $publicMedia = $this->publicVideoAddress($technical['playAddr'] ?? null)
                ?? $this->publicVideoAddress($technical['playAddrH264'] ?? null)
                ?? $this->safeMediaUrl($mirror['hdplay'] ?? null)
                ?? $this->safeMediaUrl($mirror['play'] ?? null);
            $alternateMedia = $this->publicVideoAddress($technical['downloadAddr'] ?? null)
                ?? $this->safeMediaUrl($mirror['hdplay'] ?? null)
                ?? $this->safeMediaUrl($mirror['play'] ?? null);
            $fpsSource = $fpsOfficial !== null
                ? 'TikTok openbare videometadata'
                : ($fps !== null ? 'TikWM onafhankelijke metadata' : null);

            // The public TikTok "video.width" describes one rendering, not
            // necessarily the highest playable version. Probe actual media
            // candidates (HD first) and keep all specs from the SAME rendition.
            $stream = $this->probePublicStreams($technical, $mirror);
            $probe = [];
            $specSource = isset($technical['width'])
                ? 'TikTok publieke metadata · standaardvariant'
                : 'TikWM publieke metadata · standaardvariant';
            if ($stream !== []) {
                $width = $this->number($stream['width'] ?? null) ?? $width;
                $height = $this->number($stream['height'] ?? null) ?? $height;
                $streamRate = $this->frameRate($stream['fps'] ?? null);
                // FPS of the standard rendition must not be attributed to
                // a different HD rendition if that stream omits framerate.
                $fps = $streamRate;
                $fpsSource = $streamRate !== null ? $stream['source'] : null;
                // Do not mix the bitrate/size of a 576P variant into 720P.
                $bitrate = $this->number($stream['bitrate'] ?? null);
                $size = $this->number($stream['file_size'] ?? null);
                $codec = $this->normalizeCodec($stream['codec'] ?? null) ?? $codec;
                $specSource = (string) $stream['source'];
            }

            // Legacy extractor remains an optional fallback for missing fields.
            if ($stream === [] && $publicMedia === null && $alternateMedia === null && ($fps === null || $width === null || $height === null)) {
                $probe = $this->metadataProbe($videoUrl, $videoId, $publicMedia, $alternateMedia);
                $width ??= $this->number($probe['width'] ?? null);
                $height ??= $this->number($probe['height'] ?? null);
                if ($fps === null) {
                    $fps = $this->frameRate($probe['fps'] ?? null);
                    if ($fps !== null) {
                        $fpsSource = $probe['source'] ?? 'Publieke videometadata';
                    }
                }
                $bitrate ??= $this->number($probe['bitrate'] ?? null);
                $size ??= $this->number($probe['file_size'] ?? null);
                $codec ??= $this->normalizeCodec($probe['codec'] ?? null);
            }

            if (!is_array($item) && $embed === null && $mirror === [] && ($probe['success'] ?? false) !== true && $this->numbers($stats) === 0) {
                throw new RuntimeException(__('TikTok kon deze openbare video niet laden. Controleer de link en probeer het opnieuw.'));
            }

            $postRegion = $this->postRegion($item);
            $region = $postRegion ?? ($mirror['region'] ?? null);
            $regionSource = $postRegion !== null
                ? 'Officiële openbare TikTok-postmetadata'
                : ($region !== null ? 'Onafhankelijke publieke videobron' : null);
            $regionName = $this->regionName($region);
            $regionFlag = $this->regionFlag($region);

            $author = $item['author'] ?? null;
            $mirrorAuthor = $mirror['author'] ?? [];
            $username = (is_array($author) ? ($author['uniqueId'] ?? $author['unique_id'] ?? null) : $author)
                ?? (is_array($mirrorAuthor) ? ($mirrorAuthor['unique_id'] ?? $mirrorAuthor['uniqueId'] ?? null) : null)
                ?? ($probe['author'] ?? null);
            $nickname = (is_array($author) ? ($author['nickname'] ?? null) : null)
                ?? (is_array($mirrorAuthor) ? ($mirrorAuthor['nickname'] ?? null) : null)
                ?? ($embed['author_name'] ?? null) ?? $username;

            $caption = $item['desc'] ?? ($mirror['title'] ?? null)
                ?? ($probe['description'] ?? null) ?? ($embed['title'] ?? null);
            $caption = is_string($caption) ? trim($caption) : '';
            preg_match_all('/#[\p{L}\p{N}_.]+/u', $caption, $matches);
            $hashtags = array_values(array_unique(array_slice($matches[0] ?? [], 0, 16)));
            $publishedAt = $this->number($item['createTime'] ?? $item['create_time'] ?? $mirror['published_at'] ?? $probe['published_at'] ?? null);
            $estimatedDate = false;
            if ($publishedAt === null && preg_match('/^[0-9]{15,22}$/', $videoId)) {
                $publishedAt = intdiv((int) $videoId, 4294967296);
                $estimatedDate = true;
            }
            $published = $publishedAt !== null && $publishedAt > 1577836800 && $publishedAt <= time() + 86400
                ? CarbonImmutable::createFromTimestampUTC($publishedAt)->setTimezone('Europe/Amsterdam')->format('d-m-Y H:i')
                : null;

            $views = $this->number($stats['playCount'] ?? $stats['viewCount'] ?? $mirror['views'] ?? null);
            $likes = $this->number($stats['diggCount'] ?? $stats['likeCount'] ?? $mirror['likes'] ?? null);
            $comments = $this->number($stats['commentCount'] ?? $mirror['comments'] ?? null);
            $shares = $this->number($stats['shareCount'] ?? $mirror['shares'] ?? null);
            $duration = $this->number($technical['duration'] ?? $item['videoDuration'] ?? $mirror['duration'] ?? $probe['duration'] ?? null);

            // External mirrors and downloadable media are not independent proof
            // that TikTok itself currently exposes the post to the public.
            // Likewise, a publicly accessible post may still be ineligible
            // for the For You feed; TikTok only reports that to its owner.
            $privateItem = (bool) ($item['privateItem'] ?? $item['status']['privateItem'] ?? false);
            $officialPageAvailable = is_array($item) && ! $privateItem;
            $officialEmbedAvailable = is_array($embed);
            $officialPublic = $officialPageAvailable || $officialEmbedAvailable;
            $otherPublicData = $mirror !== [] || $stream !== [] || ($probe['success'] ?? false) === true;
            $videoAvailable = $officialPublic || $otherPublicData;
            $visibilitySource = $officialPageAvailable
                ? 'TikTok openbare videopagina'
                : ($officialEmbedAvailable
                    ? 'TikTok officiële embed'
                    : ($otherPublicData ? 'Externe videobron (niet door TikTok bevestigd)' : 'Geen bevestigde openbare bron'));
            $visibilityDescription = $officialPublic
                ? 'TikTok heeft openbare videogegevens geleverd. Daarmee is openbare bereikbaarheid bevestigd.'
                : ($otherPublicData
                    ? 'Er zijn videogegevens via een externe bron gevonden, maar de huidige openbare bereikbaarheid bij TikTok kon niet worden bevestigd.'
                    : 'TikTok heeft geen controleerbare openbare videogegevens geleverd. Dat is op zichzelf geen bewijs voor een blokkade.');
            $quality = $width && $height ? min($width, $height) : null;
            $download = $this->safeMediaUrl($stream['url'] ?? null)
                ?? $this->safeMediaUrl($mirror['hdplay'] ?? null)
                ?? $this->safeMediaUrl($probe['direct_url'] ?? null)
                ?? $this->safeMediaUrl($mirror['play'] ?? null);

            return [
                'video_id' => $videoId,
                'video_url' => $videoUrl,
                'author' => is_string($username) ? ltrim($username, '@') : null,
                'nickname' => is_string($nickname) ? $nickname : null,
                'title' => $caption,
                'hashtags' => $hashtags,
                'published_at' => $published,
                'published_estimated' => $estimatedDate,
                'thumbnail' => $technical['cover'] ?? $technical['originCover']
                    ?? ($mirror['cover'] ?? null) ?? ($embed['thumbnail_url'] ?? null),
                'views' => $views,
                'likes' => $likes,
                'comments' => $comments,
                'shares' => $shares,
                'engagement' => $views > 0 && $likes !== null && $comments !== null && $shares !== null
                    ? round(100 * ($likes + $comments + $shares) / $views, 2) : null,
                'resolution' => $width && $height ? $width.' × '.$height : null,
                'quality' => $quality !== null ? $quality.'P' : null,
                'fps' => $fps,
                'fps_source' => $fpsSource,
                'technical_source' => $specSource,
                'video_version' => $stream !== [] ? 'Gemeten videoversie' : 'Openbare standaardvariant',
                'fps_status' => $fps === null ? 'niet uit openbare mediabron te bepalen'
                    : (str_contains((string) $fpsSource, 'ffprobe') ? 'gemeten' : 'uit metadata'),
                'duration' => $duration,
                'bitrate' => $bitrate,
                'codec' => $codec,
                'engine' => match ($codec) {
                    'H.264' => 'Standard',
                    'H.265 / HEVC' => 'HEVC',
                    'AV1' => 'AV1',
                    default => null,
                },
                'file_size' => $size,
                'region' => $region,
                'region_name' => $regionName,
                'region_flag' => $regionFlag,
                'region_source' => $regionSource,
                'public_visibility' => $officialPublic ? 'Public' : 'Onbekend',
                'public_visibility_label' => $officialPublic
                    ? 'Openbaar bevestigd ✓'
                    : ($otherPublicData ? 'Alleen externe gegevens' : 'Niet bevestigd'),
                'public_visibility_detail' => $visibilityDescription,
                'public_visibility_source' => $visibilitySource,
                'download_url' => $download,
                'download_quality' => $quality,
                'availability' => $officialPublic ? 'Door TikTok openbaar bevestigd'
                    : ($otherPublicData ? 'Gegevens gevonden via externe bron' : 'Beperkte openbare gegevens'),
                'checked_at' => now()->format('d-m-Y H:i'),
            ];
        });
    }


    /**
     * Public creator intelligence assembled from TikTok's public profile page.
     * Missing fields stay null; this endpoint never fabricates private analytics.
     */
    public function profile(string $username, TikTokVideoStatsService $counter): array
    {
        $username = ltrim(trim($username), '@');
        if (!preg_match('/^[A-Za-z0-9._]{1,24}$/', $username)) {
            throw new RuntimeException('Ongeldige TikTok-gebruikersnaam.');
        }

        $cacheKey = 'mashal:profile-intelligence:v4:'.strtolower($username);
        $result = Cache::remember($cacheKey, now()->addMinutes(3), function () use ($username, $counter) {
            $state = $this->publicPage('https://www.tiktok.com/@'.rawurlencode($username).'?lang=en') ?? [];
            $scope = $state['__DEFAULT_SCOPE__'] ?? [];
            $detail = $scope['webapp.user-detail'] ?? $scope['webapp.user-detail'] ?? [];
            $userInfo = $detail['userInfo'] ?? $detail['user_info'] ?? [];
            $user = is_array($userInfo['user'] ?? null) ? $userInfo['user'] : [];
            $profileStats = is_array($userInfo['stats'] ?? null) ? $userInfo['stats'] : [];

            if ($user === []) {
                $stack = [$state];
                $visited = 0;
                while ($stack !== [] && ++$visited < 12000) {
                    $node = array_pop($stack);
                    if (!is_array($node)) continue;
                    if (is_array($node['user'] ?? null) && is_array($node['stats'] ?? null)) {
                        $candidate = $node['user'];
                        $candidateName = (string) ($candidate['uniqueId'] ?? $candidate['unique_id'] ?? '');
                        if ($candidateName !== '' && strcasecmp($candidateName, $username) === 0) {
                            $user = $candidate;
                            $profileStats = $node['stats'];
                            break;
                        }
                    }
                    foreach ($node as $child) if (is_array($child)) $stack[] = $child;
                }
            }

            $posts = [];
            // TikTok changes the public feed envelope and field casing
            // periodically. Normalize known public item schemas in one place.
            $stack = array_merge([$state], $this->publicPostPages($state));
            $visited = 0;
            while ($stack !== [] && ++$visited < 30000 && count($posts) < 60) {
                $node = array_pop($stack);
                if (!is_array($node)) continue;

                $id = (string) ($node['id'] ?? $node['itemId'] ?? $node['item_id']
                    ?? $node['aweme_id'] ?? $node['video_id'] ?? '');
                $postStats = $node['stats'] ?? $node['statsV2'] ?? $node['stats_v2']
                    ?? $node['statistics'] ?? null;
                if (preg_match('/^[0-9]{15,22}$/', $id) && is_array($postStats)) {
                    $author = $node['author'] ?? $node['authorInfo'] ?? $node['author_info'] ?? [];
                    $authorName = is_array($author)
                        ? ($author['uniqueId'] ?? $author['unique_id'] ?? $author['username'] ?? '')
                        : $author;
                    if ($authorName === '' || strcasecmp(ltrim((string) $authorName, '@'), $username) === 0) {
                        $views = $this->number($postStats['playCount'] ?? $postStats['play_count']
                            ?? $postStats['viewCount'] ?? $postStats['view_count'] ?? null);
                        $likes = $this->number($postStats['diggCount'] ?? $postStats['digg_count']
                            ?? $postStats['likeCount'] ?? $postStats['like_count'] ?? null);
                        $comments = $this->number($postStats['commentCount'] ?? $postStats['comment_count'] ?? null);
                        $shares = $this->number($postStats['shareCount'] ?? $postStats['share_count'] ?? null);
                        $published = $this->number($node['createTime'] ?? $node['create_time']
                            ?? $node['created_at'] ?? null);
                        if ($published === null) $published = intdiv((int) $id, 4294967296);

                        $video = is_array($node['video'] ?? null) ? $node['video'] : [];
                        $caption = trim((string) ($node['desc'] ?? $node['description'] ?? $node['title'] ?? ''));
                        $cover = $video['cover'] ?? $video['originCover'] ?? $video['dynamicCover']
                            ?? $video['origin_cover'] ?? $node['cover'] ?? null;
                        if (is_array($cover)) {
                            $cover = $cover['urlList'][0] ?? $cover['url_list'][0] ?? $cover['url'] ?? null;
                        }
                        preg_match_all('/#[\\p{L}\\p{N}_.]+/u', $caption, $matches);

                        if ($views !== null || $likes !== null || $comments !== null || $shares !== null) {
                            $posts[$id] = [
                                'id' => $id,
                                'url' => 'https://www.tiktok.com/@'.rawurlencode($username).'/video/'.$id,
                                'caption' => $caption,
                                'thumbnail' => is_string($cover) ? $cover : null,
                                'views' => $views,
                                'likes' => $likes,
                                'comments' => $comments,
                                'shares' => $shares,
                                'published_at' => $published,
                                'hashtags' => array_values(array_unique($matches[0] ?? [])),
                                'engagement_rate' => $views && $views > 0 && $likes !== null && $comments !== null && $shares !== null
                                    ? round((($likes + $comments + $shares) / $views) * 100, 2) : null,
                                'source' => 'TikTok openbare videofeed',
                            ];
                        }
                    }
                }
                foreach ($node as $child) if (is_array($child)) $stack[] = $child;
            }

            // Reuse the same Chromium-based public TikTok observer already used
            // by Best Upload Times. It captures the actual item_list response,
            // including captions and engagement counters when TikTok exposes them.
            if (count($posts) < 20) {
                $browser = $this->browserData('posts', $username);
                foreach ($browser['posts'] ?? [] as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $id = (string) ($row['id'] ?? '');
                    if (!preg_match('/^[0-9]{15,22}$/', $id) || isset($posts[$id])) {
                        continue;
                    }
                    $views = $this->number($row['views'] ?? null);
                    $likes = $this->number($row['likes'] ?? null);
                    $comments = $this->number($row['comments'] ?? null);
                    $shares = $this->number($row['shares'] ?? null);
                    $published = $this->number($row['published_at'] ?? null);
                    $caption = trim((string) ($row['caption'] ?? ''));
                    preg_match_all('/#[\\p{L}\\p{N}_.]+/u', $caption, $tagMatches);
                    if ($views === null && $likes === null && $comments === null && $shares === null) {
                        continue;
                    }
                    $posts[$id] = [
                        'id' => $id,
                        'url' => 'https://www.tiktok.com/@'.rawurlencode($username).'/video/'.$id,
                        'caption' => $caption,
                        'thumbnail' => $row['thumbnail'] ?? null,
                        'views' => $views,
                        'likes' => $likes,
                        'comments' => $comments,
                        'shares' => $shares,
                        'published_at' => $published,
                        'hashtags' => array_values(array_unique($tagMatches[0] ?? [])),
                        'engagement_rate' => $views > 0 && $likes !== null && $comments !== null && $shares !== null
                            ? round((($likes + $comments + $shares) / $views) * 100, 2) : null,
                        'source' => 'TikTok openbare browserfeed',
                    ];
                }
            }

            // TikTok's server-rendered profile page frequently omits the post feed.
            // Supplement it with the read-only public TikWM profile feed, then
            // normalize the same public post fields used by the dashboard.
            if (count($posts) < 30) {
                foreach ($this->mirrorUserPosts($username) as $mirrorPost) {
                    $id = (string) ($mirrorPost['id'] ?? '');
                    if (!preg_match('/^[0-9]{15,22}$/', $id) || isset($posts[$id])) {
                        continue;
                    }
                    $caption = trim((string) ($mirrorPost['caption'] ?? ''));
                    preg_match_all('/#[\\p{L}\\p{N}_.]+/u', $caption, $tagMatches);
                    $views = $this->number($mirrorPost['views'] ?? null);
                    $likes = $this->number($mirrorPost['likes'] ?? null);
                    $comments = $this->number($mirrorPost['comments'] ?? null);
                    $shares = $this->number($mirrorPost['shares'] ?? null);
                    if ($views === null && $likes === null && $comments === null && $shares === null) {
                        continue;
                    }
                    $posts[$id] = [
                        'id' => $id,
                        'url' => 'https://www.tiktok.com/@'.rawurlencode($username).'/video/'.$id,
                        'caption' => $caption,
                        'thumbnail' => $mirrorPost['thumbnail'] ?? null,
                        'views' => $views,
                        'likes' => $likes,
                        'comments' => $comments,
                        'shares' => $shares,
                        'published_at' => $this->number($mirrorPost['published_at'] ?? null),
                        'hashtags' => array_values(array_unique($tagMatches[0] ?? [])),
                        'engagement_rate' => $views > 0 && $likes !== null && $comments !== null && $shares !== null
                            ? round((($likes + $comments + $shares) / $views) * 100, 2) : null,
                        'source' => 'TikWM publieke videofeed',
                    ];
                }
            }

            // Countik public report fallback: collect the visible aggregate report and individual public posts.
            $countikAnalytics = [];
            if (count($posts) < 20) {
                $countik = $this->browserData('countik', $username);
                $countikAnalytics = is_array($countik['analytics'] ?? null) ? $countik['analytics'] : [];
                foreach ($countik['posts'] ?? [] as $row) {
                    if (!is_array($row)) continue;
                    $id = (string) ($row['id'] ?? '');
                    if (!preg_match('/^[0-9]{15,22}$/', $id) || isset($posts[$id])) continue;
                    $views = $this->number($row['views'] ?? null);
                    $likes = $this->number($row['likes'] ?? null);
                    $comments = $this->number($row['comments'] ?? null);
                    $shares = $this->number($row['shares'] ?? null);
                    if ($views === null && $likes === null && $comments === null && $shares === null
                        && ($row['saves'] ?? null) === null && ($row['downloads'] ?? null) === null
                        && ($row['engagement_rate'] ?? null) === null) continue;
                    $caption = trim((string) ($row['caption'] ?? ''));
                    preg_match_all('/#[\p{L}\p{N}_.]+/u', $caption, $tagMatches);
                    $published = $this->number($row['published_at'] ?? null);
                    if ($published === null) $published = intdiv((int) $id, 4294967296);
                    $posts[$id] = [
                        'id' => $id,
                        'url' => 'https://www.tiktok.com/@'.rawurlencode($username).'/video/'.$id,
                        'caption' => $caption,
                        'thumbnail' => $row['thumbnail'] ?? null,
                        'views' => $views, 'likes' => $likes, 'comments' => $comments, 'shares' => $shares,
                        'saves' => $this->number($row['saves'] ?? null),
                        'downloads' => $this->number($row['downloads'] ?? null),
                        'published_at' => $published,
                        'thumbnail' => $row['thumbnail'] ?? null,
                        'video' => $row['video'] ?? null,
                        'hashtags' => array_values(array_unique($tagMatches[0] ?? [])),
                        'engagement_rate' => $this->number($row['engagement_rate'] ?? null) !== null
                            ? (float) $row['engagement_rate']
                            : ($views > 0 && $likes !== null && $comments !== null && $shares !== null
                                ? round((($likes + $comments + $shares) / $views) * 100, 2) : null),
                        'source' => 'Countik openbare analytics-pagina',
                    ];
                }
            }

            // Final public-only fallback: reuse the yt-dlp profile extractor already
            // used by Best Upload Times. Unlike the browser-only path, this can
            // still return video IDs and view counts when TikTok omits item_list.
            if (count($posts) < 20) {
                foreach ($this->ytDlpUserPosts($username) as $entry) {
                    if (!is_array($entry)) continue;
                    $id = (string) ($entry['id'] ?? '');
                    if (!preg_match('/^[0-9]{15,22}$/', $id) || isset($posts[$id])) continue;
                    $views = $this->number($entry['views'] ?? null);
                    $likes = $this->number($entry['likes'] ?? null);
                    $comments = $this->number($entry['comments'] ?? null);
                    $shares = $this->number($entry['shares'] ?? null);
                    $published = $this->number($entry['published_at'] ?? null);
                    $caption = trim((string) ($entry['caption'] ?? ''));
                    if ($views === null && $likes === null && $comments === null && $shares === null) continue;
                    preg_match_all('/#[\\p{L}\\p{N}_.]+/u', $caption, $tagMatches);
                    $posts[$id] = [
                        'id' => $id,
                        'url' => 'https://www.tiktok.com/@'.rawurlencode($username).'/video/'.$id,
                        'caption' => $caption,
                        'thumbnail' => $entry['thumbnail'] ?? null,
                        'views' => $views,
                        'likes' => $likes,
                        'comments' => $comments,
                        'shares' => $shares,
                        'published_at' => $published,
                        'hashtags' => array_values(array_unique($tagMatches[0] ?? [])),
                        'engagement_rate' => $views > 0 && $likes !== null && $comments !== null && $shares !== null
                            ? round((($likes + $comments + $shares) / $views) * 100, 2) : null,
                        'source' => 'yt-dlp openbare videofeed',
                    ];
                }
            }

            $posts = array_values($posts);
            usort($posts, fn ($left, $right) => ($right['published_at'] ?? 0) <=> ($left['published_at'] ?? 0));            $posts = array_values($posts);
            usort($posts, fn ($left, $right) => ($right['published_at'] ?? 0) <=> ($left['published_at'] ?? 0));
            $posts = array_slice($posts, 0, 20);

            // Countik-style mention analysis is derived only from captions
            // actually returned by the public post sources.
            $mentionCounts = [];
            foreach ($posts as &$post) {
                preg_match_all('/(?<![A-Za-z0-9._])@([A-Za-z0-9._]{2,24})/u', (string) ($post['caption'] ?? ''), $mentionMatches);
                $post['mentions'] = array_values(array_unique(array_map(
                    fn ($name) => '@'.ltrim($name, '@'),
                    $mentionMatches[1] ?? []
                )));
                foreach ($post['mentions'] as $mention) {
                    $mentionCounts[$mention] = ($mentionCounts[$mention] ?? 0) + 1;
                }
            }
            unset($post);
            arsort($mentionCounts);

            $profileCounters = [];
            try { $profileCounters = $counter->getLiveFollowerCardStats($username); } catch (Throwable $e) { /* public fallback unavailable */ }
            $followers = $this->number($profileStats['followerCount'] ?? $profileCounters['followers'] ?? null);
            $totalLikes = $this->number($profileStats['heartCount'] ?? $profileStats['heart'] ?? $profileCounters['likes'] ?? null);
            $following = $this->number($profileStats['followingCount'] ?? $profileCounters['following'] ?? null);
            $videoCount = $this->number($profileStats['videoCount'] ?? $profileCounters['videos'] ?? null);

            $totals = ['views' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0];
            $counts = ['views' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0];
            $tagCounts = [];
            foreach ($posts as $post) {
                foreach ($totals as $key => $unused) {
                    if ($post[$key] !== null) { $totals[$key] += $post[$key]; $counts[$key]++; }
                }
                foreach ($post['hashtags'] as $tag) $tagCounts[$tag] = ($tagCounts[$tag] ?? 0) + 1;
            }
            arsort($tagCounts);
            $averages = [];
            foreach ($totals as $key => $sum) $averages[$key] = $counts[$key] ? (int) round($sum / $counts[$key]) : null;
            $engagement = $totals['views'] > 0 && $counts['likes'] && $counts['comments'] && $counts['shares']
                ? round((($totals['likes'] + $totals['comments'] + $totals['shares']) / $totals['views']) * 100, 2) : null;
            $rate = function (string $key) use ($totals, $counts): ?float {
                return $totals['views'] > 0 && $counts[$key] ? round(($totals[$key] / $totals['views']) * 100, 2) : null;
            };
            $lastTen = array_slice($posts, 0, 10);
            $lastTenRates = array_values(array_filter(array_column($lastTen, 'engagement_rate'), fn ($value) => $value !== null));
            $averageLastTenEngagement = count($lastTenRates)
                ? round(array_sum($lastTenRates) / count($lastTenRates), 2)
                : null;
            // Illustrative sponsored-post range only: a transparent $10-$30
            // CPM assumption applied to observed average views, not actual income.
            // Countik's rendered report is the reference fallback for aggregate cards.
            // Use it only when the corresponding TikTok-derived value is missing.
            $countikProfile = is_array($countikAnalytics['profile'] ?? null) ? $countikAnalytics['profile'] : [];
            $followers ??= $this->number($countikProfile['followers'] ?? null);
            $totalLikes ??= $this->number($countikProfile['likes'] ?? null);
            $following ??= $this->number($countikProfile['following'] ?? null);
            $videoCount ??= $this->number($countikProfile['videos'] ?? null);

            $countikAverages = is_array($countikAnalytics['averages'] ?? null) ? $countikAnalytics['averages'] : [];
            foreach (['views', 'likes', 'comments', 'shares'] as $key) {
                $averages[$key] ??= $this->number($countikAverages[$key] ?? null);
            }
            $countikRates = is_array($countikAnalytics['rates'] ?? null) ? $countikAnalytics['rates'] : [];
            $engagement ??= isset($countikRates['overall']) ? (float) $countikRates['overall'] : null;
            $averageLastTenEngagement ??= isset($countikAnalytics['average_engagement_last_10'])
                ? (float) $countikAnalytics['average_engagement_last_10'] : null;
            if ($tagCounts === [] && is_array($countikAnalytics['hashtags'] ?? null)) {
                foreach ($countikAnalytics['hashtags'] as $tag) {
                    if (is_array($tag) && isset($tag['tag'])) $tagCounts[$tag['tag']] = (int) ($tag['count'] ?? 1);
                }
            }
            if ($mentionCounts === [] && is_array($countikAnalytics['mentions'] ?? null)) {
                foreach ($countikAnalytics['mentions'] as $mention) {
                    if (is_array($mention) && isset($mention['username'])) $mentionCounts[$mention['username']] = (int) ($mention['count'] ?? 1);
                }
            }
            $sponsoredEstimate = is_array($countikAnalytics['estimated_sponsored_post_earnings'] ?? null)
                ? $countikAnalytics['estimated_sponsored_post_earnings'] : null;
            $averageViews = $averages['views'] ?? null;
            if ($sponsoredEstimate === null && $averageViews !== null) {
                $sponsoredEstimate = [
                    'currency' => 'USD',
                    'minimum' => round(($averageViews / 1000) * 10, 2),
                    'maximum' => round(($averageViews / 1000) * 30, 2),
                    'basis' => 'Illustrative $10-$30 CPM applied to observed average views; actual offers vary by niche, audience and country.',
                ];
            }
            $sources = array_values(array_unique(array_filter(array_merge(
                array_map(fn ($post) => $post['source'] ?? 'TikTok openbare profielpagina', $posts),
                $profileCounters['source'] ?? [] ? [(string) $profileCounters['source']] : [],
                $countikAnalytics !== [] ? ['Countik openbare analytics-pagina'] : []
            ))));

            if ($user === [] && $profileCounters === [] && $posts === [] && $countikAnalytics === []) {
                throw new RuntimeException('TikTok leverde geen verifieerbare openbare profielgegevens. Probeer het later opnieuw.');
            }

            return [
                'username' => $username,
                'display_name' => $user['nickname'] ?? $profileCounters['display_name'] ?? $username,
                'avatar_url' => $user['avatarLarger'] ?? $user['avatarMedium'] ?? $user['avatarThumb'] ?? $profileCounters['avatar_url'] ?? null,
                'bio' => $user['signature'] ?? null,
                'verified' => (bool) ($user['verified'] ?? false),
                'profile' => ['followers' => $followers, 'likes' => $totalLikes, 'following' => $following, 'videos' => $videoCount],
                'sample_size' => count($posts),
                'averages' => $averages,
                'engagement_rate' => $engagement,
                'rates' => ['likes' => $rate('likes') ?? (isset($countikRates['likes']) ? (float) $countikRates['likes'] : null), 'comments' => $rate('comments') ?? (isset($countikRates['comments']) ? (float) $countikRates['comments'] : null), 'shares' => $rate('shares') ?? (isset($countikRates['shares']) ? (float) $countikRates['shares'] : null)],
                'average_engagement_last_10' => $averageLastTenEngagement,
                'last_10_sample_size' => count($lastTenRates),
                'estimated_sponsored_post_earnings' => $sponsoredEstimate,
                'hashtags' => array_slice(array_map(fn ($tag, $count) => ['tag' => $tag, 'count' => $count], array_keys($tagCounts), array_values($tagCounts)), 0, 12),
                'mentions' => array_slice(array_map(fn ($name, $count) => ['username' => $name, 'count' => $count], array_keys($mentionCounts), array_values($mentionCounts)), 0, 12),
                'posts' => $posts,
                'source' => implode(' + ', $sources) ?: 'Geen bevestigde openbare gegevensbron',
                'data_quality' => [
                    'profile_source' => $profileCounters['source'] ?? 'TikTok openbare profielpagina',
                    'post_sources' => $sources,
                    'sample_size' => count($posts),
                    'missing_fields_are_null' => true,
                ],
                'updated_at' => now()->toIso8601String(),
            ];
        });

        // Empty public feeds are retried on the next request, not cached as valid analytics.
        if (($result['sample_size'] ?? 0) === 0) {
            Cache::forget($cacheKey);
        }

        return $result;
    }

    public function postingTimes(string $username, string $timezone = 'UTC'): array
    {
        if (!in_array($timezone, timezone_identifiers_list(), true) && $timezone !== 'UTC') {
            $timezone = 'UTC';
        }

        $posts = Cache::remember('mashal:posting-times:v6:'.strtolower($username), now()->addMinutes(10), function () use ($username) {
            $state = $this->publicPage('https://www.tiktok.com/@'.rawurlencode($username).'?lang=en') ?? [];
            $scope = $state['__DEFAULT_SCOPE__'] ?? [];
            $sources = [
                $scope['webapp.user-post'] ?? [],
                $scope['webapp.user-detail'] ?? [],
            ];
            $posts = [];
            $visited = 0;
            $collect = function ($node, int $depth = 0) use (&$collect, &$posts, &$visited, $username) {
                if (!is_array($node) || $depth > 16 || ++$visited > 30000 || count($posts) >= 100) {
                    return;
                }

                $id = (string) ($node['id'] ?? '');
                $stats = $node['stats'] ?? $node['statsV2'] ?? $node['statistics'] ?? null;
                if (preg_match('/^[0-9]{15,22}$/', $id) && is_array($stats)) {
                    $author = $node['author'] ?? null;
                    $authorId = is_array($author) ? ($author['uniqueId'] ?? $author['unique_id'] ?? null) : $author;
                    if ($authorId === null || strcasecmp(ltrim((string) $authorId, '@'), $username) === 0) {
                        $views = $this->number($stats['playCount'] ?? $stats['viewCount'] ?? null);
                        $published = $this->number($node['createTime'] ?? $node['create_time'] ?? null);
                        $dateEstimated = $published === null;
                        if ($published === null) {
                            // TikTok's video snowflake id stores creation time in its high 32 bits.
                            $published = intdiv((int) $id, 4294967296);
                        }
                        if ($views !== null && $published > 1577836800 && $published < time() + 86400) {
                            $posts[$id] = ['id' => $id, 'views' => $views, 'published_at' => $published,
                                'source' => 'TikTok', 'date_estimated' => $dateEstimated];
                        }
                    }
                }

                foreach ($node as $value) {
                    if (is_array($value)) {
                        $collect($value, $depth + 1);
                    }
                }
            };

            foreach ($sources as $source) {
                $collect($source);
            }

            // TikTok places the profile's post list behind /api/post/item_list.
            // The initial server-rendered HTML often contains *no* video cards.
            if (count($posts) < 15) {
                foreach ($this->publicPostPages($state) as $publicFeed) {
                    $collect($publicFeed);
                }
            }

            // When TikTok blocks its own endpoint on Railway, try a read-only
            // public third-party mirror; never send user credentials to it.
            if (count($posts) < 35) {
                foreach ($this->mirrorUserPosts($username) as $post) {
                    // An official TikTok observation takes precedence over a mirror.
                    $posts[$post['id']] ??= $post;
                }
            }

            // Browser fallback observes publicly loaded TikTok data with the
            // same Chromium dependencies already installed on Railway.
            if (count($posts) < 20) {
                $browser = $this->browserData('posts', $username);
                foreach ($browser['posts'] ?? [] as $row) {
                    if (!is_array($row) || !preg_match('/^[0-9]{15,22}$/', (string) ($row['id'] ?? ''))) {
                        continue;
                    }
                    $id = (string) $row['id'];
                    $views = $this->number($row['views'] ?? null);
                    $date = $this->number($row['published_at'] ?? null);
                    if ($views !== null && $date !== null && $date > 1577836800 && $date <= time() + 86400) {
                        $posts[$id] ??= ['id' => $id, 'views' => $views, 'published_at' => $date,
                            'source' => 'TikTok browser', 'date_estimated' => true];
                    }
                }
            }

            // Independent public profile extractor as a final fallback.
            if (count($posts) < 20) {
                foreach ($this->ytDlpUserPosts($username) as $entry) {
                    $id = (string) ($entry['id'] ?? '');
                    $views = $this->number($entry['views'] ?? null);
                    $date = $this->number($entry['published_at'] ?? null);
                    if (preg_match('/^[0-9]{15,22}$/', $id) &&
                        $views !== null && $date !== null &&
                        $date > 1577836800 && $date <= time() + 86400) {
                        $posts[$id] ??= ['id' => $id, 'views' => $views, 'published_at' => $date,
                            'source' => 'yt-dlp', 'date_estimated' => true];
                    }
                }
            }

            if ($posts === []) {
                // Public sources may reject datacenter IPs. Record diagnostics
                // without exposing tokens, cookies or private account data.
                logger()->warning('TikTok best upload times: public profile sources returned no posts', [
                    'username' => $username,
                    'python_available' => is_file('/opt/tiktok-venv/bin/python')
                        || is_file(base_path('.venv/bin/python'))
                        || is_executable('/usr/bin/python3')
                        || is_executable('/usr/local/bin/python3'),
                    'chromium_available' => is_executable('/usr/bin/chromium'),
                ]);
                throw new RuntimeException(
                    __('Er zijn geen verifieerbare openbare videostatistieken ontvangen voor @:username.', ['username' => $username]).' '.
                    __('Het profiel, de videofeed en aanvullende bronnen geven geen bruikbare weergavecijfers terug.').' '.
                    __('Dit kan gebeuren bij een privéaccount, regiobeperking of TikTok-blokkade.')
                );
            }

            $posts = array_values($posts);
            usort($posts, fn ($a, $b) => $b['published_at'] <=> $a['published_at']);

            return array_slice($posts, 0, 35);
        });

        // Audit the origin of the observations. This is historical post
        // performance, NOT TikTok's private follower-active-hours analytics.
        $sources = [];
        $estimatedDates = 0;
        foreach ($posts as $post) {
            $origin = (string) ($post['source'] ?? 'Onbekende openbare bron');
            $sources[$origin] = ($sources[$origin] ?? 0) + 1;
            if ($post['date_estimated'] ?? true) {
                $estimatedDates++;
            }
        }
        $slots = [];
        $daily = array_fill(0, 7, ['views' => 0, 'count' => 0]);
        foreach ($posts as $post) {
            $date = CarbonImmutable::createFromTimestampUTC($post['published_at'])->setTimezone($timezone);
            $day = (int) $date->isoWeekday() - 1;
            $hour = (int) $date->format('G');
            $key = $day.'-'.$hour;
            if (!isset($slots[$key])) {
                $slots[$key] = ['day' => $day, 'hour' => $hour, 'views' => 0, 'count' => 0];
            }
            $slots[$key]['views'] += $post['views'];
            $slots[$key]['count']++;
            $daily[$day]['views'] += $post['views'];
            $daily[$day]['count']++;
        }

        foreach ($slots as &$slot) {
            $slot['average'] = (int) round($slot['views'] / $slot['count']);
        }
        unset($slot);
        // Each percentage represents this hour's share of the sum of the
        // observed per-slot average views. It is a historical relative
        // performance score, NOT the probability of going viral and NOT
        // private TikTok follower-activity data.
        $totalSlotAverage = array_sum(array_column($slots, 'average'));
        foreach ($slots as &$slot) {
            $slot['score_percent'] = $totalSlotAverage > 0
                ? round(100 * $slot['average'] / $totalSlotAverage, 2)
                : 0.0;
        }
        unset($slot);
        uasort($slots, fn ($a, $b) => $b['score_percent'] <=> $a['score_percent'] ?: $b['count'] <=> $a['count']);

        $best = array_slice(array_values($slots), 0, 5);
        $repeatSlots = count(array_filter($slots, fn ($slot) => $slot['count'] >= 2));
        $sampleReliable = count($posts) >= 20 && $repeatSlots >= 3 && $estimatedDates <= count($posts) / 4;
        $maximum = max(array_column($slots, 'average') ?: [1]);
        $matrix = [];
        for ($day = 0; $day < 7; $day++) {
            for ($hour = 0; $hour < 24; $hour++) {
                $slot = $slots[$day.'-'.$hour] ?? null;
                $matrix[$day][$hour] = [
                    'count' => $slot['count'] ?? 0,
                    'average' => $slot['average'] ?? null,
                    'intensity' => $slot ? max(12, round($slot['average'] / max(1, $maximum) * 100)) : 0,
                ];
            }
        }

        return [
            'username' => $username,
            'timezone' => $timezone,
            'post_count' => count($posts),
            'source_counts' => $sources,
            'estimated_dates' => $estimatedDates,
            'repeated_slots' => $repeatSlots,
            'sample_reliable' => $sampleReliable,
            'best' => $best,
            'score_scale' => max(25.0, (float) ($best[0]['score_percent'] ?? 0)),
            'matrix' => $matrix,
            'daily' => $daily,
            'checked_at' => now()->format('d-m-Y H:i'),
        ];
    }


    /**
     * Public web post feed. Some users have only a userInfo/secUid in
     * server-rendered HTML; itemList is loaded later through the web API.
     */
    private function publicPostPages(array $state): array
    {
        $scope = $state['__DEFAULT_SCOPE__'] ?? [];
        $detail = $scope['webapp.user-detail'] ?? $scope['webapp.user_detail'] ?? [];
        $userInfo = $detail['userInfo'] ?? $detail['user_info'] ?? [];
        $user = $userInfo['user'] ?? $userInfo['userInfo']['user'] ?? [];
        $secUid = is_array($user) ? ($user['secUid'] ?? $user['sec_uid'] ?? null) : null;
        if (!is_string($secUid) || !preg_match('/^[\w-]{12,150}$/', $secUid)) {
            return [];
        }

        $pages = [];
        $cursor = 0;
        for ($batch = 0; $batch < 2; $batch++) {
            try {
                $response = Http::withHeaders([
                    'Accept' => 'application/json',
                    'Referer' => 'https://www.tiktok.com/',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36',
                ])->connectTimeout(5)->timeout(11)->get('https://www.tiktok.com/api/post/item_list/', [
                    'aid' => 1988,
                    'app_name' => 'tiktok_web',
                    'device_platform' => 'web_pc',
                    'from_page' => 'user',
                    'count' => 30,
                    'cursor' => $cursor,
                    'secUid' => $secUid,
                ]);

                $data = $response->successful() ? $response->json() : null;
                if (!is_array($data)) {
                    break;
                }

                // TikTok has returned both camelCase and snake_case feed
                // envelopes. Accept only actual public item arrays.
                $items = $data['itemList'] ?? $data['item_list']
                    ?? $data['aweme_list'] ?? $data['items'] ?? null;
                if (!is_array($items) || $items === []) {
                    break;
                }
                $data['_mashal_public_items'] = $items;
                $pages[] = $data;

                $hasMore = $data['hasMore'] ?? $data['has_more'] ?? false;
                $nextCursor = $data['cursor'] ?? $data['max_cursor'] ?? null;
                if (!$hasMore || $nextCursor === null || (string) $nextCursor === (string) $cursor) {
                    break;
                }
                $cursor = (string) $nextCursor;
            } catch (Throwable $e) {
                break;
            }
        }

        return $pages;
    }


    /**
     * Optional fallback for publicly posted videos. TikWM is an independent
     * public mirror, not TikTok's official API. Never pass tokens or cookies.
     */
    private function mirrorUserPosts(string $username): array
    {
        // TikWM's public feed accepts unique_id; deployments have returned
        // different results for handles with and without the leading @.
        // Try both forms and both public hostnames without credentials.
        foreach (['https://www.tikwm.com', 'https://tikwm.com'] as $host) {
            foreach (['@'.$username, $username] as $handle) {
                $posts = [];
                $cursor = '0';
                for ($page = 0; $page < 3; $page++) {
                    try {
                        $response = Http::withHeaders([
                            'Accept' => 'application/json',
                            'User-Agent' => 'Mozilla/5.0 (compatible; MashalStudio/1.0)',
                        ])->connectTimeout(4)->timeout(10)
                            ->get($host.'/api/user/posts', [
                                'unique_id' => $handle,
                                'count' => 35,
                                'cursor' => $cursor,
                            ]);
                        $payload = $response->successful() ? $response->json() : null;
                        if (!is_array($payload) || (int) ($payload['code'] ?? -1) !== 0) {
                            break;
                        }
                        $data = $payload['data'] ?? [];
                        if (!is_array($data)) {
                            break;
                        }
                        $videos = $data['videos'] ?? $data['itemList'] ?? $data['aweme_list'] ?? [];
                        if (!is_array($videos) || $videos === []) {
                            break;
                        }
                        foreach ($videos as $video) {
                            if (!is_array($video)) {
                                continue;
                            }
                            $author = $video['author']['unique_id']
                                ?? $video['author']['uniqueId']
                                ?? $video['author']['unique_id_str'] ?? null;
                            if (is_string($author) && strcasecmp(ltrim($author, '@'), $username) !== 0) {
                                continue;
                            }
                            $id = (string) ($video['video_id'] ?? $video['aweme_id'] ?? $video['id'] ?? '');
                            if (!preg_match('/^[0-9]{15,22}$/', $id)) {
                                continue;
                            }
                            $statistics = $video['stats'] ?? $video['statsV2'] ?? $video['statistics'] ?? [];
                            $statistics = is_array($statistics) ? $statistics : [];
                            $views = $this->number(
                                $video['play_count'] ?? $video['playCount']
                                ?? $video['view_count'] ?? $video['viewCount']
                                ?? $statistics['playCount'] ?? $statistics['play_count']
                                ?? $statistics['viewCount'] ?? $statistics['view_count'] ?? null
                            );
                            $published = $this->number($video['create_time'] ?? $video['createTime'] ?? null);
                            $dateEstimated = $published === null;
                            if ($published === null) {
                                $published = intdiv((int) $id, 4294967296);
                            }
                            if ($views !== null && $published > 1577836800 && $published <= time() + 86400) {
                                $posts[$id] = [
                                    'id' => $id,
                                    'views' => $views,
                                    'likes' => $this->number(
                                        $video['digg_count'] ?? $video['diggCount']
                                        ?? $video['like_count'] ?? $video['likeCount']
                                        ?? $statistics['diggCount'] ?? $statistics['digg_count']
                                        ?? $statistics['likeCount'] ?? $statistics['like_count'] ?? null
                                    ),
                                    'comments' => $this->number(
                                        $video['comment_count'] ?? $video['commentCount']
                                        ?? $statistics['commentCount'] ?? $statistics['comment_count'] ?? null
                                    ),
                                    'shares' => $this->number(
                                        $video['share_count'] ?? $video['shareCount']
                                        ?? $statistics['shareCount'] ?? $statistics['share_count'] ?? null
                                    ),
                                    'caption' => (string) ($video['title'] ?? $video['desc'] ?? $video['description'] ?? ''),
                                    'thumbnail' => $video['cover'] ?? $video['origin_cover'] ?? $video['originCover'] ?? $video['cover_url'] ?? null,
                                    'published_at' => $published,
                                    'source' => 'TikWM publieke videofeed',
                                    'date_estimated' => $dateEstimated,
                                ];
                            }
                        }
                        $nextCursor = (string) ($data['cursor'] ?? '');
                        $hasMore = !empty($data['hasMore']) || !empty($data['has_more']);
                        if (!$hasMore || $nextCursor === '' || $nextCursor === $cursor || count($posts) >= 60) {
                            break;
                        }
                        $cursor = $nextCursor;
                    } catch (Throwable $e) {
                        break;
                    }
                }
                if ($posts !== []) {
                    return array_values($posts);
                }
            }
        }
        return [];
    }

    private function ytDlpUserPosts(string $username): array
    {
        if (!preg_match('/^[A-Za-z0-9._]{1,24}$/', $username)) {
            return [];
        }
        $script = base_path('scripts/tiktok_profile_fetch.py');
        if (!is_file($script)) {
            return [];
        }
        $python = base_path('.venv/bin/python');
        if (!is_file($python)) {
            $python = is_file('/opt/tiktok-venv/bin/python') ? '/opt/tiktok-venv/bin/python' : 'python3';
        }
        try {
            $proc = new Process([$python, $script, $username]);
            $proc->setTimeout(23);
            $proc->run();
            if (!$proc->isSuccessful()) {
                return [];
            }
            $result = json_decode($proc->getOutput(), true);
            return is_array($result) && is_array($result['posts'] ?? null)
                ? $result['posts'] : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function mirrorVideoDetails(string $url, string $videoId): array
    {
        try {
            $response = Http::withHeaders(['Accept' => 'application/json'])
                ->connectTimeout(4)->timeout(9)->get('https://www.tikwm.com/api/', ['url' => $url, 'hd' => 1]);

            $payload = $response->successful() ? $response->json() : null;
            if (!is_array($payload) || (int) ($payload['code'] ?? -1) !== 0) {
                return [];
            }

            $data = $payload['data'] ?? null;
            if (!is_array($data) || (string) ($data['id'] ?? $data['video_id'] ?? '') !== $videoId) {
                return [];
            }

            $region = $data['region'] ?? $data['locationCreated'] ?? null;
            return [
                'region' => is_string($region) && preg_match('/^[A-Z]{2}$/i', $region) ? strtoupper($region) : null,
                'author' => $data['author'] ?? [],
                'title' => $data['title'] ?? null,
                'cover' => $data['cover'] ?? $data['origin_cover'] ?? null,
                'width' => $this->number($data['width'] ?? null),
                'height' => $this->number($data['height'] ?? null),
                'fps' => $this->number($data['fps'] ?? null),
                'codec' => $data['codec'] ?? null,
                'bitrate' => $this->number($data['bitrate'] ?? null),
                'file_size' => $this->number($data['hd_size'] ?? $data['size'] ?? null),
                'duration' => $this->number($data['duration'] ?? null),
                'published_at' => $this->number($data['create_time'] ?? null),
                'views' => $this->number($data['play_count'] ?? null),
                'likes' => $this->number($data['digg_count'] ?? null),
                'comments' => $this->number($data['comment_count'] ?? null),
                'shares' => $this->number($data['share_count'] ?? null),
                'hdplay' => $data['hdplay'] ?? null,
                'play' => $data['play'] ?? null,
            ];
        } catch (Throwable $e) {
            return [];
        }
    }


    /**
     * Measure metadata of the highest publicly accessible rendition.
     * If a host blocks external inspection, never fabricate FPS or quality.
     * Streaming probes are capped to avoid large downloads and long requests.
     */
    private function probePublicStreams(array $video, array $mirror): array
    {
        $candidateUrls = [];
        $add = function (mixed $value, string $label) use (&$candidateUrls): void {
            $url = $this->publicVideoAddress($value);
            if ($url !== null && !isset($candidateUrls[$url])) {
                $candidateUrls[$url] = $label;
            }
        };

        $add($mirror['hdplay'] ?? null, 'TikWM HD');
        $bitrates = is_array($video['bitrateInfo'] ?? null) ? $video['bitrateInfo'] : [];
        usort($bitrates, fn ($a, $b) => ((int) ($b['Bitrate'] ?? 0)) <=> ((int) ($a['Bitrate'] ?? 0)));
        foreach (array_slice($bitrates, 0, 3) as $rate) {
            if (is_array($rate)) {
                $add($rate['PlayAddr'] ?? $rate['playAddr'] ?? null, 'TikTok HD');
            }
        }
        $add($mirror['play'] ?? null, 'TikWM Standard');
        $add($video['playAddrH264'] ?? null, 'TikTok H.264');
        $add($video['playAddr'] ?? null, 'TikTok Standard');
        $add($video['downloadAddr'] ?? null, 'TikTok download');

        $results = [];
        $beganAt = microtime(true);
        $idx = 0;
        foreach (array_slice($candidateUrls, 0, 3, true) as $url => $label) {
            if (microtime(true) - $beganAt > 18) {
                break;
            }
            $result = $this->probeMediaUrl($url, $label, $idx < 2);
            $idx++;
            if ($result !== []) {
                $results[] = $result;
            }
        }
        if ($results === []) {
            return [];
        }
        usort($results, static function ($a, $b) {
            $pixelsA = (int) ($a['width'] ?? 0) * (int) ($a['height'] ?? 0);
            $pixelsB = (int) ($b['width'] ?? 0) * (int) ($b['height'] ?? 0);
            return ($pixelsB <=> $pixelsA) ?: ((int) isset($b['fps']) <=> (int) isset($a['fps']));
        });

        return $results[0];
    }

    private function probeMediaUrl(string $url, string $label, bool $allowDownload): array
    {
        if ($this->safeMediaUrl($url) === null) {
            return [];
        }

        $data = $this->runFfprobe($url);
        if ($data === [] && $allowDownload) {
            // MP4 files whose moov atom is not at the start may need local
            // probing. Strict 12 MiB limit, no redirects, disposable temp file.
            $file = tempnam(sys_get_temp_dir(), 'ms_probe_');
            if ($file === false) {
                return [];
            }
            try {
                $response = Http::withOptions(['stream' => true, 'allow_redirects' => false])
                    ->withHeaders([
                        'Accept' => 'video/mp4,*/*',
                        'Referer' => 'https://www.tiktok.com/',
                        'User-Agent' => 'Mozilla/5.0',
                    ])->connectTimeout(3)->timeout(7)->get($url);
                if ($response->status() !== 200) {
                    return [];
                }
                $length = (int) ($response->header('Content-Length') ?? 0);
                if ($length > 12 * 1048576) {
                    return [];
                }
                $input = $response->toPsrResponse()->getBody();
                $out = fopen($file, 'wb');
                if ($out === false) {
                    return [];
                }
                $bytes = 0;
                try {
                    while (!$input->eof() && $bytes <= 12 * 1048576) {
                        $chunk = $input->read(65536);
                        if ($chunk === '') {
                            break;
                        }
                        $bytes += strlen($chunk);
                        if ($bytes > 12 * 1048576) {
                            break;
                        }
                        fwrite($out, $chunk);
                    }
                } finally {
                    fclose($out);
                }
                if ($bytes > 0 && $bytes <= 12 * 1048576 && $input->eof()) {
                    $data = $this->runFfprobe($file);
                    if ($data !== []) {
                        $data['file_size'] = $bytes;
                    }
                }
            } catch (Throwable $e) {
                // No invented technical values on stream failure.
            } finally {
                @unlink($file);
            }
        }

        if ($data === []) {
            return [];
        }
        $data['url'] = $url;
        $data['source'] = 'ffprobe · '.$label;
        return $data;
    }

    private function runFfprobe(string $target): array
    {
        try {
            $args = ['ffprobe', '-v', 'error', '-rw_timeout', '4500000'];
            if (str_starts_with($target, 'https://')) {
                array_push($args, '-user_agent', 'Mozilla/5.0',
                    '-headers', 'Referer: https://www.tiktok.com/'."\r\n");
            }
            array_push($args,
                '-probesize', '1000000', '-analyzeduration', '1200000',
                '-select_streams', 'v:0',
                '-show_entries',
                'stream=avg_frame_rate,r_frame_rate,width,height,codec_name,bit_rate:format=duration,size,bit_rate',
                '-of', 'json', $target);
            $proc = new Process($args);
            $proc->setTimeout(5);
            $proc->run();
            if (!$proc->isSuccessful()) {
                return [];
            }
            $meta = json_decode($proc->getOutput(), true);
            $stream = $meta['streams'][0] ?? null;
            if (!is_array($stream) || !is_array($meta)) {
                return [];
            }
            $fps = $this->parseFfprobeRate($stream['avg_frame_rate'] ?? null)
                ?? $this->parseFfprobeRate($stream['r_frame_rate'] ?? null);
            $width = $this->number($stream['width'] ?? null);
            $height = $this->number($stream['height'] ?? null);
            if (!$width || !$height) {
                return [];
            }
            return [
                'width' => $width,
                'height' => $height,
                'fps' => $fps,
                'codec' => $stream['codec_name'] ?? null,
                'bitrate' => $this->number($stream['bit_rate'] ?? $meta['format']['bit_rate'] ?? null),
                'file_size' => $this->number($meta['format']['size'] ?? null),
            ];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function parseFfprobeRate(mixed $rate): ?float
    {
        if (is_string($rate) && preg_match('~^(\d+)/(\d+)$~', $rate, $m)) {
            if ((int) $m[2] === 0) {
                return null;
            }
            return $this->frameRate((int) $m[1] / (int) $m[2]);
        }
        return $this->frameRate($rate);
    }

    private function metadataProbe(string $url, string $videoId, ?string $publicMediaUrl = null, ?string $alternateMediaUrl = null): array
    {
        $script = base_path('scripts/tiktok_video_metadata.py');
        if (!is_file($script)) {
            return [];
        }
        $python = base_path('.venv/bin/python');
        if (!is_file($python)) {
            $python = is_file('/opt/tiktok-venv/bin/python') ? '/opt/tiktok-venv/bin/python' : 'python3';
        }
        try {
            $arguments = [$python, $script, $url, $videoId];
            if ($publicMediaUrl !== null) {
                $arguments[] = $publicMediaUrl;
            }
            if ($alternateMediaUrl !== null && $alternateMediaUrl !== $publicMediaUrl) {
                $arguments[] = $alternateMediaUrl;
            }
            $process = new Process($arguments);
            $process->setTimeout(42);
            $process->run();
            $payload = $process->isSuccessful() ? json_decode($process->getOutput(), true) : null;
            return is_array($payload) && ($payload['success'] ?? false) === true ? $payload : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function frameRate(mixed $value): ?float
    {
        if (!is_numeric($value)) {
            return null;
        }
        $fps = round((float) $value, 2);
        return $fps >= 1 && $fps <= 240 ? $fps : null;
    }

    private function normalizeCodec(mixed $codec): ?string
    {
        if (!is_string($codec) || $codec === '') {
            return null;
        }
        $value = strtolower($codec);
        if (str_contains($value, 'avc') || str_contains($value, 'h264') || str_contains($value, 'h.264')) {
            return 'H.264';
        }
        if (str_contains($value, 'hev') || str_contains($value, 'h265') || str_contains($value, 'h.265')) {
            return 'H.265 / HEVC';
        }
        if (str_contains($value, 'av01') || str_contains($value, 'av1')) {
            return 'AV1';
        }
        if (str_contains($value, 'vp9')) {
            return 'VP9';
        }
        return strlen($codec) <= 25 ? $codec : null;
    }

    private function publicVideoAddress(mixed $value): ?string
    {
        if (is_string($value)) {
            return $this->safeMediaUrl($value);
        }
        if (!is_array($value)) {
            return null;
        }
        foreach ([
            $value['urlList'][0] ?? null,
            $value['UrlList'][0] ?? null,
            $value['url_list'][0] ?? null,
            $value[0] ?? null,
        ] as $candidate) {
            $safe = $this->safeMediaUrl($candidate);
            if ($safe !== null) {
                return $safe;
            }
        }
        return null;
    }

    private function safeMediaUrl(mixed $url): ?string
    {
        if (!is_string($url) || strlen($url) > 8000 || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $allowed = ['tiktokcdn.com', 'tiktokcdn-us.com', 'tiktokcdn-eu.com', 'tiktokcdn-in.com', 'tiktokv.com', 'tiktokv.us', 'tikwm.com', 'akamaized.net', 'byteoversea.com', 'ibytedtos.com', 'tiktok.com', 'muscdn.com'];
        foreach ($allowed as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
                return $url;
            }
        }
        return null;
    }

    private function regionName(?string $region): ?string
    {
        if (!is_string($region) || !preg_match('/^[A-Z]{2}$/', $region)) {
            return null;
        }

        $names = [
            'NL' => 'Nederland', 'BE' => 'België', 'DE' => 'Duitsland',
            'US' => 'Verenigde Staten', 'GB' => 'Verenigd Koninkrijk',
            'PK' => 'Pakistan', 'FR' => 'Frankrijk', 'IT' => 'Italië',
            'ES' => 'Spanje', 'CA' => 'Canada', 'AU' => 'Australië',
            'IN' => 'India', 'AE' => 'Verenigde Arabische Emiraten',
            'SA' => 'Saoedi-Arabië', 'TR' => 'Turkije', 'MA' => 'Marokko',
            'BR' => 'Brazilië', 'JP' => 'Japan', 'KR' => 'Zuid-Korea',
            'ID' => 'Indonesië', 'PH' => 'Filipijnen', 'MX' => 'Mexico',
            'ZA' => 'Zuid-Afrika', 'EG' => 'Egypte', 'PT' => 'Portugal',
        ];
        if (isset($names[$region])) {
            return $names[$region];
        }
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('und-'.$region, 'nl');
            if (is_string($name) && $name !== '' && $name !== $region) {
                return ucfirst($name);
            }
        }
        return $region;
    }

    private function regionFlag(?string $region): ?string
    {
        if (!is_string($region) || !preg_match('/^[A-Z]{2}$/', $region)) {
            return null;
        }
        // Unicode regional indicators without depending on PHP mb_chr.
        $flagPoint = static function (int $point): string {
            return chr(0xF0 | ($point >> 18))
                .chr(0x80 | (($point >> 12) & 0x3F))
                .chr(0x80 | (($point >> 6) & 0x3F))
                .chr(0x80 | ($point & 0x3F));
        };
        return $flagPoint(0x1F1E6 + ord($region[0]) - 65)
            .$flagPoint(0x1F1E6 + ord($region[1]) - 65);
    }

    private function browserData(string $mode, string $target, ?string $videoId = null): array
    {
        $script = base_path('scripts/tiktok_analytics_browser.py');
        if (!is_file($script)) {
            return [];
        }

        $python = base_path('.venv/bin/python');
        if (!is_file($python)) {
            $python = is_file('/opt/tiktok-venv/bin/python')
                ? '/opt/tiktok-venv/bin/python' : 'python3';
        }

        $arguments = [$python, $script, $mode, $target];
        if ($mode === 'video') {
            $arguments[] = (string) $videoId;
        }

        try {
            $process = new Process($arguments);
            $process->setTimeout($mode === 'countik' ? 50 : 30);
            $process->run();
            if (!$process->isSuccessful()) {
                logger()->warning('TikTok analytics browser source failed', [
                    'mode' => $mode,
                    'exit_code' => $process->getExitCode(),
                    'stderr' => mb_substr($process->getErrorOutput(), 0, 1200),
                ]);
                return [];
            }

            $result = json_decode($process->getOutput(), true);
            if (!is_array($result)) {
                logger()->warning('TikTok analytics browser returned invalid JSON', [
                    'mode' => $mode,
                    'output_excerpt' => mb_substr($process->getOutput(), 0, 500),
                ]);
                return [];
            }
            if (($result['success'] ?? true) === false) {
                logger()->notice('TikTok analytics source returned no data', [
                    'mode' => $mode,
                    'error' => $result['error'] ?? 'unknown',
                ]);
            }
            return $result;
        } catch (Throwable $e) {
            logger()->warning('TikTok analytics browser exception', [
                'mode' => $mode,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    private function postRegion(mixed $item): ?string
    {
        if (!is_array($item)) {
            return null;
        }

        // This is the region field of the *post*, not the creator's IP,
        // phone country code, account country or their audience's country.
        foreach ([$item['region'] ?? null, $item['locationCreated'] ?? null] as $value) {
            if (is_string($value) && preg_match('/^[A-Z]{2}$/i', $value)) {
                return strtoupper($value);
            }
        }

        return null;
    }

    private function publicPage(string $url): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
                'Referer' => 'https://www.tiktok.com/',
            ])->connectTimeout(6)->timeout(14)->get($url);
            if (!$response->successful()) {
                return null;
            }
            $html = $response->body();
            foreach (['__UNIVERSAL_DATA_FOR_REHYDRATION__', 'SIGI_STATE', '__NEXT_DATA__'] as $id) {
                if (preg_match('/<script\b(?=[^>]*\bid=["\x27]'.preg_quote($id, '/').'["\x27])[^>]*>(.*?)<\/script>/is', $html, $match)) {
                    $data = json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
                    if (is_array($data)) {
                        return $data;
                    }
                }
            }
        } catch (Throwable $e) {
            // Only genuine public results can be displayed; no placeholder data.
        }

        return null;
    }

    private function oembed(string $url): ?array
    {
        try {
            $response = Http::connectTimeout(5)->timeout(10)
                ->get('https://www.tiktok.com/oembed', ['url' => $url]);
            return $response->successful() && is_array($response->json()) ? $response->json() : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function findVideo(array $state, string $videoId): ?array
    {
        $stack = [[$state, 0]];
        $visited = 0;
        while ($stack !== [] && ++$visited < 12000) {
            [$node, $depth] = array_pop($stack);
            if (!is_array($node) || $depth > 14) {
                continue;
            }
            if ((string) ($node['id'] ?? '') === $videoId && is_array($node['stats'] ?? $node['statsV2'] ?? null)) {
                return $node;
            }
            foreach ($node as $value) {
                if (is_array($value)) {
                    $stack[] = [$value, $depth + 1];
                }
            }
        }

        return null;
    }

    private function number(mixed $value): ?int
    {
        return (is_int($value) || is_float($value) || (is_string($value) && ctype_digit($value)))
            ? max(0, (int) $value) : null;
    }

    private function numbers(array $stats): int
    {
        return count(array_filter($stats, fn ($value) => $this->number($value) !== null));
    }
}
