#!/usr/bin/env bash
# Verifies that every R_/F_/C_*.php page is listed in both index.php's nav
# and sitemap.xml, that neither lists a page that doesn't exist, and that
# links between pages point at real pages.
# Run from the repo root: ./tools/check_links.sh
set -euo pipefail
cd "$(dirname "$0")/.."

ls R_*.php F_*.php C_*.php | sed 's/\.php$//' | sort > /tmp/tirules_files.txt
# /search is a site page, not an R_/F_/C_ content page
grep -oE 'href="/[A-Za-z_]+"' index.php | sed -E 's/href="\///; s/"$//' | grep -vxF search | sort -u > /tmp/tirules_index_links.txt
grep -oE '<loc>https://tirules2\.com/[A-Za-z_]+</loc>' sitemap.xml | sed -E 's#<loc>https://tirules2\.com/##; s#</loc>##' | sort -u > /tmp/tirules_sitemap_links.txt

status=0

missing_from_index=$(comm -23 /tmp/tirules_files.txt /tmp/tirules_index_links.txt)
if [ -n "$missing_from_index" ]; then
    echo "Pages missing from index.php nav:"
    echo "$missing_from_index"
    status=1
fi

dangling_in_index=$(comm -13 /tmp/tirules_files.txt /tmp/tirules_index_links.txt)
if [ -n "$dangling_in_index" ]; then
    echo "index.php links to pages that don't exist:"
    echo "$dangling_in_index"
    status=1
fi

missing_from_sitemap=$(comm -23 /tmp/tirules_files.txt /tmp/tirules_sitemap_links.txt)
if [ -n "$missing_from_sitemap" ]; then
    echo "Pages missing from sitemap.xml:"
    echo "$missing_from_sitemap"
    status=1
fi

dangling_in_sitemap=$(comm -13 /tmp/tirules_files.txt /tmp/tirules_sitemap_links.txt)
if [ -n "$dangling_in_sitemap" ]; then
    echo "sitemap.xml links to pages that don't exist:"
    echo "$dangling_in_sitemap"
    status=1
fi

# Links between content pages must be absolute ("/R_combat") and match a page
# file exactly. Case matters: macOS ignores it locally, but production is Linux.
page_links=$(grep -oE 'href="[^"#]*' R_*.php F_*.php C_*.php pudding/*.php suffix.php | sed 's/href="//' \
    | grep -vE ':(https?:|mailto:|/?\.?/?$)' || true)

relative_links=$(echo "$page_links" | grep -vE ':/' || true)
if [ -n "$relative_links" ]; then
    echo "Page links missing a leading '/' (file:target):"
    echo "$relative_links"
    status=1
fi

broken_links=$(echo "$page_links" | grep -E ':/' | while IFS=: read -r file target; do
    grep -qxF "${target#/}" /tmp/tirules_files.txt || echo "$file:$target"
done)
if [ -n "$broken_links" ]; then
    echo "Page links to pages that don't exist (file:target):"
    echo "$broken_links"
    status=1
fi

# Each proof page (pudding/R_combat.php, served at /R_combat/pudding) needs its page.
orphan_puddings=$(for f in pudding/*.php; do [ -f "$(basename "$f")" ] || echo "$f"; done)
if [ -n "$orphan_puddings" ]; then
    echo "Proof pages with no matching page:"
    echo "$orphan_puddings"
    status=1
fi

# Homebrew pages (homebrew/, served at the root of homebrew.tirules2.com):
# each is listed on its home page, links to other homebrew pages exist, and links back to
# the main site point to existing pages.
ls homebrew/F_*.php | sed 's#^homebrew/##; s/\.php$//' | sort > /tmp/tirules_hb_files.txt
grep -oE 'href="/F_[A-Za-z0-9_]+"' homebrew/index.php | sed -E 's/href="\///; s/"$//' | sort -u > /tmp/tirules_hb_index.txt
hb_unlisted=$(comm -23 /tmp/tirules_hb_files.txt /tmp/tirules_hb_index.txt)
if [ -n "$hb_unlisted" ]; then
    echo "Homebrew pages missing from homebrew/index.php:"
    echo "$hb_unlisted"
    status=1
fi
hb_broken=$(grep -oE 'href="/[^"#]*' homebrew/*.php | sed 's/href="//' | grep -vE ':/(search)?$' \
    | while IFS=: read -r file target; do grep -qxF "${target#/}" /tmp/tirules_hb_files.txt || echo "$file:$target"; done)
if [ -n "$hb_broken" ]; then
    echo "Homebrew links to pages that don't exist (file:target):"
    echo "$hb_broken"
    status=1
fi
hb_main_broken=$(grep -oE 'href="https://tirules2\.com/[^"#]*' homebrew/*.php | sed 's/href="https:\/\/tirules2\.com\///' \
    | while IFS=: read -r file target; do [ -z "$target" ] || [ -f "${target}.php" ] || echo "$file:$target"; done)
if [ -n "$hb_main_broken" ]; then
    echo "Homebrew links to main-site pages that don't exist (file:target):"
    echo "$hb_main_broken"
    status=1
fi
rm -f /tmp/tirules_hb_files.txt /tmp/tirules_hb_index.txt

rm -f /tmp/tirules_files.txt /tmp/tirules_index_links.txt /tmp/tirules_sitemap_links.txt

if [ "$status" -eq 0 ]; then
    echo "OK: index.php, sitemap.xml, page links, and page files are consistent."
fi
exit $status
