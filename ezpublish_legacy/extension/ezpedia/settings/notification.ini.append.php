<?php /* #?ini charset="utf-8"?

# The change notification mail (notification/ezpedia_change.tpl, ezpediaChangeMail), 2026-12-13
[EzpediaChangeMail]
# the characters of diff text a mail shows at most; the rest is behind "See the full diff"
MaxDiffChars=6000
# the characters of unchanged text kept before and after a change
ContextChars=160
# the public site and the administration, for the links of the mail (all of them need a login)
SiteBaseURL=https://ezpedia.se7enx.com
AdminBaseURL=https://ezpedia.se7enx.com/wiki_admin

[MailSettings]
# One mail per recipient with the address in the To header (owner 2026-12-13: an empty To looked broken).
# The kernel default is bcc (one mail, every recipient in Bcc, To shows "undisclosed-recipients").
RecipientHeader=to
*/ ?>
