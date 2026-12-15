#!/usr/bin/env bash
# Since 2026-12-14 the database dump and the var/ package are only built as a
# pair captured at one point in time (see exportMirrorEzpediaData.sh); building
# one alone would let them drift apart. This entry point is kept for the 2017
# name and runs the paired export. The 2017 script is kept as *.orig-2017.
exec "$(dirname "$(readlink -f "$0")")/exportMirrorEzpediaData.sh" "$@"
