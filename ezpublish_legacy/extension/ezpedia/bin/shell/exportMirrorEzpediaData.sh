#!/usr/bin/env bash
#
# exportMirrorEzpediaData.sh - the public eZpedia mirror pair, as in 2017:
# the database dump and the var/ package, now captured at ONE point in time.
#
# Restored 2026-12-14. The 2017 version (kept as .orig-2017) ran
# exportMirrorDB.sh, then exportMirrorVar.sh; the two were minutes apart and
# could disagree. Now:
#   1. extension/ezpedia/bin/php/exportmirror.php opens one transaction
#      (START TRANSACTION WITH CONSISTENT SNAPSHOT) and, from that snapshot,
#      writes the allow-listed, scrubbed dump AND copies exactly the storage
#      files the dump references; any referenced file newer than the
#      consistency point, changed while copied, or removed after it aborts.
#   2. users' email addresses are replaced wherever they occur; a leak gate
#      rejects the dump on any user email/hash, configured secret or PEM key.
#   3. the pair is verified: every file referenced by the capture is in the
#      package with the same sha256, no file in the package is newer than the
#      consistency point, and nothing else is in it.
#   4. publish: both files and a manifest (GTID, time, counts, sha256 of both)
#      share one timestamp, the consistency point:
#        download/ezpedia_live-mirror-of-db-YYYYMMDD-HHMM.sql.gz
#        download/ezpedia-var-YYYYMMDD-HHMM.tar.gz
#        download/ezpedia-mirror-manifest-YYYYMMDD-HHMM.json   (written last)
#      All three are built as hidden tmp files and renamed together at the end;
#      if any step fails nothing is published.
#   5. retention: the newest KEEP restored pairs; files from before 2026-12-14
#      (download/vintage) are never touched.
#
# Scheduled by ezpedia-mirror-export.timer on cluster (daily 23:40, as 2019),
# which also copies the series to web's download/.

set -euo pipefail

siteRoot="$(cd "$(dirname "$(readlink -f "$0")")/../../../.." && pwd)"
cd "$siteRoot"
self="$siteRoot/extension/ezpedia/bin/shell/exportMirrorEzpediaData.sh"

if [ "$(id --user)" -eq 0 ]; then
  owner="$(stat -c %U "$siteRoot")"
  echo "INFO: Switching to user $owner..."
  exec runuser -u "$owner" -- "$self" "$@"
fi

DBPREFIX="ezpedia_live"
site='ezpedia'; dir='var'
KEEP="${MIRROR_KEEP:-30}"
TRIES="${MIRROR_TRIES:-3}"
FIRST_RESTORED_DAY=20261214
php="$(command -v php)"

mkdir -p download
exec 9>"download/.${site}-mirror.lock"
flock -n 9 || { echo "ERROR: another export is running" 1>&2; exit 1; }

umask 077
work="$(mktemp -d "${RUNTIME_DIRECTORY:-${TMPDIR:-/tmp}}/ezpedia-mirror.XXXXXX")"
tmps=()
cleanup() { rm -rf "$work"; for f in "${tmps[@]}"; do rm -f "$f"; done; }
trap cleanup EXIT

# ---- 1. consistent capture (retried if storage moved during it) -------------
try=1
while :; do
  rm -rf "$work/cap"; mkdir "$work/cap"
  set +e; "$php" -d memory_limit=1G extension/ezpedia/bin/php/exportmirror.php "$work/cap"; rc=$?; set -e
  [ "$rc" -eq 0 ] && break
  if [ "$rc" -eq 3 ] && [ "$try" -lt "$TRIES" ]; then
    echo "INFO: storage changed during capture, retrying in 60s ($try/$TRIES)"; try=$((try+1)); sleep 60; continue
  fi
  logger -t 7x-change "ezpedia mirror capture FAILED (rc $rc), nothing published"
  exit 1
done
cap="$work/cap"; raw="$cap/mirror.sql"
T=$("$php" -r '$c=json_decode(file_get_contents($argv[1]),true); echo $c["consistency_point_epoch"];' "$cap/capture.json")
TS=$(date -d "@${T%.*}" +"%Y%m%d-%H%M")   # local time of the consistency point, as the 2019 names

# Credentials for the gate's lookups (0600 option file, never argv or log).
db_access_ini="settings/override/site.ini"
ini() { grep -E -e "^$1=" "$db_access_ini" | head -1 | cut --only-delimited -d "=" -f 2-; }
password=$(ini Password)
cnf="$work/my.cnf"
printf '[client]\nuser=%s\npassword="%s"\nhost=%s\n' "$(ini User)" "$password" "$(ini Server)" > "$cnf"
[ -n "$(ini Port)" ] && printf 'port=%s\n' "$(ini Port)" >> "$cnf"
q() { "$(command -v mariadb || command -v mysql)" --defaults-extra-file="$cnf" -N -B "$(ini Database)" -e "$1"; }

# ---- 2. scrub users' email addresses wherever they occur, then the leak gate --
emails="$work/emails.txt"
q "SELECT DISTINCT LOWER(TRIM(email)) FROM ezuser WHERE email LIKE '%@%'" > "$emails" || true
if [ -s "$emails" ]; then
  EMAILS="$emails" perl -i -pe '
    BEGIN { open my $f, "<", $ENV{EMAILS} or die; my @e = map { chomp; quotemeta } grep { /\S/ } <$f>;
            @e = sort { length($b) <=> length($a) } @e; $re = join "|", @e; }
    s/(?<![A-Za-z0-9._%+-])(?:$re)(?![A-Za-z0-9-])/email-removed\@example.invalid/gio;' "$raw"
fi

pat="$work/forbidden.txt"
{
  cat "$emails"
  q "SELECT password_hash FROM ezuser WHERE LENGTH(password_hash) >= 16"
  printf '%s\n' "$password"
  # Every password/secret/key/token value set in the site's own settings.
  grep -rhoiE '^[[:space:]]*[A-Za-z0-9_]*(pass(word)?|secret|key|token|salt|credential)[A-Za-z0-9_]*(\[[^]]*\])?[[:space:]]*=[[:space:]]*[^[:space:]].*$' \
       settings/override settings/siteaccess 2>/dev/null \
    | sed -E 's/^[^=]*=[[:space:]]*//; s/[[:space:]]+$//; s/^"(.*)"$/\1/' \
    | grep -viE '^(true|false|enabled|disabled|yes|no|none|null|[0-9]{1,7})$' \
    | awk 'length($0) >= 10'
} | sort -u | grep -v '^$' > "$pat" || true
if [ -s "$pat" ] && LC_ALL=C grep -qF -f "$pat" "$raw"; then
  echo "ERROR: dump contains a user email, password hash or configured secret" 1>&2
  logger -t 7x-change "ezpedia mirror $TS REJECTED by leak gate, nothing published"; exit 1
fi
if grep -qE -e '-----BEGIN ([A-Z]+ )?PRIVATE KEY-----' "$raw"; then
  echo "ERROR: dump contains a private key" 1>&2
  logger -t 7x-change "ezpedia mirror $TS REJECTED by leak gate (private key), nothing published"; exit 1
fi
if [ -d "$cap/var-tree" ] && find "$cap/var-tree" -type f -print0 | xargs -0r grep -lE -e '-----BEGIN ([A-Z]+ )?PRIVATE KEY-----' | grep -q .; then
  echo "ERROR: a storage file contains a private key" 1>&2; exit 1
fi

# ---- 3. build both packages, verify the pair --------------------------------
dbFile="download/${DBPREFIX}-mirror-of-db-$TS.sql.gz"
varFile="download/$site-$dir-$TS.tar.gz"
manFile="download/$site-mirror-manifest-$TS.json"
for f in "$dbFile" "$varFile" "$manFile"; do
  [ -e "$f" ] && { echo "ERROR: $f exists already" 1>&2; exit 1; }
done
dbTmp="download/.$(basename "$dbFile").tmp.$$"; varTmp="download/.$(basename "$varFile").tmp.$$"; manTmp="download/.$(basename "$manFile").tmp.$$"
tmps=("$dbTmp" "$varTmp" "$manTmp")

gzip -9 -c "$raw" > "$dbTmp"; gzip -t "$dbTmp"
mkdir -p "$cap/var-tree"
( cd "$cap/var-tree" && find . -type f | sed 's#^\./##' | LC_ALL=C sort > "$work/varlist.txt" )
tar --dereference -zcf "$varTmp" --owner=0 --group=0 --numeric-owner --mode='u+rwX,go+rX,go-w' \
    -C "$cap/var-tree" -T "$work/varlist.txt"
gzip -t "$varTmp"

# Verify from the finished package itself: unpack it and compare.
mkdir "$work/verify"; tar -xzf "$varTmp" -C "$work/verify"
"$php" -r '
  $c = json_decode(file_get_contents($argv[1]), true); $T = (float)$c["consistency_point_epoch"];
  $want = $c["files"]; $root = $argv[2]; $bad = 0; $seen = array();
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($root) + 1);
    $seen[$rel] = 1;
    if (!$f->isFile()) { fwrite(STDERR, "VERIFY: not a regular file: $rel\n"); $bad++; continue; }
    if (!isset($want[$rel])) { fwrite(STDERR, "VERIFY: unexpected file in package: $rel\n"); $bad++; continue; }
    if (hash_file("sha256", $f->getPathname()) !== $want[$rel]["sha256"]) { fwrite(STDERR, "VERIFY: checksum differs: $rel\n"); $bad++; }
    if ($f->getMTime() > $T) { fwrite(STDERR, "VERIFY: newer than consistency point: $rel\n"); $bad++; }
  }
  foreach ($want as $rel => $x) if (!isset($seen[$rel])) { fwrite(STDERR, "VERIFY: referenced file missing from package: $rel\n"); $bad++; }
  // Every file path the dump references (ezimagefile.filepath) is in the package.
  $sql = gzopen($argv[3], "r"); $refs = 0;
  while (($l = gzgets($sql)) !== false) {
    if (strpos($l, "INSERT INTO `ezimagefile`") !== 0) continue;
    preg_match_all("#\x27(var/[^\x27]+)\x27#", $l, $m);
    foreach ($m[1] as $rel) { $refs++; if (!isset($seen[$rel])) { fwrite(STDERR, "VERIFY: dump references a file not in the package: $rel\n"); $bad++; } }
  }
  fwrite(STDERR, "INFO: pair verified: ".count($seen)." files, $refs image references, $bad problems\n");
  exit($bad ? 1 : 0);
' "$cap/capture.json" "$work/verify" "$dbTmp" || {
  logger -t 7x-change "ezpedia mirror $TS FAILED pair verification, nothing published"; exit 1; }

# ---- 4. manifest, then publish all three together ---------------------------
"$php" -r '
  $c = json_decode(file_get_contents($argv[1]), true); unset($c["files"]);
  $m = array("name" => "eZpedia public mirror", "timestamp" => $argv[2]) + $c;
  $m["pair"] = array();
  foreach (array(array($argv[3], $argv[4]), array($argv[5], $argv[6])) as $x)
    $m["pair"][] = array("file" => basename($x[1]), "bytes" => filesize($x[0]), "sha256" => hash_file("sha256", $x[0]));
  $m["var_files"] = (int)$argv[7];
  $m["note"] = "Database dump and var package were captured from one transaction snapshot; every storage file the dump references is in the package, none is newer than the consistency point. Personal data, secrets and site-private tables are left out or blanked.";
  echo json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
' "$cap/capture.json" "$TS" "$dbTmp" "$dbFile" "$varTmp" "$varFile" "$(wc -l < "$work/varlist.txt")" > "$manTmp"

chmod 0644 "$dbTmp" "$varTmp" "$manTmp"
mv -f "$dbTmp" "$dbFile"; mv -f "$varTmp" "$varFile"; mv -f "$manTmp" "$manFile"
tmps=()

# ---- 5. retention ------------------------------------------------------------
mapfile -t stamps < <(ls -1 download/ | sed -nE "s/^$site-mirror-manifest-([0-9]{8}-[0-9]{4})\.json$/\1/p" \
                      | awk -v d="$FIRST_RESTORED_DAY" 'substr($0,1,8)+0 >= d' | sort -r)
if [ "${#stamps[@]}" -gt "$KEEP" ]; then
  for s in "${stamps[@]:$KEEP}"; do
    for f in "download/${DBPREFIX}-mirror-of-db-$s.sql.gz" "download/$site-$dir-$s.tar.gz" "download/$site-mirror-manifest-$s.json"; do
      [ -e "$f" ] || continue
      if [ -x /usr/local/sbin/7x-rm ]; then
        /usr/local/sbin/7x-rm --approved "ezpedia mirror retention (keep $KEEP pairs)" "$f" || rm -f "$f"
      else
        rm -f "$f"
      fi
      logger -t 7x-change "ezpedia mirror retention removed $f"
    done
  done
fi

logger -t 7x-change "ezpedia mirror pair published: $dbFile + $varFile + $manFile (consistency point $T)"
echo ""
echo "Database File:         $dbFile"
echo "Var Directory Package: $varFile"
echo "Manifest:              $manFile"
echo ""
# End
