{* The eZpedia Book: the page at /<siteaccess>/ezpedia/book while the PDF of the language is not built yet (200, no-store).
   A document of its own (not the pagelayout, whose cache headers would make it cacheable), with the 2027 stylesheet.
   Variables: locale, http_locale, dir, language_name, book_title, edition, version, file_name, status *}
<!DOCTYPE html>
<html lang="{$http_locale|wash}" dir="{$dir|wash}">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex" />
<meta http-equiv="refresh" content="300" />
<title>{$book_title|wash} - eZpedia</title>
{ezcss_load( ezini( 'StylesheetSettings', 'Ezpedia2027CSSFileList', 'design.ini' ) )}
</head>
<body>
<main class="ezp-main ezpedia-book-preparing">
    <h1>{$book_title|wash}</h1>
    <p><strong>{'The book in %language is being prepared.'|i18n( 'extension/ezpedia/book', '', hash( '%language', $language_name|wash ) )}</strong></p>
    <p>{'Every article of eZpedia is being set into a printable PDF in the background. Please come back in a few minutes: this address will then open the book.'|i18n( 'extension/ezpedia/book' )}</p>
    <ul>
        <li>{'Edition'|i18n( 'extension/ezpedia/book' )}: {$edition|wash}</li>
        <li>{'Version'|i18n( 'extension/ezpedia/book' )}: {$version|wash}</li>
        <li>{'Language'|i18n( 'extension/ezpedia/book' )}: {$language_name|wash} ({$locale|wash})</li>
        <li>{'File'|i18n( 'extension/ezpedia/book' )}: {$file_name|wash}</li>
    </ul>
    <p><a href={'/'|ezurl}>{'Back to eZpedia'|i18n( 'extension/ezpedia/book' )}</a></p>
</main>
</body>
</html>
