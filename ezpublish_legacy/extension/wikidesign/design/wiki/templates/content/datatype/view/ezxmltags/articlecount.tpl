{* The article count in the front page text (custom tag "articlecount"), 2026-12-14.
   Prints "<N> English and <M> non-English": N = published articles in English (eng-US), M = published articles that
   have at least one translation in another language (ezpedia_article_counts(), one cached query). Both numbers are
   washed integers; the words come from the i18n context design/ezpedia/articlecount, so every language site prints
   them in its own language. The sentence around the tag ends with "articles since 2006" in each translation. *}
{def $ezp_counts=ezpedia_article_counts()}<strong class="ezp-article-count">{$ezp_counts.english|int|wash}</strong> {'English and'|i18n( 'design/ezpedia/articlecount' )} <strong class="ezp-article-count">{$ezp_counts.nonenglish|int|wash}</strong> {'non-English'|i18n( 'design/ezpedia/articlecount' )}{undef $ezp_counts}
