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
            if type(value) in (int, float) and value >= 0:
                return int(value)
            if isinstance(value, str) and value.isdigit():
                return int(value)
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


def extract_countik_cards(page, username):
    results = {}
    try:
        cards = page.locator("a[href*='/video/']").evaluate_all("""els => els.map(a => {
            let n = a, best = a;
            for (let i=0; i<7 && n; i++, n=n.parentElement) {
                const t = (n.innerText || '').trim();
                if (t.length > (best.innerText || '').trim().length && t.length < 1800) best = n;
            }
            return {href:a.href, text:(best.innerText || '').trim(),
                    image:(best.querySelector('img') || {}).src || null};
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
        def labelled(pattern):
            found = re.search(pattern + r"\s*[:：]?\s*([0-9][0-9,.]*\s*[KMB]?)", body, re.I)
            return count_value(found.group(1)) if found else None
        views, likes = labelled(r"views?"), labelled(r"likes?")
        comments, shares = labelled(r"comments?"), labelled(r"shares?")
        if any(v is not None for v in (views, likes, comments, shares)):
            results[vid] = {"id":vid, "views":views, "likes":likes, "comments":comments,
                            "shares":shares, "caption":body[:500], "thumbnail":card.get("image"),
                            "published_at":int(vid) >> 32}
    return results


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
        url = ("https://countik.com/tiktok-analytics/user/%40" + quote(username)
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
                page.goto(url, wait_until="domcontentloaded", timeout=15000)
            except Exception as exc:
                diagnostics.append(type(exc).__name__)
            if mode == "countik":
                page.wait_for_timeout(5000)
                for _ in range(2):
                    page.mouse.wheel(0, 900)
                    page.wait_for_timeout(900)
                state = script_state(page.content())
                posts.update(walk_countik_items(state, username))
                posts.update(walk_items(state, username))
                if not posts:
                    posts.update(extract_countik_cards(page, username))
            else:
                # TikTok hydrates the public profile feed asynchronously after
                # DOMContentLoaded. Give item_list XHR/fetch responses time to
                # arrive before reading page state or closing Chromium.
                if mode == "posts":
                    page.wait_for_timeout(4500)
                    page.mouse.wheel(0, 900)
                    page.wait_for_timeout(1200)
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
            browser.close()
    except Exception as exc:
        output({"success": False, "error": type(exc).__name__, "posts": list(posts.values()), "item": direct_item})

    output({
        "success": bool(posts) if mode in ("posts", "countik") else isinstance(direct_item, dict),
        "posts": sorted(posts.values(), key=lambda x: -(x.get("published_at") or 0))[:60],
        "item": direct_item,
        "source": "countik-public-page" if mode == "countik" else "tiktok-public-browser",
    })


if __name__ == "__main__":
    main()
