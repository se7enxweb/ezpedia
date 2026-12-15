<?php
/**
 * The facts of a change notification mail (2026-12-13): {def $change = ezpedia_change( $object )} in
 * notification/ezsubtree_change.tpl. Compares the current version of an object with the version published before it
 * and returns who changed it, when, in which language and namespace, the change log message (a changelog attribute),
 * the size of the change and, per field, the changes of the kernel's diff engine (eZDiff, the same as the history
 * view's comparison) for text fields, or the old and new value of other fields. Long diffs are cut at
 * notification.ini [EzpediaChangeMail] MaxDiffChars; unchanged runs keep ContextChars around a change.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezpediaChangeMail
{
    const TEXT_TYPES = array( 'ezstring', 'eztext', 'ezxmltext' );

    function operatorList()
    {
        return array( 'ezpedia_change' );
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        return array( 'ezpedia_change' => array( 'object' => array( 'type' => 'object', 'required' => false, 'default' => null ) ) );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        $object = $namedParameters['object'] !== null ? $namedParameters['object'] : $operatorValue;
        $operatorValue = $object instanceof eZContentObject ? self::change( $object ) : false;
    }

    /** The previous published version: the newest archived version below the current one, null for a new object */
    public static function previousVersion( eZContentObject $object, $current )
    {
        $rows = eZPersistentObject::fetchObjectList( eZContentObjectVersion::definition(), null,
            array( 'contentobject_id' => $object->attribute( 'id' ),
                   'status' => eZContentObjectVersion::STATUS_ARCHIVED,
                   'version' => array( '<', (int)$current ) ),
            array( 'version' => 'desc' ), array( 'offset' => 0, 'length' => 1 ), true );
        return $rows ? $rows[0] : null;
    }

    public static function change( eZContentObject $object )
    {
        $ini = eZINI::instance( 'notification.ini' );
        $max = $ini->hasVariable( 'EzpediaChangeMail', 'MaxDiffChars' ) ? (int)$ini->variable( 'EzpediaChangeMail', 'MaxDiffChars' ) : 6000;
        $context = $ini->hasVariable( 'EzpediaChangeMail', 'ContextChars' ) ? (int)$ini->variable( 'EzpediaChangeMail', 'ContextChars' ) : 160;

        $new = $object->currentVersion();
        if ( !$new instanceof eZContentObjectVersion )
            return false;
        $old = self::previousVersion( $object, $new->attribute( 'version' ) );
        $language = $new->initialLanguageCode();
        $creator = $new->attribute( 'creator' );
        $node = $object->mainNode();
        $namespace = '';
        if ( $node )
        {
            $path = $node->attribute( 'path_array' );
            // the namespace is the node below the content root (/1/2/<namespace>/...)
            if ( isset( $path[2] ) && ( $ns = eZContentObjectTreeNode::fetch( (int)$path[2] ) ) )
                $namespace = $ns->attribute( 'name' );
        }

        $result = array( 'is_new' => $old === null,
                         'from_version' => $old ? (int)$old->attribute( 'version' ) : 0,
                         'to_version' => (int)$new->attribute( 'version' ),
                         'language' => $language,
                         'modifier' => $creator instanceof eZContentObject ? trim( preg_replace( '/\s+/u', ' ', $creator->attribute( 'name' ) ) ) : '',
                         'modifier_id' => (int)$new->attribute( 'creator_id' ),
                         'modified' => (int)$new->attribute( 'modified' ),
                         'namespace' => $namespace,
                         'node_id' => $node ? (int)$node->attribute( 'node_id' ) : 0,
                         'url_alias' => $node ? $node->attribute( 'url_alias' ) : '',
                         'changelog' => '',
                         'fields' => array(),
                         'changed_fields' => 0,
                         'added_words' => 0, 'removed_words' => 0,
                         'size_old' => 0, 'size_new' => 0,
                         'truncated' => false );

        $newMap = $new->dataMap();
        $oldMap = $old ? $old->dataMap() : array();
        $budget = $max;
        foreach ( $newMap as $identifier => $newAttr )
        {
            $type = $newAttr->attribute( 'data_type_string' );
            $classAttr = $newAttr->attribute( 'contentclass_attribute' );
            $name = $classAttr ? $classAttr->attribute( 'name' ) : $identifier;
            if ( $type === 'changelog' )
            {
                // the message of this edit: the changelog datatype starts it with "- based on version N"
                $lines = preg_split( '/\r?\n/', trim( (string)$newAttr->attribute( 'data_text' ) ) );
                $lines = array_filter( $lines, function ( $l ) { return !preg_match( '/^- (based on version|copy of|translation based on) /', trim( $l ) ); } );
                $result['changelog'] = trim( implode( "\n", $lines ) );
                continue;
            }
            $oldAttr = isset( $oldMap[$identifier] ) ? $oldMap[$identifier] : null;
            $newText = self::plain( $newAttr );
            $oldText = $oldAttr ? self::plain( $oldAttr ) : '';
            $result['size_new'] += mb_strlen( $newText );
            $result['size_old'] += mb_strlen( $oldText );
            if ( $oldText === $newText )
                continue;

            $field = array( 'name' => $name, 'identifier' => $identifier, 'type' => $type,
                            'segments' => array(), 'truncated' => false, 'added' => 0, 'removed' => 0 );
            $changes = array();
            if ( $oldAttr && in_array( $type, self::TEXT_TYPES, true ) && $classAttr )
            {
                $diff = $classAttr->diff( $oldAttr, $newAttr );
                if ( is_object( $diff ) && $diff->hasAttribute( 'changes' ) )
                    $changes = (array)$diff->attribute( 'changes' );
            }
            if ( !$changes )
            {
                if ( $oldText !== '' )
                    $changes[] = array( 'status' => 1, 'removed' => $oldText );
                if ( $newText !== '' )
                    $changes[] = array( 'status' => 2, 'added' => $newText );
            }
            foreach ( $changes as $c )
            {
                $s = (int)$c['status'];
                $t = (string)( $s === 0 ? $c['unchanged'] : ( $s === 1 ? $c['removed'] : $c['added'] ) );
                if ( $type === 'ezxmltext' )
                {
                    // the simplified XML of the diff engine as text: tags out, a line per block
                    $t = preg_replace( '#</(p|li|h[1-6]|tr|pre|literal|paragraph|header)>#i', "\n", $t );
                    $t = html_entity_decode( strip_tags( $t ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                    $t = preg_replace( array( '/[ \t]+/', '/\n\s*\n+/' ), array( ' ', "\n" ), $t );
                }
                if ( trim( $t ) === '' )
                    continue;
                if ( $s === 1 )
                    $field['removed'] += self::words( $t );
                if ( $s === 2 )
                    $field['added'] += self::words( $t );
                if ( $s === 0 && mb_strlen( $t ) > 2 * $context )
                    $t = mb_substr( $t, 0, $context ) . "\n[...]\n" . mb_substr( $t, -$context );
                if ( $budget <= 0 )
                {
                    $field['truncated'] = $result['truncated'] = true;
                    continue;
                }
                if ( mb_strlen( $t ) > $budget )
                {
                    $t = mb_substr( $t, 0, $budget ) . ' [...]';
                    $field['truncated'] = $result['truncated'] = true;
                }
                $budget -= mb_strlen( $t );
                $field['segments'][] = array( 'status' => $s, 'text' => $t );
            }
            // the engine gives a replacement as added then removed: the mail reads the old text first
            $seg = $field['segments'];
            for ( $i = 0; $i + 1 < count( $seg ); ++$i )
            {
                if ( $seg[$i]['status'] === 2 && $seg[$i + 1]['status'] === 1 )
                {
                    $tmp = $seg[$i]; $seg[$i] = $seg[$i + 1]; $seg[$i + 1] = $tmp; ++$i;
                }
            }
            $field['segments'] = $seg;
            $result['added_words'] += $field['added'];
            $result['removed_words'] += $field['removed'];
            $result['fields'][] = $field;
            ++$result['changed_fields'];
        }
        return $result;
    }

    /** A field as plain text: XML text without its tags (a line per paragraph), other fields their toString() */
    protected static function plain( eZContentObjectAttribute $attr )
    {
        if ( $attr->attribute( 'data_type_string' ) === 'ezxmltext' )
        {
            $xml = (string)$attr->attribute( 'data_text' );
            $xml = preg_replace( '#</(paragraph|header|li|tr|literal|section)>#', "\n", $xml );
            return trim( html_entity_decode( strip_tags( $xml ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
        }
        return trim( (string)$attr->toString() );
    }

    protected static function words( $text )
    {
        return count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
    }
}
