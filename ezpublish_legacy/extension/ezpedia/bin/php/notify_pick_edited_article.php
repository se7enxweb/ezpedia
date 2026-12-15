<?php
/** Prints the id of the most recently modified wiki_article with more than one version (for a render-only check). */
$r = eZDB::instance()->arrayQuery( "SELECT o.id FROM ezcontentobject o JOIN ezcontentclass c ON c.id=o.contentclass_id AND c.version=0 WHERE c.identifier='wiki_article' AND o.status=1 AND o.current_version>1 ORDER BY o.modified DESC LIMIT 1" );
echo $r ? $r[0]['id'] : 0, "\n";
