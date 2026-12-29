# Contao Page Cookie

Marketing gate for Contao 5.7: a visitor must do something (click a link, send a form, click a link received by e-mail) before seeing a page, an article or a content element.

It is **not** an authentication system. Use Contao members for real private content.

## How it works

- **Accesses** (*Content › Accesses*): named accesses with a duration in days, e.g. "White paper – 30 days".
- **Triggers** (*Content › Access triggers*): what opens one or more accesses.
  - **Link or button click**: use `{{cpc_url::<trigger alias>}}` as the URL of any link or button.
  - **Form submission**: sending the chosen form opens the accesses right away.
  - **E-mail link**: sending the form creates a personal link (valid for N days). Put `##cpc_link##` in the form notification; the accesses open when the link is clicked. Requires [Notification Center](https://github.com/terminal42/contao-notification_center) 2.
- **Protection**: in the *Access protection* section of a page (applies to its subpages too), an article or a content element, tick *Require an access* and choose the accesses. Any of them opens the item.
  - Pages: visitors without access are redirected to the *redirect page* (e.g. the page with the form) or get the 403 error page.
  - After a form or a link click, the visitor is sent back to the page they wanted (`cpc_return` parameter).
- **Hide the form once granted**: option of form and e-mail link triggers.

The accesses are stored in one cookie (`cpc_access` by default), signed with the application secret: visitors cannot forge or extend it. Responses that depend on it are marked private, so proxies and the Contao HTTP cache do not share them. Back-end users in front-end preview see everything.

## Install

```bash
composer require webexmachina/contao-page-cookie
```

Then update the database (`vendor/bin/contao-console contao:migrate`).

## Configuration

```yaml
# config/config.yaml
contao_page_cookie:
    cookie_name: cpc_access
```

If your HTTP cache uses `COOKIE_ALLOW_LIST`, add the cookie name to it.

## Notification Center tokens (form notifications)

| Token | Content |
|---|---|
| `##cpc_link##` | Link of the first *e-mail link* trigger of the form |
| `##cpc_link_<alias>##` | Link of the *e-mail link* trigger with this alias |
| `##cpc_accesses##` | Titles of the accesses opened by the submission |

## Upgrade from 1.x

Version 2 needs Contao 5.7 and PHP 8.3. `contao:migrate` converts the old settings:

- each cookie name becomes an access (duration rounded up to days);
- each form with *Generate a cookie* becomes a trigger (*when form is submitted* → form trigger, *when protected page is reached* → e-mail link trigger);
- protected pages get the matching access.

Then check your notifications: the old `##cpcCookie_*##` tokens and `?cpc_cookieToken=` links are gone, use `##cpc_link##`. Cookies set by 1.x are not read anymore, visitors have to trigger the access again. The old `tl_form_cookie` table and columns are dropped when you run the database update with deletions.

## Development

```bash
composer install
composer test
composer rector
```

## Useful links

[Changelog](CHANGELOG.md) · [Issues](https://github.com/Web-Ex-Machina/contao-page-cookie/issues)
