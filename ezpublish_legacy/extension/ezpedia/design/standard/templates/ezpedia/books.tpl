{* The eZpedia Book, admin page (ezpedia/books): every language's PDF, its state and a rebuild button.
   Variables: books (ezpediaBook::overview()), title, edition, version, directory, requested, message, node *}
<div class="context-block">
<div class="box-header"><div class="box-ml">
<h1 class="context-title">{$title|wash} : {$edition|wash} : {$version|wash}</h1>
<div class="header-mainline"></div>
</div></div>
<div class="box-content">
<div class="block">
    <p>{'Every article of eZpedia as one PDF per language, built in the background (timer ezpedia-book.timer on the build node, or the cronjob part ezpediabook) and served at /<siteaccess>/ezpedia/book. A rebuild asked here is built at the next run of the builder (every 10 minutes), one language after the other. Only the languages switched on in ezpediabook.ini ([BookSettings] EnabledLanguages[], MinTranslatedShare) are offered; the address of any other language leads to the English book, and its book is built only when asked for here.'|i18n( 'extension/ezpedia/book' )|wash}</p>
    <p>{'Files on this node (%node)'|i18n( 'extension/ezpedia/book', '', hash( '%node', $node ) )|wash}: <code>{$directory|wash}</code></p>
    {if $message}<div class="message-feedback"><h2>{$message|wash}</h2></div>{/if}
</div>
<form method="post" action={'ezpedia/books'|ezurl}>
<table class="list" cellspacing="0">
<tr>
    <th>{'Language'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Address'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Offered'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Translated'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Status'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Pages'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Size'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Articles (translated)'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Built'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'Build time'|i18n( 'extension/ezpedia/book' )}</th>
    <th>{'On this node'|i18n( 'extension/ezpedia/book' )}</th>
    <th></th>
</tr>
{foreach $books as $book sequence array( 'bglight', 'bgdark' ) as $style}
<tr class="{$style}">
    <td>{$book.name|wash} <code>{$book.locale|wash}</code></td>
    <td><a href={concat( '/', $book.siteaccess, '/ezpedia/book' )|ezroot}>/{$book.siteaccess|wash}/ezpedia/book</a></td>
    <td>{if $book.enabled}{'on'|i18n( 'extension/ezpedia/book' )}{else}{'off'|i18n( 'extension/ezpedia/book' )}{/if}</td>
    <td>{if $book.share|ge( 0 )}{$book.share} %{/if}</td>
    <td>{$book.status|wash}{if $book.error} <span title="{$book.error|wash}">({'error'|i18n( 'extension/ezpedia/book' )})</span>{/if}</td>
    <td>{if $book.pages}{$book.pages}{/if}</td>
    <td>{if $book.size}{$book.size|si( byte )}{/if}</td>
    <td>{if $book.chapters}{$book.chapters} ({$book.translated}){/if}</td>
    <td>{if $book.built}{$book.built|l10n( shortdatetime )}{/if}</td>
    <td>{if $book.seconds}{$book.seconds|round} s{/if}</td>
    <td>{if $book.here}{'yes'|i18n( 'extension/ezpedia/book' )}{else}{'no'|i18n( 'extension/ezpedia/book' )}{/if}</td>
    <td><button class="button" type="submit" name="RebuildButton" value="{$book.locale|wash}">{if $book.enabled}{'Rebuild'|i18n( 'extension/ezpedia/book' )}{else}{'Build to check'|i18n( 'extension/ezpedia/book' )}{/if}</button></td>
</tr>
{/foreach}
</table>
<div class="block">
    <input type="hidden" name="Locale" value="" />
    <input class="button" type="submit" name="RebuildAllButton" value="{'Rebuild every offered language'|i18n( 'extension/ezpedia/book' )}" />
</div>
</form>
</div>
</div>
