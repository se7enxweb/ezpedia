<?php
/**
 * The eZpedia Book: an article's ezxmltext as plain HTML that mPDF prints well (headings, paragraphs, lists, tables,
 * code in monospace that wraps, images scaled to the page, links). No templates: the book is printed from the stored
 * XML, so it is the same on every node and costs no template compile.
 *
 * Dynamic custom tags of the web pages (recent articles, feeds, counters, search boxes) have no meaning on paper and
 * are left out; strike/underline/quote/sub/sup are kept.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaBookXML
{
    /** @var callable fn( string $type, int $id, string $anchor ) -> string href ('' for none) */
    protected $LinkResolver;
    /** @var callable fn( int $objectID, string $size ) -> hash( path, width, height, alt ) or null */
    protected $ImageResolver;
    /** anchor prefix of the article, so anchors are unique in the whole book */
    protected $Prefix = '';
    /** offset of heading levels: the chapter title is h1, the first section level h2 */
    protected $BaseLevel = 1;

    /** custom tags that are printed (others are dynamic page parts and left out) */
    protected static $InlineCustom = array( 'strike' => 's', 'underline' => 'u', 'sub' => 'sub', 'sup' => 'sup' );

    function __construct( $linkResolver, $imageResolver )
    {
        $this->LinkResolver = $linkResolver;
        $this->ImageResolver = $imageResolver;
    }

    /**
     * @param string $xml the attribute's data_text
     * @param string $prefix anchor prefix of the article
     * @return string HTML
     */
    function toHTML( $xml, $prefix = '' )
    {
        $this->Prefix = $prefix;
        $xml = trim( (string)$xml );
        if ( $xml === '' )
            return '';
        $dom = new DOMDocument( '1.0', 'utf-8' );
        $old = libxml_use_internal_errors( true );
        $ok = $dom->loadXML( $xml, LIBXML_NONET | LIBXML_COMPACT );
        libxml_clear_errors();
        libxml_use_internal_errors( $old );
        if ( !$ok || !$dom->documentElement )
            return '<p>' . self::text( strip_tags( $xml ) ) . '</p>';
        return $this->blocks( $dom->documentElement, 0 );
    }

    static function text( $s )
    {
        return htmlspecialchars( (string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }

    /** Children of a block container (section, li, td, th, custom quote): blocks, inline runs wrapped in <p>. */
    protected function blocks( DOMNode $node, $depth )
    {
        $html = '';
        $inline = '';
        foreach ( $node->childNodes as $child )
        {
            if ( $child instanceof DOMText )
            {
                $inline .= self::text( $child->nodeValue );
                continue;
            }
            if ( !$child instanceof DOMElement )
                continue;
            switch ( $child->localName )
            {
                case 'section':
                    $html .= $this->flush( $inline ) . $this->blocks( $child, $depth + 1 );
                    break;
                case 'header':
                    $level = min( 6, $this->BaseLevel + max( 1, $depth ) );
                    $anchor = $child->getAttribute( 'anchor_name' );
                    $html .= $this->flush( $inline ) . '<h' . $level . ' class="h">' .
                             ( $anchor !== '' ? '<a name="' . self::text( $this->Prefix . $anchor ) . '"></a>' : '' ) .
                             $this->inline( $child ) . '</h' . $level . '>';
                    break;
                case 'paragraph':
                    $html .= $this->flush( $inline ) . $this->paragraph( $child, $depth );
                    break;
                default:
                    if ( $this->isBlock( $child ) )
                        $html .= $this->flush( $inline ) . $this->block( $child, $depth );
                    else
                        $inline .= $this->inlineElement( $child );
            }
        }
        return $html . $this->flush( $inline );
    }

    protected function flush( &$inline )
    {
        $out = trim( preg_replace( '/^(\s|&nbsp;|<br\s*\/?>)+|(\s|&nbsp;|<br\s*\/?>)+$/', '', $inline ) ) !== '' ? '<p>' . $inline . '</p>' : '';
        $inline = '';
        return $out;
    }

    protected function isBlock( DOMElement $e )
    {
        switch ( $e->localName )
        {
            case 'table': case 'ul': case 'ol': case 'literal': case 'section': case 'header': case 'paragraph':
                return true;
            case 'embed': case 'embed-inline':
                return $e->localName === 'embed';
            case 'custom':
                return $e->getAttribute( 'name' ) === 'quote' || !isset( self::$InlineCustom[$e->getAttribute( 'name' )] );
        }
        return false;
    }

    /** A paragraph: its inline runs as <p> (lines joined with <br>), its blocks (tables, lists, code, images) apart */
    protected function paragraph( DOMElement $p, $depth )
    {
        $html = '';
        $inline = '';
        $class = $p->getAttribute( 'class' );
        foreach ( $p->childNodes as $child )
        {
            if ( $child instanceof DOMText )
                $inline .= self::text( $child->nodeValue );
            elseif ( $child instanceof DOMElement )
            {
                if ( $child->localName === 'line' )
                    $inline .= $this->inline( $child ) . '<br />';
                elseif ( $this->isBlock( $child ) )
                {
                    $html .= $this->flushClass( $inline, $class ) . $this->block( $child, $depth );
                }
                else
                    $inline .= $this->inlineElement( $child );
            }
        }
        return $html . $this->flushClass( $inline, $class );
    }

    protected function flushClass( &$inline, $class )
    {
        $out = $this->flush( $inline );
        if ( $out !== '' && $class !== '' && preg_match( '/^[a-z0-9_-]+$/i', $class ) )
            $out = '<p class="' . $class . '">' . substr( $out, 3 );
        return $out;
    }

    protected function block( DOMElement $e, $depth )
    {
        switch ( $e->localName )
        {
            case 'table':   return $this->table( $e, $depth );
            case 'ul':
            case 'ol':      return $this->listing( $e, $depth );
            case 'literal': return $this->code( $e );
            case 'embed':   return $this->embed( $e, true );
            case 'section': return $this->blocks( $e, $depth + 1 );
            case 'paragraph': return $this->paragraph( $e, $depth );
            case 'custom':
                if ( $e->getAttribute( 'name' ) === 'quote' )
                    return '<blockquote>' . $this->blocks( $e, $depth ) . '</blockquote>';
                return '';   // dynamic page parts (feeds, counters, search): nothing on paper
        }
        return '';
    }

    /** inline content of an element (header, line, link, strong ...) */
    protected function inline( DOMNode $node )
    {
        $html = '';
        foreach ( $node->childNodes as $child )
        {
            if ( $child instanceof DOMText )
                $html .= self::text( $child->nodeValue );
            elseif ( $child instanceof DOMElement )
            {
                if ( $child->localName === 'line' )
                    $html .= $this->inline( $child ) . '<br />';
                elseif ( $child->localName === 'paragraph' )
                    $html .= $this->inline( $child ) . ' ';
                else
                    $html .= $this->inlineElement( $child );
            }
        }
        return $html;
    }

    protected function inlineElement( DOMElement $e )
    {
        switch ( $e->localName )
        {
            case 'strong':
                return '<b>' . $this->inline( $e ) . '</b>';
            case 'emphasize':
                return '<i>' . $this->inline( $e ) . '</i>';
            case 'line':
                return $this->inline( $e ) . '<br />';
            case 'anchor':
                return '<a name="' . self::text( $this->Prefix . $e->getAttribute( 'name' ) ) . '"></a>';
            case 'link':
                return $this->link( $e );
            case 'embed-inline':
                return $this->embed( $e, false );
            case 'embed':
                return $this->embed( $e, false );
            case 'literal':
                return '<code>' . self::text( $e->textContent ) . '</code>';
            case 'custom':
                $name = $e->getAttribute( 'name' );
                if ( isset( self::$InlineCustom[$name] ) )
                    return '<' . self::$InlineCustom[$name] . '>' . $this->inline( $e ) . '</' . self::$InlineCustom[$name] . '>';
                return '';
        }
        return $this->inline( $e );
    }

    protected function link( DOMElement $e )
    {
        $href = '';
        $resolve = $this->LinkResolver;
        $anchor = $e->getAttribute( 'anchor_name' );
        if ( $e->hasAttribute( 'url_id' ) )
            $href = $resolve( 'url', (int)$e->getAttribute( 'url_id' ), $anchor );
        elseif ( $e->hasAttribute( 'node_id' ) )
            $href = $resolve( 'node', (int)$e->getAttribute( 'node_id' ), $anchor );
        elseif ( $e->hasAttribute( 'object_id' ) )
            $href = $resolve( 'object', (int)$e->getAttribute( 'object_id' ), $anchor );
        elseif ( $e->hasAttribute( 'href' ) )
            $href = $resolve( 'href', 0, $e->getAttribute( 'href' ) );
        elseif ( $anchor !== '' )
            $href = '#' . $this->Prefix . $anchor;
        $inner = $this->inline( $e );
        if ( $href === '' )
            return $inner;
        return '<a href="' . self::text( $href ) . '">' . $inner . '</a>';
    }

    protected function embed( DOMElement $e, $block )
    {
        $resolve = $this->ImageResolver;
        $size = $e->getAttribute( 'size' );
        $image = $resolve( (int)$e->getAttribute( 'object_id' ), $size !== '' ? $size : 'medium' );
        if ( !$image )
            return '';
        if ( isset( $image['href'] ) )
        {
            // an embedded article or other object: a reference to it (its chapter in the book, else its page)
            $html = '<a href="' . self::text( $image['href'] ) . '">' . self::text( $image['title'] ) . '</a>';
            return $block ? '<p class="embed">&#8594; ' . $html . '</p>' : $html;
        }
        $attrs = 'src="' . self::text( $image['path'] ) . '" alt="' . self::text( $image['alt'] ) . '"';
        // scaled to the text width at most; small images keep their size (96 dpi)
        if ( !empty( $image['width'] ) && $image['width'] > 600 )
            $attrs .= ' width="100%"';
        elseif ( !empty( $image['width'] ) )
            $attrs .= ' width="' . (int)round( $image['width'] * 0.75 ) . 'pt"';
        $html = '<img class="img" ' . $attrs . ' />';
        if ( !$block )
            return $html;
        $align = $e->getAttribute( 'align' );
        $class = in_array( $align, array( 'left', 'right', 'center' ), true ) ? ' img-' . $align : '';
        return '<div class="figure' . $class . '">' . $html .
               ( $image['caption'] !== '' ? '<div class="caption">' . self::text( $image['caption'] ) . '</div>' : '' ) . '</div>';
    }

    /** Code (literal): monospace, kept lines and indentation, long lines wrap instead of running off the page */
    protected function code( DOMElement $e )
    {
        $text = str_replace( array( "\r\n", "\r", "\t" ), array( "\n", "\n", '    ' ), (string)$e->textContent );
        $text = trim( $text, "\n" );
        if ( trim( $text ) === '' )
            return '';
        $lines = array();
        foreach ( explode( "\n", $text ) as $line )
        {
            $line = self::text( $line );
            // keep runs of spaces (indentation) but let the line wrap at single spaces
            $line = preg_replace_callback( '/ {2,}/', function ( $m ) { return str_repeat( '&#160;', strlen( $m[0] ) - 1 ) . ' '; }, $line );
            if ( $line !== '' && $line[0] === ' ' )
                $line = '&#160;' . substr( $line, 1 );
            // a token longer than the line (URLs, serialized data) is broken by mPDF itself where it reaches the margin
            // (a zero width space as break opportunity printed as a missing glyph in the monospace font)
            $lines[] = $line === '' ? '&#160;' : $line;
        }
        return '<div class="code" dir="ltr">' . implode( '<br />', $lines ) . '</div>';
    }

    protected function listing( DOMElement $e, $depth )
    {
        $tag = $e->localName === 'ol' ? 'ol' : 'ul';
        $html = '<' . $tag . '>';
        foreach ( $e->childNodes as $li )
        {
            if ( !$li instanceof DOMElement || $li->localName !== 'li' )
                continue;
            $inner = $this->blocks( $li, $depth );
            // a single paragraph: no paragraph margins inside the item
            if ( substr_count( $inner, '<p' ) === 1 && preg_match( '#^<p[^>]*>(.*)</p>$#s', $inner, $m ) )
                $inner = $m[1];
            $html .= '<li>' . $inner . '</li>';
        }
        return $html . '</' . $tag . '>';
    }

    protected function table( DOMElement $e, $depth )
    {
        $html = '<table class="t" autosize="1">';
        foreach ( $e->childNodes as $tr )
        {
            if ( !$tr instanceof DOMElement || $tr->localName !== 'tr' )
                continue;
            $html .= '<tr>';
            foreach ( $tr->childNodes as $cell )
            {
                if ( !$cell instanceof DOMElement || ( $cell->localName !== 'td' && $cell->localName !== 'th' ) )
                    continue;
                $attrs = '';
                foreach ( array( 'colspan', 'rowspan' ) as $name )
                {
                    $value = (int)$cell->getAttributeNS( 'http://ez.no/namespaces/ezpublish3/xhtml/', $name );
                    if ( $value > 1 )
                        $attrs .= ' ' . $name . '="' . $value . '"';
                }
                $inner = $this->blocks( $cell, $depth );
                if ( substr_count( $inner, '<p' ) === 1 && preg_match( '#^<p[^>]*>(.*)</p>$#s', $inner, $m ) )
                    $inner = $m[1];
                $html .= '<' . $cell->localName . $attrs . '>' . $inner . '</' . $cell->localName . '>';
            }
            $html .= '</tr>';
        }
        return $html . '</table>';
    }
}
