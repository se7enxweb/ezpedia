# eZpedia

eZpedia is the community wiki of Exponential: documentation, tutorials, snippets
and solutions for the Exponential CMS, written by its community since 2007. It
runs on Exponential itself.

- Live site: https://ezpedia.exponential.earth/
- Mirror installation guide: https://ezpedia.exponential.earth/en/help/installation
- Quick installation: https://ezpedia.exponential.earth/en/project/ezpedia_quick_installation
- Downloads (daily database dump, var package and manifest): https://ezpedia.exponential.earth/download/

This repository holds the eZpedia-specific code: the site extensions with their
designs, and safe example settings for a mirror. The upstream project tree it
started from is described in [README.default.md](README.default.md).

## What is in this repository

Everything a mirror needs lives under `ezpublish_legacy/`:

| Path | Contents |
| --- | --- |
| `ezpublish_legacy/extension/ezpedia` | The eZpedia extension: the 2027 design (`design/ezpedia2027`), the Classic design (`design/ezpedia`), wiki templates, classes, modules, translations, the mirror export scripts (`bin/shell/exportMirrorDB.sh`, `bin/shell/exportMirrorVar.sh`, `bin/php/exportmirror.php`), the eZpedia Book builder (`bin/php/book.php`, `bin/shell/book_build.sh`, `lib/book/composer.json`) |
| `ezpublish_legacy/extension/wikidesign` | The base wiki design (`design/wiki`) |
| `ezpublish_legacy/extension/bcauthorconnect` | Author contact forms |
| `ezpublish_legacy/extension/bcfetchxml` | Template operator that fetches remote XML (recent activity feeds) |
| `ezpublish_legacy/extension/wrapoperator` | Template operator `wrap` |
| `ezpublish_legacy/settings/override/site.ini.append.php.example` | Global settings for a mirror |
| `ezpublish_legacy/settings/siteaccess/en/site.ini.append.php.example` | The English siteaccess (2027 design, Classic switch) |
| `ezpublish_legacy/settings/siteaccess/admin/site.ini.append.php.example` | The administration siteaccess |

The example settings contain no secrets, host names or keys: replace every
example value with your own. Real settings, `var/`, caches, logs and user data
are never committed here.

Extensions that are published as Composer packages are not copied here; a
mirror installs them with Composer:

- Included with Exponential 6.0.15: `ezoe`, `ezjscore`, `OWSimpleOperator`, `ezgmaplocation`
- Added for eZpedia: `se7enxweb/changelog`, `se7enxweb/str_replace`,
  `se7enxweb/syndication`, `se7enxweb/exp_share`, `se7enxweb/exp_sso`

Other directories of this repository (older copies of third-party extensions
and the upstream project files) are kept for history and are not needed for a
mirror.

## Requirements

- Exponential 6.0.15 (https://github.com/se7enxweb/exponential)
- PHP 8.x, 8.0 up to and including 8.6, with mysqli, gd or imagick, intl,
  mbstring, xml and zip, and Composer
- MariaDB 10.6 or newer, or MySQL 8.0 or newer
- A web server: Exponential Velocity, Apache or nginx
- curl, gzip, tar, sha256sum and jq

## Setting up a mirror

The full explanation of every step is the installation guide linked above.
The commands, run from an empty working directory:

```bash
# 1. Exponential 6.0.15
git clone https://github.com/se7enxweb/exponential.git ezpedia
cd ezpedia
composer install --no-dev

# 2. The eZpedia extensions and example settings
composer require --no-dev se7enxweb/changelog se7enxweb/str_replace se7enxweb/syndication se7enxweb/exp_share se7enxweb/exp_sso
git clone --depth 1 https://github.com/se7enxweb/ezpedia.git ../ezpedia-source
for e in ezpedia wikidesign bcauthorconnect bcfetchxml wrapoperator; do
  cp -a ../ezpedia-source/ezpublish_legacy/extension/$e extension/
done
for f in override/site.ini.append.php siteaccess/en/site.ini.append.php siteaccess/admin/site.ini.append.php; do
  mkdir -p settings/$(dirname $f)
  cp ../ezpedia-source/ezpublish_legacy/settings/$f.example settings/$f
done
# edit settings/override/site.ini.append.php: database password, host name, e-mail addresses

# 3. The newest matched pair: database dump + var package + manifest
BASE=https://ezpedia.exponential.earth/download
TS=$(curl -fsS "$BASE/" | grep -o 'ezpedia-mirror-manifest-[0-9]\{8\}-[0-9]\{4\}\.json' | sort -u | tail -n 1 | sed 's/^ezpedia-mirror-manifest-//; s/\.json$//')
curl -fO "$BASE/ezpedia-mirror-manifest-$TS.json"
curl -fO "$BASE/ezpedia_live-mirror-of-db-$TS.sql.gz"
curl -fO "$BASE/ezpedia-var-$TS.tar.gz"

# 4. Verify both files against the manifest (both lines must say OK)
jq -r '.pair[] | "\(.sha256)  \(.file)"' "ezpedia-mirror-manifest-$TS.json" | sha256sum -c -

# 5. Import the database (an empty database ezpedia with a user ezpedia) and unpack the storage files
zcat "ezpedia_live-mirror-of-db-$TS.sql.gz" | mysql -u ezpedia -p ezpedia
tar -xzf "ezpedia-var-$TS.tar.gz"

# 6. Permissions, admin password, autoloads, search index, caches
chown -R www-data:www-data var
php bin/php/expuserresetpassword.php admin --generate --apply
php bin/php/ezpgenerateautoloads.php --extension
php bin/php/updatesearchindex.php --clean
php bin/php/ezcache.php --clear-all
```

Then open `https://<your host>/en/`.

## The daily mirror package

Every day at 23:40 Pacific time eZpedia publishes a matched pair built from one
consistent database snapshot, and keeps the newest 30 pairs:

- `ezpedia_live-mirror-of-db-YYYYMMDD-HHMM.sql.gz`: the database dump, scrubbed
  of personal data and secrets (anonymous user names, no e-mail addresses,
  password hashes, sessions, keys or private messages)
- `ezpedia-var-YYYYMMDD-HHMM.tar.gz`: exactly the storage files the dump refers
  to, under `var/plain_site/storage`
- `ezpedia-mirror-manifest-YYYYMMDD-HHMM.json`: the consistency point, row
  counts and the SHA-256 checksum of both files; written last

Never mix files with different timestamps. The search index and the site
settings are not part of the package. The export scripts that build the pair
are in `ezpublish_legacy/extension/ezpedia/bin/`.

## License

- Code: GNU General Public License, version 2 or (at your option) any later
  version (GPLv2+). See [LICENSE](LICENSE).
- Content (the wiki articles in the database dump and the storage files): GNU
  Free Documentation License, version 1.3 or any later version (GFDL v1.3 or
  later). Copyright is assigned to the Exponential Foundation. A mirror must
  keep these license and copyright notices. See
  https://ezpedia.exponential.earth/en/about/license
