# eZpedia

eZpedia is the community wiki of Exponential: documentation, tutorials,
snippets and solutions for the Exponential CMS, written by its community since
2007. It runs on Exponential itself.

- Live site: https://ezpedia.exponential.earth/
- Installation guide: https://ezpedia.exponential.earth/en/help/installation
- Quick installation: https://ezpedia.exponential.earth/en/project/ezpedia_quick_installation
- Downloads: https://ezpedia.exponential.earth/download/

## What this repository is

This repository is the eZpedia installation, ready to run: the complete
Exponential 6.0.15 site tree exactly as it is deployed for
ezpedia.exponential.earth, with every eZpedia extension and design in
`extension/`, the site's `composer.json` and `composer.lock`, and the site
settings as `*.example` files.

What is **not** in it, on purpose:

- `vendor/` and the extensions installed by Composer: `composer install` brings them back
- `var/` (content storage, caches, logs): the storage files come from the daily var package
- the database: it comes from the daily database dump
- real settings: every password, key, host name and e-mail address is removed;
  copy the `*.example` files and fill in your own values

The eZpedia-specific code lives in:

| Path | Contents |
| --- | --- |
| `extension/ezpedia` | The site extension: the 2027 design (`design/ezpedia2027`, the default), the Classic design (`design/ezpedia`), classes, modules, translations, the siteaccess list and design settings (`settings/`), the mirror export scripts (`bin/shell/exportMirrorDB.sh`, `bin/shell/exportMirrorVar.sh`, `bin/php/exportmirror.php`) and the eZpedia Book builder (`bin/php/book.php`) |
| `extension/wikidesign` | The wiki design both eZpedia designs build on |
| `extension/bcauthorconnect`, `bcfetchxml`, `wrapoperator`, `str_replace`, `changelog`, `bccontentdiffnotifications`, `bcsoapsearch`, `nusoap`, `nxc_social_networks` | Further extensions the live site runs |
| `settings/override/*.example`, `settings/siteaccess/*/*.example` | The site settings, without secrets |

The stock README of Exponential, as a fresh Exponential 6.0.15 installation ships it, is kept as
[README.default.md](README.default.md).

## Requirements

- PHP 8.x, 8.0 up to and including 8.6, with mysqli, gd or imagick, intl,
  mbstring, xml and zip
- Composer 2
- MariaDB 10.6 or newer (the dumps are made with MariaDB 10.11), or MySQL 8.0 or newer
- A web server that rewrites every request that is not a static file to
  `index.php`: Exponential Velocity, Apache or nginx
- curl, gzip, tar, sha256sum and jq
- About 2 GB of free disk space

## Quick start: run a mirror

```bash
# 1. Get the installation and its libraries
git clone https://github.com/se7enxweb/ezpedia.git ezpedia
cd ezpedia
composer install --no-dev

# 2. Settings: copy every example, then set your database and host name
find settings -name '*.example' | while read -r f; do cp -n "$f" "${f%.example}"; done
#    edit settings/override/site.ini.append.php: Password, SiteURL, AdminEmail, EmailSender

# 3. Download the newest matched pair: database dump + var package + manifest
BASE=https://ezpedia.exponential.earth/download
TS=$(curl -fsS "$BASE/" | grep -o 'ezpedia-mirror-manifest-[0-9]\{8\}-[0-9]\{4\}\.json' | sort -u | tail -n 1 | sed 's/^ezpedia-mirror-manifest-//; s/\.json$//')
mkdir -p ../ezpedia-download
curl -fo "../ezpedia-download/ezpedia-mirror-manifest-$TS.json" "$BASE/ezpedia-mirror-manifest-$TS.json"
curl -fo "../ezpedia-download/ezpedia_live-mirror-of-db-$TS.sql.gz" "$BASE/ezpedia_live-mirror-of-db-$TS.sql.gz"
curl -fo "../ezpedia-download/ezpedia-var-$TS.tar.gz" "$BASE/ezpedia-var-$TS.tar.gz"

# 4. Verify both files against the manifest (both lines must say OK)
(cd ../ezpedia-download && jq -r '.pair[] | "\(.sha256)  \(.file)"' "ezpedia-mirror-manifest-$TS.json" | sha256sum -c -)

# 5. Import the database into an empty database ezpedia (user ezpedia) and unpack the storage files
zcat "../ezpedia-download/ezpedia_live-mirror-of-db-$TS.sql.gz" | mysql -u ezpedia -p ezpedia
tar -xzf "../ezpedia-download/ezpedia-var-$TS.tar.gz"

# 6. Permissions, admin password, autoloads, search index, caches
chown -R www-data:www-data var
php bin/php/expuserresetpassword.php admin --generate --apply
php bin/php/ezpgenerateautoloads.php --extension
php bin/php/updatesearchindex.php --clean
php bin/php/ezcache.php --clear-all
```

Run the commands of steps 5 and 6 as the web server user (or add
`--allow-root-user` to the `php bin/php/...` commands when you run them as root).
Then open `https://<your host>/en/`; `/admin` is the administration. Every step is explained on the
installation guide, together with the database setup, the web server, cron
jobs and a script that keeps a mirror up to date every day.

## The daily mirror package

Every day at 23:40 Pacific time eZpedia publishes a matched pair built from one
consistent database snapshot, and keeps the newest 30 pairs:

- `ezpedia_live-mirror-of-db-YYYYMMDD-HHMM.sql.gz`: the database dump, scrubbed
  of personal data and secrets (anonymous user names; no e-mail addresses,
  password hashes, sessions, keys or private messages)
- `ezpedia-var-YYYYMMDD-HHMM.tar.gz`: exactly the storage files the dump refers
  to, under `var/plain_site/storage`
- `ezpedia-mirror-manifest-YYYYMMDD-HHMM.json`: the consistency point, row
  counts and the SHA-256 checksum of both files; written last

Never mix files with different timestamps. The search index is not part of the
package; step 6 builds it.

## License

- Code: GNU General Public License, version 2 or (at your option) any later
  version (GPLv2+). See [LICENSE](LICENSE); the Exponential copyright notices
  are in [LICENSE.md](LICENSE.md) and [COPYRIGHT.md](COPYRIGHT.md).
- Content (the articles in the database dump and the storage files): GNU Free
  Documentation License, version 1.3 or any later version (GFDL v1.3 or later).
  Copyright is assigned to the Exponential Foundation. A mirror must keep these
  license and copyright notices. See https://ezpedia.exponential.earth/en/about/license
