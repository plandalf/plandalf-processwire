# Plandalf for ProcessWire

Add a Buy button, an inline Checkout or a Deadline timer to a ProcessWire 3.x page. Requires PHP 7.4 or newer. Tested on ProcessWire 3.0.262 with PHP 8.4.

Sellers need a [Plandalf account](https://plandalf.com). [Free for your first $2k in sales](https://plandalf.com/pricing).

## Install

1. Download `Plandalf-1.0.0.zip` from the [latest release](https://github.com/plandalf/plandalf-processwire/releases/latest).
2. Extract the Plandalf directory into `site/modules/` so the file is `site/modules/Plandalf/Plandalf.module.php`.
3. In Modules, check for new modules and install Plandalf. It runs immediately.
4. In Modules → Site → Plandalf, choose Live (default) or Test. Use your shop’s own host for Deadline timers, for example `shop.plandalf.dev`. Enter only the hostname. Save the settings.

See [ProcessWire’s installation guide](https://processwire.com/docs/modules/about-site-modules/).

## Write a page

In a rich text body, put each tag alone in a plain paragraph. Replace the example slugs with your own. The template must output the paragraph as HTML (`<p>…</p>`) in a document with a closing body tag. Tags in other public paragraphs work too, so use these on sites where you trust the people who can publish HTML.

- Buy button opens a Checkout when clicked.
  `[plandalf_checkout slug="spring" label="Get your ticket" frame="slideout" class="button"]`
- Inline Checkout puts the Checkout in the page.
  `[plandalf_embed slug="spring" mode="test"]`
- Deadline timer displays the deadline for your timer slug.
  `[plandalf_timer slug="early" frame="bar"]`

Button options include label (Buy now), class (button), size, timer (Deadline timer slug) and frame (modal by default, slideout, bottom or fullscreen). The button and inline Checkout accept mode (live or test). Timer frames are inline by default, bar or banner.

## Use a template

```php
if($modules->isInstalled('Plandalf')) {
    $shop = $modules->get('Plandalf');
    echo $shop->checkout('spring', ['label' => 'Get your ticket', 'timer' => 'early']);
    echo $shop->embed('spring', ['mode' => 'test']);
    echo $shop->timer('early', ['frame' => 'bar']);
}
```

## External requests

The visitor’s browser loads the asynchronous script `https://admin.plandalf.dev/js/plandalf-sdk.js` once on public HTML pages containing a Plandalf element. Your chosen Plandalf host replaces the default host. “Load on every page” extends this to all public HTML pages. The module makes no server requests to Plandalf and stores no API keys or account data. It leaves site security headers intact. If your site has a content security policy, allow everything listed under [Content security policy](https://plandalf.com/docs/help/troubleshooting#csp).

The setup guide with screenshots is at [plandalf.com/docs/websites/processwire](https://plandalf.com/docs/websites/processwire).

After changing template settings or uninstalling, clear cached HTML. Remove editor tags to avoid displaying them as text. Keep the template guard above. Uninstall in Modules → Site before deleting the folder.

## Test before you sell

Test needs your site's address in Plandalf under **Settings → Advanced → Test domains**, and a Stripe test account. Without both, buyers get a live checkout even when the mode is Test. Look for the yellow **Test mode** strip before you pay with a test card. See [Test mode](https://plandalf.com/docs/get-started/test-mode).

## Development

Run `php tests/run.php` from the source checkout. The tests require only PHP.

MIT license. See LICENSE.
