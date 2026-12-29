<?php /* #?ini charset="iso-8859-1"?

[CronjobSettings]
# extension/ezpedia/cronjobs (the part "ecosystemfeeds", 2026-12-13)
ExtensionDirectories[]=ezpedia
Scripts[]
Scripts[]=workflow.php
Scripts[]=notification.php
#Scripts[]=linkcheck.php
Scripts[]=indexcontent.php
Scripts[]=subtreeexpirycleanup.php
Scripts[]=internal_drafts_cleanup.php

[CronjobPart-notification]
Scripts[]
Scripts[]=notification.php

[CronjobPart-indexcontent]
Scripts[]
Scripts[]=indexcontent.php

[CronjobPart-linkcheck]
Scripts[]
Scripts[]=linkcheck.php

[linkCheckSettings]
SiteURL[]
# SiteURL[]=http://asgard.sckcen.be:2280/wiki/en
# SiteURL[]=http://ezpedia.org/en
SiteURL[]=https://ezpedia.se7enx.com/en

[CronjobPart-updateviewcount]
Scripts[]
Scripts[]=updateviewcount.php

[CronjobPart-removeunactivatedusers]
Scripts[]
Scripts[]=removeunactivatedusers.php

[CronjobPart-googlesitemaps]
Scripts[]
Scripts[]=generate.php

# sitemap.xml with the addresses of the main host (wiki.ini [MainAddress] Host), 2026-12-29: instead of googlesitemaps
[CronjobPart-ezpediasitemap]
Scripts[]
Scripts[]=ezpediasitemap.php

# the main page's "Ecosystem" block: fetch the ecosystem news and blog feeds into a cache file (2026-12-13)
[CronjobPart-ecosystemfeeds]
Scripts[]
Scripts[]=ecosystemfeeds.php

# The eZpedia Book: build the PDF of every language that needs it (2026-12-14); on the build node the timer
# ezpedia-book.timer runs extension/ezpedia/bin/shell/book_build.sh instead, which also copies the PDFs to the other nodes
[CronjobPart-ezpediabook]
Scripts[]
Scripts[]=ezpediabook.php

*/ ?>
