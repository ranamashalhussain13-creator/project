#!/usr/bin/env python3
"""Read only public TikTok pages and page-generated public post responses.

Called by TikTokAnalyticsService. Never authenticates, bypasses challenges, or
fabricates reach/region/recommendation status.
"""
import html
import json
import os
import re
import shutil
import sys
from urllib.parse import quote


def output(obj):
    print(json.dumps(obj, ensure_ascii=False, separators=(",", ":")))
    raise SystemExit(0)


def script_state(markup):
    for sid in ("__UNIVERSAL_DATA_FOR_REHYDRATION__", "SIGI_STATE", "__NEXT_DATA__"):
        match = re.search(
            r'<script\b(?=[^>]*\bid=["\']' + re.escape(sid) +
            r'["\'])[^>]*>(.*?)</script\s*>',
            markup or "", re.I | re.S,
        )
        if not match:
            continue
        try:
            parsed = json.loads(html.unescape(match.group(1)).strip())
            if isinstance(parsed, dict):
                return parsed
        except (ValueError, TypeError):
            pass
    return {}


def profile_user(state):
    scope = state.get("__DEFAULT_SCOPE__", {})
    if not isinstance(scope, dict):
        return {}
    info = scope.get("webapp.user-detail", {})
    if not isinstance(info, dict):
        return {}
    user_info = info.get("userInfo", {})
    return user_info.get("user", {}) if isinstance(user_info, dict) else {}


def walk_items(root, username):
    """Normalize public TikTok item records across known API schema variants."""
    results = {}
    stack = [(root, 0)]
    scanned = 0

    def integer(*values):
        for value in values:
            if type(value) in (int, float):
                number = int(value)
                return number + (1 << 32) if number < 0 else number
            if isinstance(value, str):
                try:
                    number = int(value)
                    return number + (1 << 32) if number < 0 else number
                except ValueError:
                    pass
        return None

    while stack and scanned < 30000 and len(results) < 90:
        node, depth = stack.pop()
        scanned += 1
        if not isinstance(node, (dict, list)) or depth > 16:
            continue
        if isinstance(node, list):
            stack.extend((value, depth + 1) for value in node if isinstance(value, (dict, list)))
            continue

        video_id = str(node.get("id") or node.get("itemId") or node.get("item_id")
                       or node.get("aweme_id") or node.get("video_id") or "")
        stats = (node.get("stats") or node.get("statsV2") or node.get("stats_v2")
                 or node.get("statistics"))
        if re.fullmatch(r"\d{15,22}", video_id) and isinstance(stats, dict):
            author = node.get("author") or node.get("authorInfo") or node.get("author_info") or {}
            if isinstance(author, dict):
                author = (author.get("uniqueId") or author.get("unique_id")
                          or author.get("username") or "")
            if not author or str(author).lower().lstrip("@") == username.lower():
                views = integer(stats.get("playCount"), stats.get("play_count"),
                                stats.get("viewCount"), stats.get("view_count"))
                likes = integer(stats.get("diggCount"), stats.get("digg_count"),
                                stats.get("likeCount"), stats.get("like_count"))
                comments = integer(stats.get("commentCount"), stats.get("comment_count"))
                shares = integer(stats.get("shareCount"), stats.get("share_count"))
                stamp = integer(node.get("createTime"), node.get("create_time"),
                                node.get("created_at"))
                if stamp is None:
                    stamp = int(video_id) >> 32
                if stamp and 1577836800 < stamp < 2150000000 and any(
                    value is not None for value in (views, likes, comments, shares)
                ):
                    video = node.get("video") if isinstance(node.get("video"), dict) else {}
                    cover = (video.get("cover") or video.get("originCover")
                             or video.get("dynamicCover") or video.get("origin_cover")
                             or node.get("cover"))
                    if isinstance(cover, dict):
                        urls = cover.get("urlList") or cover.get("url_list") or []
                        cover = urls[0] if urls else cover.get("url")
                    if isinstance(cover, list):
                        cover = cover[0] if cover else None
                    caption = (node.get("desc") or node.get("description")
                               or node.get("title") or "")
                    results[video_id] = {
                        "id": video_id, "views": views, "likes": likes,
                        "comments": comments, "shares": shares,
                        "caption": str(caption), "thumbnail": cover,
                        "published_at": stamp,
                    }
        stack.extend((value, depth + 1) for value in node.values() if isinstance(value, (dict, list)))
    return results


def count_value(value):
    if type(value) in (int, float) and value >= 0:
        return int(value)
    if not isinstance(value, str):
        return None
    raw = value.strip().replace(",", "").replace(" ", "")
    match = re.fullmatch(r"(\d+(?:\.\d+)?)([KMB]?)", raw, re.I)
    if not match:
        return None
    factor = {"": 1, "K": 1000, "M": 1000000, "B": 1000000000}[match.group(2).upper()]
    return int(float(match.group(1)) * factor)


def walk_countik_items(root, username):
    results = {}
    stack = [(root, 0)]
    scanned = 0
    while stack and scanned < 40000 and len(results) < 60:
        node, depth = stack.pop()
        scanned += 1
        if isinstance(node, list):
            stack.extend((v, depth + 1) for v in node if isinstance(v, (dict, list)))
            continue
        if not isinstance(node, dict) or depth > 18:
            continue
        vid = str(node.get("id") or node.get("video_id") or node.get("aweme_id")
                  or node.get("awemeId") or node.get("itemId") or node.get("item_id") or "")
        stats = node.get("stats") or node.get("statistics") or node.get("statsV2") or node.get("stats_v2") or {}
        stats = stats if isinstance(stats, dict) else {}
        author = node.get("author") or node.get("username") or node.get("unique_id") or ""
        if isinstance(author, dict):
            author = author.get("unique_id") or author.get("uniqueId") or author.get("username") or ""
        if re.fullmatch(r"\d{15,22}", vid) and (not author or str(author).lower().lstrip("@") == username.lower()):
            views = count_value(node.get("views", node.get("view_count", node.get("play_count", stats.get("playCount", stats.get("viewCount"))))))
            likes = count_value(node.get("likes", node.get("like_count", node.get("digg_count", stats.get("diggCount", stats.get("likeCount"))))))
            comments = count_value(node.get("comments", node.get("comment_count", stats.get("commentCount"))))
            shares = count_value(node.get("shares", node.get("share_count", stats.get("shareCount"))))
            if any(v is not None for v in (views, likes, comments, shares)):
                stamp = count_value(node.get("published_at", node.get("create_time", node.get("createTime"))))
                if stamp is None:
                    stamp = int(vid) >> 32
                caption = str(node.get("caption") or node.get("desc") or node.get("description") or node.get("title") or "")
                cover = node.get("thumbnail") or node.get("cover") or node.get("cover_url")
                if isinstance(cover, dict):
                    cover = cover.get("url") or (cover.get("url_list") or cover.get("urlList") or [None])[0]
                results[vid] = {"id": vid, "views": views, "likes": likes, "comments": comments,
                                "shares": shares, "caption": caption, "thumbnail": cover,
                                "published_at": stamp}
        stack.extend((v, depth + 1) for v in node.values() if isinstance(v, (dict, list)))
    return results


def extract_countik_analytics(page, username):
    """Read the visible public Countik report without inventing missing metrics."""
    try:
        text = page.locator("body").inner_text(timeout=5000)
    except Exception:
        text = ""
    clean = re.sub(r"[ \t]+", " ", text)
    clean = re.sub(r"\n{2,}", "\n", clean)

    def number_after(label, percent=False):
        pattern = re.escape(label) + r"\s*[:：]?\s*([$€£]?\s*[0-9][0-9,.\s]*\s*[KMB]?\s*%?)"
        match = re.search(pattern, clean, re.I)
        if not match:
            return None
        raw = match.group(1).replace("$", "").replace("€", "").replace("£", "").strip()
        if percent:
            raw = raw.replace("%", "").replace(",", ".")
            try:
                return float(raw)
            except ValueError:
                return None
        return count_value(raw)

    def section_lines(start_labels, end_labels):
        lower = clean.lower()
        start = -1
        for label in start_labels:
            pos = lower.find(label.lower())
            if pos >= 0 and (start < 0 or pos < start):
                start = pos + len(label)
        if start < 0:
            return []
        ends = [lower.find(label.lower(), start) for label in end_labels]
        ends = [pos for pos in ends if pos >= 0]
        end = min(ends) if ends else len(clean)
        return [line.strip() for line in clean[start:end].splitlines() if line.strip()]

    hashtags = []
    for line in section_lines(["Most Used Hashtags"], ["Earnings", "Recent Posts"]):
        match = re.search(r"(#[\w.]+)\s*(?:\((\d+)\)|[·|]\s*(\d+))?", line)
        if match:
            hashtags.append({"tag": match.group(1), "count": int(match.group(2) or match.group(3) or 1)})

    mentions = []
    for line in section_lines(["Most Mentioned", "Most Used Mentions", "Mentions"], ["Earnings", "Recent Posts"]):
        match = re.search(r"(@[\w.]+)\s*(?:\((\d+)\)|[·|]\s*(\d+))?", line)
        if match:
            mentions.append({"username": match.group(1), "count": int(match.group(2) or match.group(3) or 1)})

    engagement_section = section_lines(["Average Engagement Rates"], ["Total Engagement Rates", "Total Engagement Rate"])
    chart_rates = []
    for line in engagement_section:
        chart_rates.extend(float(value.replace(",", ".")) for value in re.findall(r"([0-9]+(?:[.,][0-9]+)?)\s*%", line))
    average_last_ten = (round(sum(chart_rates) / len(chart_rates), 2)
                        if chart_rates else number_after("Average Engagement", True))

    earnings = None
    earn_match = re.search(r"([$€£])\s*([0-9][0-9,.]*)\s*[-–]\s*([$€£])?\s*([0-9][0-9,.]*)\s*(USD|EUR|GBP)?\s*/?\s*per\s+post", clean, re.I)
    if earn_match:
        try:
            earnings = {
                "currency": {"$": "USD", "€": "EUR", "£": "GBP"}.get(earn_match.group(1), earn_match.group(5) or "USD"),
                "minimum": float(earn_match.group(2).replace(",", "")),
                "maximum": float(earn_match.group(4).replace(",", "")),
                "basis": "Countik openbare schatting per gesponsorde post.",
            }
        except ValueError:
            pass

    return {
        "profile": {
            "followers": number_after("Total Followers"),
            "likes": number_after("Total Likes"),
            "videos": number_after("Total Videos") if number_after("Total Videos") is not None else number_after("Videos"),
            "following": number_after("Following"),
        },
        "averages": {
            "views": number_after("Avg. Views") if number_after("Avg. Views") is not None else number_after("Average Views"),
            "likes": number_after("Avg. Likes") if number_after("Avg. Likes") is not None else number_after("Average Likes"),
            "comments": number_after("Avg. Comments") if number_after("Avg. Comments") is not None else number_after("Average Comments"),
            "shares": number_after("Avg. Shares") if number_after("Avg. Shares") is not None else number_after("Average Shares"),
        },
        "rates": {
            "overall": number_after("Overall Engagement", True) if number_after("Overall Engagement", True) is not None else number_after("Total Engagement Rate", True),
            "likes": number_after("Likes Rate", True),
            "comments": number_after("Comments Rate", True),
            "shares": number_after("Shares Rate", True),
        },
        "average_engagement_last_10": average_last_ten,
        "estimated_sponsored_post_earnings": earnings,
        "hashtags": hashtags[:20],
        "mentions": mentions[:20],
        "raw_excerpt": clean[:12000],
    }


def extract_countik_cards(page, username):
    results = {}
    try:
        cards = page.locator("a[href]").evaluate_all("""els => els.map(a => {
            let n = a, best = a;
            for (let i=0; i<8 && n; i++, n=n.parentElement) {
                const t = (n.innerText || '').trim();
                if (t.length > (best.innerText || '').trim().length && t.length < 2600) best = n;
            }
            const video = best.querySelector('video');
            return {href:a.href, text:(best.innerText || '').trim(),
                    image:(best.querySelector('img') || {}).src || null,
                    video:video ? (video.currentSrc || video.src || null) : null};
        })""")
    except Exception:
        return results
    for card in cards:
        href = str(card.get("href") or "")
        match = re.search(r"/video/(\d{15,22})", href)
        if not match:
            continue
        vid = match.group(1)
        body = str(card.get("text") or "")
        def labelled(pattern, percent=False):
            found = re.search(pattern + r"\s*[:：]?\s*([0-9][0-9,.]*\s*[KMB]?\s*%?)", body, re.I)
            if not found:
                return None
            raw = found.group(1).strip()
            if percent:
                try:
                    return float(raw.replace("%", "").replace(",", "."))
                except ValueError:
                    return None
            return count_value(raw)
        caption_lines = []
        for line in body.splitlines():
            stripped = line.strip()
            if not stripped or re.fullmatch(r"(?:Sun|Mon|Tue|Wed|Thu|Fri|Sat),? .+", stripped, re.I):
                continue
            if re.fullmatch(r"(?:views?|likes?|comments?|shares?|hashtags?|saves?|downloads?|engagement\s+rate)\s*[:：]?\s*[0-9][0-9,.%KMB ]*", stripped, re.I):
                continue
            if stripped.lower() in ("countik.com", "play", "watch video"):
                continue
            caption_lines.append(stripped)
        caption = " ".join(caption_lines)
        caption = re.sub(r"\s+", " ", caption).strip()
        results[vid] = {
            "id": vid,
            "views": labelled(r"views?"),
            "likes": labelled(r"likes?"),
            "comments": labelled(r"comments?"),
            "shares": labelled(r"shares?"),
            "saves": labelled(r"saves?|bookmarks?"),
            "downloads": labelled(r"downloads?"),
            "engagement_rate": labelled(r"engagement\s+rate", True),
            "caption": caption[:900],
            "thumbnail": card.get("image"),
            "video": card.get("video"),
            "published_at": int(vid) >> 32,
            "url": href,
        }
    return {key: value for key, value in results.items()
            if any(value.get(field) is not None for field in ("views", "likes", "comments", "shares", "saves", "downloads", "engagement_rate"))}


def read_embed_feed(markup, username):
    """Read recent public videos from TikTok's profile embed state.

    TikTok changes script attribute ordering and the nesting of Frontity state;
    search all JSON script tags and recursively locate videoList collections.
    """
    markup = markup or ""
    states = []
    for match in re.finditer(r'<script\b([^>]*)>(.*?)</script\s*>', markup, re.I | re.S):
        attrs, body = match.group(1), match.group(2)
        if "FRONTITY" not in attrs.upper() and "videoList" not in body:
            continue
        try:
            parsed = json.loads(html.unescape(body).strip())
            if isinstance(parsed, (dict, list)):
                states.append(parsed)
        except (ValueError, TypeError):
            continue

    rows = {}
    stack = [(state, 0) for state in states]
    scanned = 0
    while stack and scanned < 30000:
        node, depth = stack.pop()
        scanned += 1
        if depth > 20:
            continue
        if isinstance(node, list):
            stack.extend((child, depth + 1) for child in node if isinstance(child, (dict, list)))
            continue
        if not isinstance(node, dict):
            continue
        video_list = node.get("videoList")
        if isinstance(video_list, list):
            for item in video_list:
                if not isinstance(item, dict):
                    continue
                vid = str(item.get("id") or item.get("itemId") or item.get("videoId") or "")
                if not re.fullmatch(r"\d{15,22}", vid):
                    continue
                author = str(item.get("authorUniqueId") or item.get("uniqueId") or username).lstrip("@")
                if author.lower() != username.lower():
                    continue
                stats = item.get("stats") or item.get("statistics") or {}
                stats = stats if isinstance(stats, dict) else {}
                plays_raw = item.get("playCount", stats.get("playCount", stats.get("viewCount")))
                plays = count_value(plays_raw)
                if isinstance(plays_raw, (int, float)) and plays_raw < 0:
                    plays = int(plays_raw) + (1 << 32)
                likes = count_value(item.get("diggCount", stats.get("diggCount", stats.get("likeCount"))))
                comments = count_value(item.get("commentCount", stats.get("commentCount")))
                shares = count_value(item.get("shareCount", stats.get("shareCount")))
                rows[vid] = {
                    "id": vid, "views": plays, "likes": likes, "comments": comments, "shares": shares,
                    "caption": str(item.get("desc") or item.get("description") or ""),
                    "thumbnail": item.get("coverUrl") or item.get("cover"),
                    "published_at": int(vid) >> 32,
                    "url": "https://www.tiktok.com/@%s/video/%s" % (author, vid),
                    "source": "TikTok openbare embed-feed",
                }
        stack.extend((child, depth + 1) for child in node.values() if isinstance(child, (dict, list)))

    # Last-resort ID discovery from public embed markup, without inventing counts.
    for match in re.finditer(r'/@([A-Za-z0-9._]+)/video/(\d{15,22})', markup):
        author, vid = match.group(1), match.group(2)
        if author.lower() == username.lower() and vid not in rows:
            rows[vid] = {
                "id": vid, "views": None, "likes": None, "comments": None, "shares": None,
                "caption": "", "thumbnail": None, "published_at": int(vid) >> 32,
                "url": "https://www.tiktok.com/@%s/video/%s" % (author, vid),
                "source": "TikTok openbare embed-link",
            }
    return list(rows.values())

def find_video(root, vid):
    stack = [(root, 0)]
    scanned = 0
    while stack and scanned < 18000:
        node, depth = stack.pop()
        scanned += 1
        if not isinstance(node, (dict, list)) or depth > 15:
            continue
        if isinstance(node, list):
            stack.extend((value, depth + 1) for value in node if isinstance(value, (dict, list)))
            continue
        if str(node.get("id") or node.get("itemId") or "") == vid and isinstance(
            node.get("stats") or node.get("statsV2") or node.get("statistics"), dict
        ):
            return node
        stack.extend((value, depth + 1) for value in node.values() if isinstance(value, (dict, list)))
    return None


def main():
    if len(sys.argv) < 3 or sys.argv[1] not in ("posts", "video", "countik"):
        output({"success": False, "error": "Invalid analytics helper request"})
    mode, target = sys.argv[1:3]
    if mode in ("posts", "countik"):
        username = target.strip().lstrip("@")
        if not re.fullmatch(r"[A-Za-z0-9._]{1,24}", username):
            output({"success": False, "error": "Invalid username"})
        url = ("https://countik.com/tiktok-analytics/user/" + quote(username)
               if mode == "countik" else "https://www.tiktok.com/@" + quote(username) + "?lang=en")
    else:
        vid = sys.argv[3] if len(sys.argv) > 3 else ""
        if not re.fullmatch(r"\d{10,30}", vid) or not re.fullmatch(
            r"https://(?:www\.)?tiktok\.com/@[A-Za-z0-9._]+/video/\d{10,30}(?:\?.*)?",
            target,
        ):
            output({"success": False, "error": "Invalid video url"})
        url = target
        username = url.split("/@")[1].split("/")[0]

    try:
        from playwright.sync_api import sync_playwright
    except Exception:
        output({"success": False, "error": "Playwright unavailable"})

    executable = os.environ.get("CHROMIUM_PATH") or shutil.which("chromium") or shutil.which("chromium-browser")
    posts = {}
    analytics = {}
    direct_item = None
    diagnostics = []
    try:
        with sync_playwright() as p:
            opts = {"headless": True, "args": ["--no-sandbox", "--disable-dev-shm-usage"]}
            if executable:
                opts["executable_path"] = executable
            browser = p.chromium.launch(**opts)
            context = browser.new_context(
                viewport={"width": 1280, "height": 900}, locale="en-US",
                timezone_id="Europe/Amsterdam",
            )
            page = context.new_page()
            page.set_default_timeout(9000)

            def receive(response):
                nonlocal direct_item
                request_url = response.url
                if mode == "countik":
                    if response.request.resource_type not in ("xhr", "fetch") or response.status != 200:
                        return
                    try:
                        data = response.json()
                    except Exception:
                        return
                    posts.update(walk_countik_items(data, username))
                    return
                if "tiktok.com" not in request_url or not any(
                    term in request_url for term in ("api/post/item_list", "/api/item_list/", "/api/item/detail/")
                ):
                    return
                if response.status != 200:
                    return
                try:
                    data = response.json()
                except Exception:
                    return
                if not isinstance(data, dict):
                    return
                posts.update(walk_items(data, username))
                if mode == "video" and direct_item is None:
                    direct_item = find_video(data, vid)

            page.on("response", receive)
            try:
                page.goto(url, wait_until="domcontentloaded", timeout=10000 if mode == "posts" else 15000)
            except Exception as exc:
                diagnostics.append(type(exc).__name__)
            if mode == "countik":
                # Countik renders its report and recent-post cards client-side.
                # Wait for the report hydration and progressively reveal lazy cards.
                try:
                    page.wait_for_load_state("networkidle", timeout=7000)
                except Exception:
                    pass
                page.wait_for_timeout(6500)
                for _ in range(3):
                    page.mouse.wheel(0, 1100)
                    page.wait_for_timeout(1300)
                page.wait_for_timeout(1800)
                analytics = extract_countik_analytics(page, username)
                state = script_state(page.content())
                posts.update(walk_countik_items(state, username))
                posts.update(walk_items(state, username))
                posts.update(extract_countik_cards(page, username))
            else:
                # TikTok hydrates the public profile feed asynchronously after
                # DOMContentLoaded. Give item_list XHR/fetch responses time to
                # arrive before reading page state or closing Chromium.
                if mode == "posts":
                    page.wait_for_timeout(1800)
                    page.mouse.wheel(0, 900)
                    page.wait_for_timeout(500)
                state = script_state(page.content())
                posts.update(walk_items(state, username))
            if mode == "video":
                direct_item = find_video(state, vid)
            if mode == "posts":
                user = profile_user(state)
                secuid = user.get("secUid") or user.get("sec_uid")
                if isinstance(secuid, str) and secuid:
                    try:
                        # Use the same public profile feed that the site loads.
                        query = {
                            "aid": "1988", "app_name": "tiktok_web",
                            "device_platform": "web_pc", "from_page": "user",
                            "count": "30", "cursor": "0", "secUid": secuid,
                        }
                        api = "https://www.tiktok.com/api/post/item_list/"
                        data = page.evaluate("""async ({url,params}) => {
                            const qs = new URLSearchParams(params);
                            const r = await fetch(url + '?' + qs.toString(), {credentials:'include'});
                            if (!r.ok) return null;
                            try { return await r.json(); } catch (_) { return null; }
                        }""", {"url": api, "params": query})
                        if isinstance(data, dict):
                            posts.update(walk_items(data, username))
                    except Exception as exc:
                        diagnostics.append(type(exc).__name__)
                if not posts:
                    try:
                        page.mouse.wheel(0, 1100)
                        page.wait_for_timeout(1300)
                        posts.update(walk_items(script_state(page.content()), username))
                    except Exception:
                        pass

                # TikTok's public profile embed exposes a recent-video list even
                # when the signed profile item_list endpoint returns an empty body.
                # Read that feed first, then open each public video page for its stats.
                if len(posts) < 10:
                    try:
                        embed_url = "https://www.tiktok.com/embed/@" + quote(username)
                        page.goto(embed_url, wait_until="domcontentloaded", timeout=9000)
                        page.wait_for_timeout(400)
                        shallow_rows = read_embed_feed(page.content(), username)
                        for shallow in shallow_rows[:5]:
                            vid = shallow["id"]
                            try:
                                page.goto(shallow["url"], wait_until="domcontentloaded", timeout=5000)
                                page.wait_for_timeout(250)
                                detail_state = script_state(page.content())
                                detailed = walk_items(detail_state, username).get(vid)
                                if detailed:
                                    # Prefer the detailed public counters, but keep
                                    # embed metadata when a field is omitted by TikTok.
                                    for key in ("views", "likes", "comments", "shares", "caption",
                                                "thumbnail", "published_at"):
                                        if detailed.get(key) is not None:
                                            shallow[key] = detailed[key]
                                    shallow["source"] = "TikTok openbare videopagina + embed"
                            except Exception as exc:
                                diagnostics.append("video_detail_" + type(exc).__name__)
                            if any(shallow.get(key) is not None
                                   for key in ("views", "likes", "comments", "shares")):
                                posts.setdefault(vid, shallow)
                    except Exception as exc:
                        diagnostics.append("embed_" + type(exc).__name__)
            browser.close()
    except Exception as exc:
        output({"success": False, "error": type(exc).__name__, "posts": list(posts.values()), "item": direct_item, "analytics": analytics})

    output({
        "success": bool(posts) if mode in ("posts", "countik") else isinstance(direct_item, dict),
        "posts": sorted(posts.values(), key=lambda x: -(x.get("published_at") or 0))[:60],
        "item": direct_item,
        "analytics": analytics,
        "source": "countik-public-page" if mode == "countik" else "tiktok-public-browser",
        "diagnostics": diagnostics,
    })


if __name__ == "__main__":
    main()
