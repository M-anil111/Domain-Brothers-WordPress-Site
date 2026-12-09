#!/usr/bin/env python3
"""On-page SEO checklist for every page in the sitemaps, one row of pass/fail per page.

    python3 tools/onpage-audit.py https://beta.domainbrothers.com --out docs/ONPAGE_AUDIT.md

Focus keywords come from the repository (tools/seo-focus.json, tools/seo-tools-keywords.json and
the SSL catalog page); a page without one is reported as "no keyword". Domain listings and posts are
templates, so only a sample of each is fetched (--sample). Requests are sequential with a pause:
the staging host answers 508 under parallel load. Standard library only.

Checks (K = needs a focus keyword):
  K-title K-desc K-h1 K-first100 K-count(>=4) K-anchor (an internal link on another audited page
  uses the keyword as its text) | title<=60 desc 70..155 one-h1 heading-order og (title, description,
  image) canonical viewport | words>=300 internal-links>=3 external-link cta | img-alt img-format
  (WebP/AVIF/SVG) img-lazy (below the first two images) | schema (valid JSON-LD), breadcrumb schema,
  FAQ schema when the page has questions.
"""
from __future__ import annotations
import argparse, html, json, random, re, subprocess, sys, time, urllib.request, urllib.error
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urljoin, urlsplit

UA = "Mozilla/5.0 (compatible; db-onpage-audit/1.0)"
ROOT = Path(__file__).resolve().parent.parent
NS = "{http://www.sitemaps.org/schemas/sitemap/0.9}"

def fetch(url, tries=4):
    for i in range(tries):
        try:
            req = urllib.request.Request(url, headers={"User-Agent": UA})
            with urllib.request.urlopen(req, timeout=60) as r:
                return r.status, r.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            if e.code in (508, 503, 429) and i < tries - 1:
                time.sleep(6 * (i + 1)); continue
            return e.code, ""
        except Exception:
            time.sleep(4)
    return 0, ""

def keywords():
    kw = {}
    for slug, row in json.loads((ROOT / "tools/seo-focus.json").read_text()).items():
        kw["/" if slug == "home" else f"/{slug}/"] = row[0]
    pages = json.loads((ROOT / "tools/seo-tools-keywords.json").read_text()).get("pages", {})
    items = pages.items() if isinstance(pages, dict) else [(p.get("slug"), p) for p in pages]
    for slug, p in items:
        k = p.get("primary") or p.get("kw") or p.get("keyword") if isinstance(p, dict) else None
        if slug and k:
            kw[f"/domain-tools/{slug}/"] = k
    # Domain category pages: db-seo-meta-block.php sets the keyword to "<category name> domains".
    cats = ["adult", "automobile", "business", "education-non-profit", "entertainment", "featured", "finance-legal", "food-drinks",
            "health-fitness", "home-living", "international", "latest", "others", "shopping", "sports-recreation", "technology", "travel"]
    # The page names a category by its short term name ("Finance Domains for Sale" for finance-legal).
    short = {"finance-legal": "finance", "education-non-profit": "education", "food-drinks": "food", "health-fitness": "health",
             "home-living": "home", "sports-recreation": "sports", "others": "other"}
    for c in cats:
        kw[f"/domain-category/{c}/"] = short.get(c, c.replace("-", " ")) + " domains"
    for c, name in (("domain-news", "domain news"), ("top-domains", "top domains"), ("domain-guides", "domain guides")):
        kw[f"/category/{c}/"] = name
    php = ("define('ABSPATH',__DIR__);function esc_html($s){return $s;}function esc_attr($s){return $s;}function esc_url($s){return $s;}"
           "function home_url($p='/'){return $p;}function apply_filters($t,$v){return $v;}function add_action(){}function add_filter(){}"
           "require 'db-custom-blocks/db-hosting-catalog-block.php';$o=[];foreach(db_hc_seo() as $s=>$r){$o['/'.$s.'/']=$r['kw'];}echo json_encode($o);")
    try:
        kw.update(json.loads(subprocess.run(["php", "-r", php], cwd=ROOT, capture_output=True, text=True, timeout=30).stdout))
    except Exception as e:
        print("catalog keywords not read:", e, file=sys.stderr)
    return kw

class Page(HTMLParser):
    def __init__(self, base):
        super().__init__(convert_charrefs=True)
        self.base = base; self.host = urlsplit(base).netloc
        self.title = ""; self.meta = {}; self.canonical = ""; self.h = []; self.links = []; self.imgs = []
        self.ld = []; self.text = []; self._t = None; self._buf = []; self._skip = 0; self._a = None; self._main = 0
        self.buttons = 0; self.details = 0
    def handle_starttag(self, tag, a):
        a = dict(a)
        if tag in ("script", "style", "noscript", "template", "svg"):
            self._skip += 1
            if tag == "script" and a.get("type") == "application/ld+json":
                self._t = "ld"; self._buf = []
            return
        if tag == "title" and not self.title: self._t = "title"; self._buf = []
        elif tag == "meta":
            k = a.get("name") or a.get("property")
            if k: self.meta.setdefault(k.lower(), a.get("content", ""))
        elif tag == "link" and "canonical" in (a.get("rel") or ""): self.canonical = a.get("href", "")
        elif tag == "main": self._main += 1
        elif re.fullmatch(r"h[1-6]", tag): self._t = tag; self._buf = []
        elif tag == "a" and a.get("href"): self._a = [urljoin(self.base, a["href"]), "", self._main > 0, a.get("class", "")]
        elif tag == "img": self.imgs.append((a.get("src", "") or a.get("data-src", "") or a.get("data-lazy-src", ""), a.get("alt"), a.get("loading", ""), self._main > 0, bool(a.get("width") and a.get("height"))))
        elif tag == "form" and self._main: self.forms = getattr(self, "forms", 0) + 1
        elif tag == "button" and self._main: self.buttons += 1
        elif tag == "summary" and self._main: self.details += 1
    def handle_endtag(self, tag):
        if tag in ("script", "style", "noscript", "template", "svg"):
            if tag == "script" and self._t == "ld": self.ld.append("".join(self._buf)); self._t = None
            self._skip = max(0, self._skip - 1); return
        if tag == "title" and self._t == "title": self.title = " ".join("".join(self._buf).split()); self._t = None
        elif re.fullmatch(r"h[1-6]", tag) and self._t == tag: self.h.append((int(tag[1]), " ".join("".join(self._buf).split()))); self._t = None
        elif tag == "a" and self._a: self._a[1] = " ".join(self._a[1].split()); self.links.append(tuple(self._a)); self._a = None
        elif tag == "main": self._main = max(0, self._main - 1)
    def handle_data(self, d):
        if self._t in ("ld", "title") or (self._t and self._t.startswith("h")): self._buf.append(d)
        if self._skip: return
        if self._a: self._a[1] += d
        if self._main: self.text.append(d)

def norm(s): return re.sub(r"[^a-z0-9]+", " ", html.unescape(s or "").lower()).strip()

def audit(url, body, kw):
    p = Page(url); p.feed(body)
    text = " ".join(" ".join(p.text).split()); words = text.split(); n = norm(text)
    r = {}
    desc = p.meta.get("description", ""); h1 = [t for l, t in p.h if l == 1]
    if kw:
        k = norm(kw)
        r["K-title"] = k in norm(p.title); r["K-desc"] = k in norm(desc); r["K-h1"] = any(k in norm(t) for t in h1)
        r["K-first100"] = k in norm(" ".join(words[:100])); c = n.count(k); r["K-count"] = c >= 4; r["_count"] = c
    r["title<=60"] = 0 < len(p.title) <= 60; r["desc"] = 70 <= len(desc) <= 155
    r["one-h1"] = len(h1) == 1
    lv = [l for l, _ in p.h]; r["heading-order"] = all(b - a <= 1 for a, b in zip(lv, lv[1:])) and (not lv or lv[0] == 1 or 1 in lv)
    r["og"] = all(p.meta.get(x) for x in ("og:title", "og:description", "og:image"))
    r["canonical"] = bool(p.canonical); r["viewport"] = "viewport" in p.meta
    r["words>=300"] = len(words) >= 300
    host = urlsplit(url).netloc
    main = [l for l in p.links if l[2]]
    internal = {l[0].split("#")[0] for l in main if urlsplit(l[0]).netloc == host and l[0].split("#")[0].rstrip("/") != url.rstrip("/")}
    r["internal>=3"] = len(internal) >= 3
    r["external"] = any(urlsplit(l[0]).scheme in ("http", "https") and urlsplit(l[0]).netloc not in (host, "") for l in main)
    r["cta"] = p.buttons > 0 or any(re.search(r"btn|button|cta", l[3] or "") for l in main)
    mi = [i for i in p.imgs if i[3]]
    r["img-alt"] = all(i[1] is not None and (i[1].strip() or True) for i in mi) and all(i[1] is not None for i in mi)
    r["img-format"] = all(re.search(r"\.(webp|avif|svg)(\?|$)", i[0]) or i[0].startswith("data:") for i in mi if i[0])
    r["img-lazy"] = all(i[2] == "lazy" for i in mi[2:])
    r["_imgs"] = len(mi); r["_img_noalt"] = sum(1 for i in mi if i[1] is None); r["_img_old"] = sum(1 for i in mi if i[0] and not i[0].startswith("data:") and not re.search(r"\.(webp|avif|svg)(\?|$)", i[0]))
    r["_img_nodim"] = sum(1 for i in mi if not i[4]); r["_logos"] = sum(1 for i in p.imgs if "/assets/logos/" in i[0]); r["_forms"] = getattr(p, "forms", 0)
    types = set(); ok = True
    for raw in p.ld:
        try:
            d = json.loads(raw)
        except Exception:
            ok = False; continue
        stack = [d]
        while stack:
            x = stack.pop()
            if isinstance(x, list): stack += x
            elif isinstance(x, dict):
                t = x.get("@type"); types |= set(t if isinstance(t, list) else [t] if t else [])
                stack += [v for v in x.values() if isinstance(v, (dict, list))]
    r["schema"] = ok and bool(types); r["breadcrumb"] = "BreadcrumbList" in types or url.rstrip("/") == f"https://{host}"
    r["faq-schema"] = ("FAQPage" in types) if p.details >= 2 else True
    r["_types"] = sorted(types); r["_title"] = p.title; r["_desc_len"] = len(desc); r["_title_len"] = len(p.title); r["_h1"] = h1[:1]; r["_words"] = len(words)
    r["_anchors"] = {norm(l[1]) for l in p.links if urlsplit(l[0]).netloc == host and l[1]}
    r["_out"] = {(l[0].split("#")[0].split("?")[0], norm(l[1])) for l in p.links if urlsplit(l[0]).netloc == host and l[1]}
    return r

def main():
    ap = argparse.ArgumentParser(); ap.add_argument("base"); ap.add_argument("--out", default="docs/ONPAGE_AUDIT.md")
    ap.add_argument("--sample", type=int, default=15); ap.add_argument("--delay", type=float, default=0.7); ap.add_argument("--json", default="")
    a = ap.parse_args(); base = a.base.rstrip("/"); kwmap = keywords(); random.seed(7)
    urls = []
    st, idx = fetch(base + "/sitemap_index.xml")
    maps = [e.text for e in ET.fromstring(idx).iter(NS + "loc")] if st == 200 else []
    for m in maps:
        st, x = fetch(m)
        if st != 200: continue
        locs = [e.text.strip() for e in ET.fromstring(x).iter(NS + "loc")]
        if re.search(r"/(domain|post)-sitemap", m) and len(locs) > a.sample: locs = random.sample(locs, a.sample)
        urls += [(u, m.rsplit("/", 1)[1]) for u in locs]; time.sleep(a.delay)
    seen = set(); rows = []
    for u, src in urls:
        if u in seen: continue
        seen.add(u); st, body = fetch(u); time.sleep(a.delay)
        path = urlsplit(u).path or "/"; kw = kwmap.get(path)
        if st != 200: rows.append((u, src, kw, {"_status": st})); continue
        rows.append((u, src, kw, audit(u, body, kw))); print(len(rows), u, file=sys.stderr)
    # keyword used as anchor text on another audited page
    for u, src, kw, r in rows:
        if kw and "_out" in r:
            k = norm(kw); me = u.split("?")[0].rstrip("/")
            r["K-anchor"] = any(x[0].rstrip("/") == me and k in x[1] for uu, _, _, o in rows if uu != u for x in o.get("_out", set()))
    cols = ["K-title", "K-desc", "K-h1", "K-first100", "K-count", "K-anchor", "title<=60", "desc", "one-h1", "heading-order", "og", "canonical", "viewport", "words>=300", "internal>=3", "external", "cta", "img-alt", "img-format", "img-lazy", "schema", "breadcrumb", "faq-schema"]
    out = ["# On-page SEO checklist", "", f"Run against {base} on {time.strftime('%Y-%m-%d')}. `Y` pass, `N` fail, `-` not applicable (no focus keyword set). Domain listings and posts: a sample of {a.sample} each.", ""]
    tot = {c: [0, 0] for c in cols}
    out += ["| Page | Keyword | " + " | ".join(cols) + " | Pass |", "|---|---|" + "---|" * (len(cols) + 1)]
    for u, src, kw, r in rows:
        if "_status" in r: out.append(f"| {urlsplit(u).path} | | HTTP {r['_status']} |"); continue
        cells = []; ok = n = 0
        for c in cols:
            if c not in r: cells.append("-"); continue
            cells.append("Y" if r[c] else "N"); n += 1; ok += bool(r[c]); tot[c][0] += bool(r[c]); tot[c][1] += 1
        out.append(f"| {urlsplit(u).path} | {kw or ''} | " + " | ".join(cells) + f" | {ok}/{n} |")
    out += ["", "## Totals", "", "| Check | Pass | Of |", "|---|---|---|"] + [f"| {c} | {v[0]} | {v[1]} |" for c, v in tot.items()]
    (ROOT / a.out).write_text("\n".join(out) + "\n")
    if a.json:
        Path(a.json).write_text(json.dumps([{"url": u, "src": s, "kw": k, **{x: (sorted(y) if isinstance(y, set) else y) for x, y in r.items() if x != "_out" and x != "_anchors"}} for u, s, k, r in rows], indent=1))
    print("pages", len(rows), "written", a.out)

if __name__ == "__main__":
    main()
