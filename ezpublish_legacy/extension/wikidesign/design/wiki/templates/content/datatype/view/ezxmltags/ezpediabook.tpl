{* The eZpedia Book in page text (custom tag "ezpediabook", inline, no attributes), 2026-12-14.
   Prints the offered book as a link to /<siteaccess>/ezpedia/book: "The eZpedia Book : 2027/01 Edition : v0.0.1.1",
   edition and version read from the build's metadata (ezpedia_book()), so the text never needs an edit for a new
   version. Then, only when languages besides the offered one are switched on (ezpediabook.ini EnabledLanguages[]),
   "Other languages:" with a link to each. Words from the i18n context extension/ezpedia/book. *}
{def $ezp_book=ezpedia_book()}<a class="ezp-book-link" href={$ezp_book.url|ezroot}>{$ezp_book.title|wash} : {$ezp_book.edition|wash} {'Edition'|i18n( 'extension/ezpedia/book' )} : {$ezp_book.version|wash}</a>{if $ezp_book.others|count} <span class="ezp-book-others">{'Other languages'|i18n( 'extension/ezpedia/book' )}: {foreach $ezp_book.others as $ezp_other sequence array( '', ', ' ) as $ezp_sep}{$ezp_sep}<a href={$ezp_other.url|ezroot} lang="{$ezp_other.locale|wash}">{$ezp_other.name|wash}</a>{/foreach}</span>{/if}{undef $ezp_book}
