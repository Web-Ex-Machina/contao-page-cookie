# CHANGELOG
Main changes and versions about Contao Page Cookie. Note that this bundle is quite new so it can lack some features. Feel free to suggest them in the issues section.

## 2.0.0 - 2026-12-29
Rewrite for Contao 5.7 / PHP 8.3.
* Named accesses with a duration; a trigger opens one or more accesses
* Triggers: link or button click (`{{cpc_url::alias}}`), form submission, link sent by e-mail
* Pages (and their subpages), articles and content elements can require an access
* Visitors without access are redirected (and sent back afterwards) or get a real 403 page
* Signed cookie: accesses cannot be forged or extended by the visitor
* Fixed: check skipped with Twig layouts, 403 never sent, "hide the form" option
* Notification Center 2 tokens: `##cpc_link##`, `##cpc_link_<alias>##`, `##cpc_accesses##`
* Expired e-mail links purged daily
* Migration of the 1.x forms and pages
* English translations

## 1.0.1 - 2024-08-01
* Fixed BE display

## 1.0 - 2024-02-20
* Form can generate a cookie
* Page can requires a specific cookie to be displayed
* Form can be hidden if a cookie is active (WIP)