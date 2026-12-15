#!/usr/bin/env bash
# The eZpedia Book on the build node (systemd ezpedia-se7enx-com-book.service, timer every 10 minutes; 2026-12-14):
#   1. build the languages that need it, one at a time, as the site user, nice 19, idle I/O
#      (extension/ezpedia/bin/php/book.php --queue --max=1, again until nothing is left)
#   2. after each book: copy every book (the PDF and its .json, by name) to the other nodes that serve the site; rsync's
#      quick check (size + time) copies only what changed, into a temporary name renamed at the end
#   3. purge Cloudflare's copy of each book built since the last purge (/<siteaccess>/ezpedia/book)
# Arguments: --force (every language, or those of --only, now), --only=eng-US,ger-DE. Peers: EZPEDIA_BOOK_PEERS (default "web").
set -u
ROOT=${EZPEDIA_ROOT:-$(cd "$(dirname "$0")/../../../.." && pwd)}
PHP=/opt/plesk/php/8.5/bin/php
USER_NAME=ze
DIR=download/ezpedia-book
PEERS="${EZPEDIA_BOOK_PEERS:-web}"
cd "$ROOT" || { echo "FAIL: no $ROOT"; exit 1; }
status=0

book() { nice -n 19 ionice -c 3 runuser -u "$USER_NAME" -- "$PHP" -d memory_limit=1G extension/ezpedia/bin/php/book.php -s en "$@"; }

copy_and_purge() {
    shopt -s nullglob
    local files=( "$DIR"/the-ezpedia-book-*.pdf )
    [ ${#files[@]} -eq 0 ] && return 0
    local peer f one out copied
    for peer in $PEERS; do
        if ! ssh -o BatchMode=yes -o ConnectTimeout=10 "$peer" "install -d -o $USER_NAME -g psacln -m 755 '$ROOT/$DIR'"; then
            echo "FAIL: $peer: cannot reach or create $DIR"; status=3; continue
        fi
        copied=0
        for f in "${files[@]}"; do
            for one in "$f" "$f.json"; do
                [ -f "$one" ] || continue
                out=$(nice -n 19 ionice -c 3 rsync -a --itemize-changes -e "ssh -o BatchMode=yes" "$one" "$peer:$ROOT/$DIR/" 2>&1) || { echo "FAIL: $peer: $one: $out"; status=3; continue; }
                if [ -n "$out" ]; then copied=$((copied + 1)); echo "copied to $peer: $(basename "$one")"; fi
            done
        done
        [ "$copied" -gt 0 ] && logger -t 7x-change "ezpedia-book: $copied book file(s) copied to $peer"
    done
    local mark="$DIR/.cloudflare-purged" uris=() sa
    for f in "${files[@]}"; do
        if [ ! -e "$mark" ] || [ "$f" -nt "$mark" ]; then
            sa=$(grep -o '"siteaccess": *"[a-z0-9_]*"' "$f.json" 2>/dev/null | grep -o '"[a-z0-9_]*"$' | tr -d '"')
            [ -n "$sa" ] && uris+=( "/$sa/ezpedia/book" )
        fi
    done
    if [ ${#uris[@]} -gt 0 ]; then
        if xsh network:cloudflare:purge --if-configured --from=ezpedia-book ezpedia.se7enx.com "${uris[@]}" > /dev/null 2>&1; then
            runuser -u "$USER_NAME" -- touch "$mark"
            echo "Cloudflare purged: ${uris[*]}"
        else
            echo "FAIL: Cloudflare purge of ${uris[*]}"; status=4
        fi
    fi
}

# --force: a request per language (all, or those of --only), then the queue takes them one by one
args=(); force=0; only=""
for a in "$@"; do
    case "$a" in
        --force) force=1 ;;
        --only=*) only="${a#--only=}"; args+=( "$a" ) ;;
        *) args+=( "$a" ) ;;
    esac
done
if [ "$force" = 1 ]; then
    if [ -n "$only" ]; then
        for l in ${only//,/ }; do book --request="$l"; done
    else
        book --request=all
    fi
fi

for i in $(seq 1 100); do
    out=$(book --queue --max=1 "${args[@]}" 2>&1)
    echo "$out"
    if echo "$out" | grep -q 'queue: 0 built, 0 failed'; then
        break
    fi
    echo "$out" | grep -q 'queue: 0 built, [1-9]' && status=2
    copy_and_purge
done
# books built by another runner (the cronjob part, a manual --build) reach the other nodes too
copy_and_purge
exit $status
