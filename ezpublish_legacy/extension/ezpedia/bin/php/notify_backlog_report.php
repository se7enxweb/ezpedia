<?php
/** eZpedia change notifications: what the pending (status 0) notification events are about, read-only. */
$db = eZDB::instance();
print_r( $db->arrayQuery( "SELECT c.identifier, COUNT(*) n, COUNT(DISTINCT e.data_int1) objects, MIN(v.modified) vmin, MAX(v.modified) vmax
  FROM eznotificationevent e JOIN ezcontentobject o ON o.id=e.data_int1
  JOIN ezcontentclass c ON c.id=o.contentclass_id AND c.version=0
  LEFT JOIN ezcontentobject_version v ON v.contentobject_id=e.data_int1 AND v.version=e.data_int2
  WHERE e.status=0 GROUP BY c.identifier" ) );
$r = $db->arrayQuery( "SELECT MIN(v.modified) a, MAX(v.modified) b FROM eznotificationevent e JOIN ezcontentobject_version v ON v.contentobject_id=e.data_int1 AND v.version=e.data_int2 WHERE e.status=0" );
echo date( 'c', $r[0]['a'] ), ' .. ', date( 'c', $r[0]['b'] ), "\n";
print_r( $db->arrayQuery( "SELECT COUNT(*) current_versions FROM eznotificationevent e JOIN ezcontentobject o ON o.id=e.data_int1 AND o.current_version=e.data_int2 WHERE e.status=0" ) );
print_r( $db->arrayQuery( "SELECT node_id, COUNT(*) n, SUM(user_id=134) mine FROM ezsubtree_notification_rule WHERE node_id IN (1,2,125) GROUP BY node_id" ) );
$t = eZContentObjectTreeNode::fetch( 125 ); echo "node 125 path=", $t->attribute( 'path_string' ), " hidden=", $t->attribute( 'is_hidden' ), " invisible=", $t->attribute( 'is_invisible' ), " children=", $t->attribute( 'children_count' ), "\n";
foreach ( $t->children() as $c ) echo "  ", $c->attribute( 'node_id' ), ' ', $c->attribute( 'name' ), ' [', $c->attribute( 'class_identifier' ), "]\n";
$cls = eZContentClass::fetchByIdentifier( 'wiki_article' );
foreach ( $cls->fetchAttributes() as $a ) echo "  attr ", $a->attribute( 'identifier' ), ' ', $a->attribute( 'data_type_string' ), ' req=', $a->attribute( 'is_required' ), "\n";
