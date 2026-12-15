<?php /* #?ini charset="utf-8"?

# The eZpedia Book (2026-12-14, owner order): every article as one PDF per language, built in the background by
# extension/ezpedia/bin/php/book.php (timer ezpedia-book.timer on the build node, or the cronjob part ezpediabook),
# served at /<siteaccess>/ezpedia/book. Admin: /wiki_admin/ezpedia/books.
[BookSettings]
Title=The eZpedia Book
Edition=2027/01
Version=v0.0.1.4
# The languages whose book is offered (owner 2026-12-14: the other books are almost all English text). A language
# that is off: /<siteaccess>/ezpedia/book redirects to the English book, the builder skips it (a build asked for it
# by name in the admin still runs, for checking), its files stay.
EnabledLanguages[]
EnabledLanguages[]=eng-US
# Optional rule, off with 0: a language is on as well when at least this share (0..1) of its last build's chapters
# were in its own language, e.g. MinTranslatedShare=0.5
MinTranslatedShare=0
# The host the books name for the online edition (cover, footer, chapter addresses, metadata) and the host links to
# the site's other names are rewritten to (owner 2026-12-14)
SiteHost=ezpedia.exponential.earth
SiteAliasHosts[]
SiteAliasHosts[]=ezpedia.se7enx.com
# Where the PDFs live on each node (default: download/ezpedia-book, a folder Velocity and the web server send themselves)
Directory=
# How /<siteaccess>/ezpedia/book answers: direct (the PDF from PHP, Content-Disposition with the file name), redirect
# (302 to the file under download/, sent by Velocity/nginx without PHP), auto (redirect under Velocity, which needs
# ~20 s to pass a 15 MB body from a PHP worker, measured 2026-12-14; direct under PHP-FPM: 0.16 s)
Delivery=auto
# A language whose content changed is built again at most this often (seconds); a rebuild asked in the admin is
# built at the next run of the builder whatever this says
MinRebuildAge=86400
# PHP of the child process of each language (default: the PHP running the builder)
PhpBinary=/opt/plesk/php/8.5/bin/php
# a book peaks at ~270 MB
MemoryLimit=1G
# Namespaces that are list pages, not articles
SkipNamespaces[]
SkipNamespaces[]=updated
SkipNamespaces[]=new
# How long browsers and shared caches keep a served PDF (seconds)
HTTPMaxAge=3600

*/ ?>
