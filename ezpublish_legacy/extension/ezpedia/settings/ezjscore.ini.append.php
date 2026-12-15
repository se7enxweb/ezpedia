<?php /* #?ini charset="utf-8"?

# ezpedia2027 header search: suggestions while typing (public data, read with the visitor's own access)
[ezjscServer]
FunctionList[]=ezpediasearch

[ezjscServer_ezpediasearch]
Class=ezjscEzpediaSearch
# No Functions[]: the answer holds only names the visitor may already read, so anonymous visitors use it too

# ezpedia2027 notifications (2026-12-13): the bell's list and the popups, computed by rules; public data, no Functions[]
[ezjscServer]
FunctionList[]=ezpedianotify

[ezjscServer_ezpedianotify]
Class=ezpediaNotify

# ezpedia2027 "Updated" page (2026-12-13): the live update signature of the list; public data, no Functions[]
[ezjscServer]
FunctionList[]=ezpediaupdated

[ezjscServer_ezpediaupdated]
Class=ezjscEzpediaUpdated

# signed-in pages from the shared cache (2026-12-14): the visitor's own parts of a page, ezpedia2027-me.js
[ezjscServer]
FunctionList[]=ezpediame

[ezjscServer_ezpediame]
Class=ezjscEzpediaMe

*/ ?>
