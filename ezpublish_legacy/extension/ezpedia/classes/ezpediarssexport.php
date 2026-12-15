<?php
/**
 * ezpedia's RSS export: the "updated pages" feed of the listed access URLs.
 * Ported 2026-12-09 from the kernel class override in extension/ezpedia (no kernel override any more).
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaRSSExport extends eZRSSExport
{
    static function definition()
    {
        $def = parent::definition();
        $def['class_name'] = 'ezpediaRSSExport';
        return $def;
    }

    static function fetch( $id, $asObject = true, $status = eZRSSExport::STATUS_VALID )
    {
        return eZPersistentObject::fetchObject( self::definition(), null, array( 'id' => (int)$id, 'status' => (int)$status ), $asObject );
    }

    static function fetchByName( $access_url, $asObject = true )
    {
        return eZPersistentObject::fetchObject( self::definition(),
                                                null,
                                                array( 'access_url' => $access_url,
                                                       'active' => 1,
                                                       'status' => eZRSSExport::STATUS_VALID ),
                                                $asObject );
    }

    static function fetchUpdatedByName( $access_url, $asObject = true )
    {
        return self::fetchByName( $access_url, $asObject );
    }

    /**
     * The exports served as "updated pages" feeds (rss/updated/<name>, and rss/feed/<name> gives the same document).
     * The page heads (pagelayout.tpl of both designs) and wikidesign full/wiki_namespace.tpl keep the same list.
     *
     * @return array of access URLs
     */
    static function updatedFeedNames()
    {
        return array( 'ez','solution','project','historical','updated', 'changelog', 'about', 'discussion', 'snippet', 'learning' );
    }

    function rssXmlContent()
    {

        try
        {
            if( in_array( $this->attribute( 'access_url' ), self::updatedFeedNames() ) ) {
               // the "updated pages" feed: summaries of the newest items (rss/updated caches it)
               $feed = $this->buildUpdatedFeed();
               return $feed['xml'];
            } else {

            switch ( $this->attribute( 'rss_version' ) )
            {
                case '1.0':
                {
                    return $this->generateFeed( 'rss1' );
                } break;

                case '2.0':
                {
                    return $this->generateFeed( 'rss2' );
                } break;

                case 'ATOM':
                {
                    return $this->generateFeed( 'atom' );
                } break;

                default:
                {
                    return null;
                } break;
            }

            }
        }
        catch ( ezcFeedException $e )
        {
            return '<?xml version="1.0" encoding="utf-8"?><feed xmlns="http://www.w3.org/2005/Atom" xml:lang=""><title>The RSS feed you were trying to access contains some errors and cannot be generated: ' . $e->getMessage() . ' Please contact the webmaster.</title></feed>';
        }

        return null;
    }

    /**
     * The "updated pages" feed as a DOMDocument (kept for callers of the old method).
     */
    function fetchUpdatedRSS2_0( $id = null )
    {
        if ( $id != null )
        {
            $rssExport = ezpediaRSSExport::fetch( $id );
            return $rssExport ? $rssExport->fetchUpdatedRSS2_0() : null;
        }
        $feed = $this->buildUpdatedFeedDocument();
        return $feed['document'];
    }

    /**
     * The "updated pages" feed as a string plus the time of its newest item.
     *
     * @param string $format 'rss2' (RSS 2.0) or 'atom' (Atom 1.0, RFC 4287)
     * @return array( 'xml' => string, 'last_modified' => int, 'items' => int )
     */
    function buildUpdatedFeed( $format = 'rss2' )
    {
        $feed = $format === 'atom' ? $this->buildUpdatedAtomDocument() : $this->buildUpdatedFeedDocument();
        return array( 'xml' => trim( $feed['document']->saveXML() ),
                      'last_modified' => $feed['last_modified'],
                      'items' => $feed['items'] );
    }

    /**
     * How many items the "updated pages" feed lists: the export's "number of objects" (50 for ezpedia's feeds),
     * [RSSSettings] UpdatedFeedLimit when set, never more than 100.
     */
    function updatedFeedLimit()
    {
        $ini = eZINI::instance();
        $limit = (int)$this->attribute( 'number_of_objects' );
        if ( $ini->hasVariable( 'RSSSettings', 'UpdatedFeedLimit' ) && (int)$ini->variable( 'RSSSettings', 'UpdatedFeedLimit' ) > 0 )
            $limit = (int)$ini->variable( 'RSSSettings', 'UpdatedFeedLimit' );
        if ( $limit <= 0 )
            $limit = 50;
        return min( $limit, 100 );
    }

    /**
     * One cheap query that changes whenever the feed's content can change: the newest modification, the number of
     * published objects and the number of hidden locations under the export's sources, plus the export's own
     * modification time. The feed view keys its cache on it, so a publish, a removal or a hide shows at once.
     *
     * @return array( 'key' => string, 'newest' => int )
     */
    function updatedFeedSignature()
    {
        $db = eZDB::instance();
        $sources = eZRSSExportItem::fetchFilteredList( array( 'rssexport_id' => $this->ID, 'status' => $this->Status ) );
        $conditions = array();
        $parts = array( 'export:' . (int)$this->attribute( 'modified' ), 'limit:' . $this->updatedFeedLimit() );
        foreach ( (array)$sources as $source )
        {
            $node = eZContentObjectTreeNode::fetch( (int)$source->SourceNodeID, false, false );
            if ( !is_array( $node ) )
                continue;
            $path = $db->escapeString( $node['path_string'] );
            $condition = '( o.contentclass_id = ' . (int)$source->ClassID .
                         " AND t.path_string LIKE '" . $path . "%' AND t.node_id <> " . (int)$node['node_id'];
            if ( !(int)$source->Subnodes )
                $condition .= ' AND t.depth = ' . ( (int)$node['depth'] + 1 );
            $conditions[] = $condition . ' )';
            $parts[] = 'source:' . (int)$source->SourceNodeID . '/' . (int)$source->ClassID . '/' . (int)$source->Subnodes;
        }
        $newest = 0;
        if ( $conditions )
        {
            $rows = $db->arrayQuery( 'SELECT MAX( o.modified ) AS newest, COUNT( * ) AS objects, SUM( t.is_invisible ) AS hidden
                                      FROM ezcontentobject o, ezcontentobject_tree t
                                      WHERE t.contentobject_id = o.id AND o.status = ' . eZContentObject::STATUS_PUBLISHED . '
                                        AND ( ' . implode( ' OR ', $conditions ) . ' )' );
            if ( is_array( $rows ) && isset( $rows[0] ) )
            {
                $newest = (int)$rows[0]['newest'];
                $parts[] = 'newest:' . $newest . '/objects:' . (int)$rows[0]['objects'] . '/hidden:' . (int)$rows[0]['hidden'];
            }
        }
        return array( 'key' => md5( implode( '|', $parts ) ), 'newest' => $newest );
    }

    /**
     * Plain text of an attribute's stored value, cut at a word near $length characters. The feed carries a summary:
     * rendering every article body through the XML output templates made the feed slow (17 s cold) and large (545 KB).
     */
    static function plainTextSummary( $attribute, $length )
    {
        if ( !$attribute instanceof eZContentObjectAttribute )
            return '';
        $text = (string)$attribute->attribute( 'data_text' );
        if ( $attribute->attribute( 'data_type_string' ) === 'ezxmltext' )
        {
            // block elements become spaces, then every tag goes
            $text = preg_replace( '#<(/?)(paragraph|header|li|td|th|line|section|literal|table|tr|ul|ol)\b#i', ' <$1$2', $text );
            $text = html_entity_decode( strip_tags( $text ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
        }
        $text = trim( preg_replace( '/\s+/u', ' ', $text ) );
        if ( $length > 0 && mb_strlen( $text, 'UTF-8' ) > $length )
        {
            $cut = mb_substr( $text, 0, $length, 'UTF-8' );
            $space = mb_strrpos( $cut, ' ', 0, 'UTF-8' );
            if ( $space !== false && $space > $length * 0.6 )
                $cut = mb_substr( $cut, 0, $space, 'UTF-8' );
            $text = rtrim( $cut, " ,.;:-" ) . "\xE2\x80\xA6";
        }
        return $text;
    }

    /**
     * The base URL of the items: the export's URL, else this site's.
     */
    function updatedFeedBaseURL()
    {
        if ( $this->attribute( 'url' ) == '' )
        {
            $baseItemURL = '';
            eZURI::transformURI( $baseItemURL, false, 'full' );
            return $baseItemURL . '/';
        }
        return $this->attribute( 'url' ) . '/';
    }

    /**
     * The items of the "updated pages" feed, newest first: one node fetch (capped), one query for all the
     * attributes, a plain-text summary each. No template is rendered. Shared by the RSS and the Atom writer.
     *
     * @return array( 'items' => array( array( 'title', 'link', 'summary', 'modified', 'published' ) ), 'newest' => int )
     */
    function updatedFeedItems()
    {
        $config = eZINI::instance();
        $useURLAlias = $config->variable( 'URLTranslator', 'Translation' ) == 'enabled';
        $summaryLength = 400;
        if ( $config->hasVariable( 'RSSSettings', 'UpdatedFeedSummaryLength' ) )
            $summaryLength = (int)$config->variable( 'RSSSettings', 'UpdatedFeedSummaryLength' );
        $baseItemURL = $this->updatedFeedBaseURL();

        $rssSources = eZRSSExportItem::fetchFilteredList( array( 'rssexport_id' => $this->ID, 'status' => $this->Status ) );
        $nodeArray = ezpediaRSSExportItem::fetchUpdatedNodeList( $rssSources, $this->getObjectListFilter(), $this->updatedFeedLimit() );

        $items = array();
        $newest = 0;
        if ( is_array( $nodeArray ) && count( $nodeArray ) )
        {
            eZContentObject::fillNodeListAttributes( $nodeArray );
            $attributeMappings = eZRSSExportItem::getAttributeMappings( $rssSources );
            foreach ( $nodeArray as $node )
            {
                $object = $node->attribute( 'object' );
                if ( !$object instanceof eZContentObject )
                    continue;
                $title = null;
                $description = null;
                $doesMatch = false;
                foreach ( $attributeMappings as $attributeMapping )
                {
                    if ( $attributeMapping[0]->attribute( 'class_id' ) == $object->attribute( 'contentclass_id' ) and
                         in_array( $attributeMapping[0]->attribute( 'source_node_id' ), $node->attribute( 'path_array' ) ) )
                    {
                        $doesMatch = true;
                        $dataMap = $object->dataMap();
                        $title = $dataMap[$attributeMapping[0]->attribute( 'title' )] ?? null;
                        $description = $dataMap[$attributeMapping[0]->attribute( 'description' )] ?? null;
                        break;
                    }
                }
                if ( !$doesMatch || !$title instanceof eZContentObjectAttribute )
                    continue;
                $modified = (int)$object->attribute( 'modified' );
                $newest = max( $newest, $modified );
                $items[] = array( 'title' => self::plainTextSummary( $title, 0 ),
                                  'link' => $useURLAlias
                                      ? $this->urlEncodePath( $baseItemURL . $node->urlAlias() )
                                      : $baseItemURL . 'content/view/full/' . $node->attribute( 'node_id' ),
                                  'summary' => self::plainTextSummary( $description, $summaryLength ),
                                  'modified' => $modified,
                                  'published' => (int)$object->attribute( 'published' ),
                                  'node_id' => (int)$node->attribute( 'node_id' ) );
            }
        }
        if ( $newest <= 0 )
            $newest = (int)$this->attribute( 'modified' ) ?: time();
        return array( 'items' => $items, 'newest' => $newest );
    }

    /**
     * The Atom 1.0 document of the "updated pages" feed (rss/updated/<feed>/atom).
     *
     * @return array( 'document' => DOMDocument, 'last_modified' => int, 'items' => int )
     */
    /**
     * Atom ids are tag: URIs (RFC 4151) on a fixed authority, so they never change with the host, the scheme or a
     * renamed URL alias: tag:ezpedia.se7enx.com,2026:feed/updated/<feed> and tag:ezpedia.se7enx.com,2026:node/<node id>.
     */
    const ATOM_TAG_AUTHORITY = 'tag:ezpedia.se7enx.com,2026:';

    function buildUpdatedAtomDocument()
    {
        $ns = 'http://www.w3.org/2005/Atom';
        $baseItemURL = $this->updatedFeedBaseURL();
        $selfURL = $baseItemURL . 'rss/updated/' . $this->attribute( 'access_url' ) . '/atom';
        $data = $this->updatedFeedItems();
        $locale = eZLocale::instance();

        $doc = new DOMDocument( '1.0', 'utf-8' );
        $doc->formatOutput = true;
        $feed = $doc->createElementNS( $ns, 'feed' );
        $feed->setAttribute( 'xml:lang', $locale->httpLocaleCode() );
        $doc->appendChild( $feed );

        $add = function ( DOMElement $parent, $name, $text = null, array $attributes = array() ) use ( $doc, $ns )
        {
            $element = $doc->createElementNS( $ns, $name );
            if ( $text !== null )
                $element->appendChild( $doc->createTextNode( (string)$text ) );
            foreach ( $attributes as $key => $value )
                $element->setAttribute( $key, $value );
            $parent->appendChild( $element );
            return $element;
        };
        $siteName = eZINI::instance()->variable( 'SiteSettings', 'SiteName' );

        $add( $feed, 'id', self::ATOM_TAG_AUTHORITY . 'feed/updated/' . $this->attribute( 'access_url' ) );
        $add( $feed, 'title', $this->attribute( 'title' ), array( 'type' => 'text' ) );
        if ( trim( (string)$this->attribute( 'description' ) ) !== '' )
            $add( $feed, 'subtitle', $this->attribute( 'description' ), array( 'type' => 'text' ) );
        $add( $feed, 'updated', gmdate( 'Y-m-d\TH:i:s\Z', $data['newest'] ) );
        $add( $feed, 'link', null, array( 'rel' => 'self', 'type' => 'application/atom+xml', 'href' => $selfURL ) );
        $add( $feed, 'link', null, array( 'rel' => 'alternate', 'type' => 'application/rss+xml',
                                          'href' => $baseItemURL . 'rss/updated/' . $this->attribute( 'access_url' ) ) );
        $add( $feed, 'link', null, array( 'rel' => 'alternate', 'type' => 'text/html', 'href' => $baseItemURL ) );
        $author = $add( $feed, 'author' );
        $add( $author, 'name', $siteName );
        $add( $feed, 'generator', 'Exponential' );
        $imageURL = $this->fetchImageURL();
        if ( $imageURL !== false )
            $add( $feed, 'logo', $imageURL );

        foreach ( $data['items'] as $item )
        {
            $entry = $add( $feed, 'entry' );
            $add( $entry, 'id', self::ATOM_TAG_AUTHORITY . 'node/' . $item['node_id'] );
            $add( $entry, 'title', $item['title'], array( 'type' => 'text' ) );
            $add( $entry, 'updated', gmdate( 'Y-m-d\TH:i:s\Z', $item['modified'] ) );
            if ( $item['published'] > 0 )
                $add( $entry, 'published', gmdate( 'Y-m-d\TH:i:s\Z', $item['published'] ) );
            $add( $entry, 'link', null, array( 'rel' => 'alternate', 'type' => 'text/html', 'href' => $item['link'] ) );
            $add( $entry, 'summary', $item['summary'], array( 'type' => 'text' ) );
        }

        return array( 'document' => $doc, 'last_modified' => $data['newest'], 'items' => count( $data['items'] ) );
    }

    /**
     * The RSS 2.0 document of the "updated pages" feed (rss/updated/<feed>).
     *
     * @return array( 'document' => DOMDocument, 'last_modified' => int, 'items' => int )
     */
    function buildUpdatedFeedDocument()
    {
        $locale = eZLocale::instance();
        $baseItemURL = $this->updatedFeedBaseURL();
        $data = $this->updatedFeedItems();

        $doc = new DOMDocument( '1.0', 'utf-8' );
        $doc->formatOutput = true;
        $root = $doc->createElement( 'rss' );
        $root->setAttribute( 'version', '2.0' );
        $root->setAttribute( 'xmlns:atom', 'http://www.w3.org/2005/Atom' );
        $doc->appendChild( $root );

        $channel = $doc->createElement( 'channel' );
        $root->appendChild( $channel );

        $atomLink = $doc->createElement( 'atom:link' );
        $atomLink->setAttribute( 'href', $baseItemURL . 'rss/updated/' . $this->attribute( 'access_url' ) );
        $atomLink->setAttribute( 'rel', 'self' );
        $atomLink->setAttribute( 'type', 'application/rss+xml' );
        $channel->appendChild( $atomLink );

        foreach ( array( 'title' => $this->attribute( 'title' ),
                         'link' => $this->attribute( 'url' ),
                         'description' => $this->attribute( 'description' ),
                         'language' => $locale->httpLocaleCode(),
                         'lastBuildDate' => gmdate( 'D, d M Y H:i:s', $data['newest'] ) . ' GMT' ) as $name => $value )
        {
            $element = $doc->createElement( $name );
            $element->appendChild( $doc->createTextNode( (string)$value ) );
            $channel->appendChild( $element );
        }

        $imageURL = $this->fetchImageURL();
        if ( $imageURL !== false )
        {
            $image = $doc->createElement( 'image' );
            foreach ( array( 'url' => $imageURL, 'title' => $this->attribute( 'title' ), 'link' => $this->attribute( 'url' ) ) as $name => $value )
            {
                $element = $doc->createElement( $name );
                $element->appendChild( $doc->createTextNode( (string)$value ) );
                $image->appendChild( $element );
            }
            $channel->appendChild( $image );
        }

        foreach ( $data['items'] as $entry )
        {
            $item = $doc->createElement( 'item' );
            foreach ( array( 'title' => $entry['title'],
                             'link' => $entry['link'],
                             'guid' => $entry['link'],
                             'description' => $entry['summary'],
                             'pubDate' => gmdate( 'D, d M Y H:i:s', $entry['modified'] ) . ' GMT' ) as $name => $value )
            {
                $element = $doc->createElement( $name );
                $element->appendChild( $doc->createTextNode( $value ) );
                $item->appendChild( $element );
            }
            $channel->appendChild( $item );
        }

        return array( 'document' => $doc, 'last_modified' => $data['newest'], 'items' => count( $data['items'] ) );
    }
}
