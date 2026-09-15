# VCard Pro

**VCard Pro** is a digital business card plugin for **GetSimple CMS CE**.

It lets you create and manage one or more responsive digital business cards, with support for contact downloads, QR codes, social links, galleries, services, products, business hours, custom links, and Progressive Web App (PWA) installation.

> **Version:** 1.0  
> **Author:** risingisland  
> **GetSimple CMS:** CE  
> **License:** See the plugin and bundled third-party component licenses.

## Features

- Create multiple digital business cards.
- Give each card its own unique **slug**.
- Enable or disable individual cards.
- Responsive card layout suitable for phones, tablets, and desktops.
- Optional:
  - Profile photo
  - Company logo
  - Slogan/tagline
  - Job title
  - Company name
  - About/description
  - Header image
  - YouTube header video
  - Email, telephone, mobile and WhatsApp contact details
  - Address
  - Google Maps embed
  - Website and social media links
  - Custom links with optional icons
  - Services
  - Products
  - Image gallery
  - Business hours
- Up to two opening-time ranges per day, useful for businesses with a midday closing period.
- Automatic **Open Now / Closed Now** status based on the GetSimple site timezone.
- Download contact information as a **vCard (.vcf)**.
- QR code for quickly accessing/saving the card.
- Share the card using the browser's native Web Share API where available.
- PWA features:
  - Web app manifest
  - Install as an app where supported
  - App icon
  - Service worker
- Automatic scrolling carousels for services, products, and galleries.
- Gallery lightbox using GLightbox.
- English and Spanish language files included.
- Uses SQLite3 for card storage.
- Image selection integrates with the GetSimple uploads area.

## Requirements

- **GetSimple CMS CE**
- **PHP with SQLite3 enabled**
- A web server supported by GetSimple CMS CE
- JavaScript enabled in the visitor's browser

SQLite3 is required because VCard Pro creates its own database:

```text
data/other/VCardPro.db
```

No separate database server or configuration is required.

## Installation

1. Download/extract the plugin.
2. Copy the following files/folder into the GetSimple `plugins` directory:

```text
plugins/
├── VCardPro.php
└── VCardPro/
    ├── admin/
    ├── assets/
    ├── lang/
    └── vendor/
```

3. Log in to the GetSimple CMS administration area.
4. Go to **Plugins**.
5. Activate **VCard Pro**.
6. A **VCard Pro** entry will be available in the administration sidebar.
7. Create your first card with **Add New Card**.

The plugin automatically creates its SQLite database in:

```text
data/other/VCardPro.db
```

## Creating a Card

From **VCard Pro → Add New Card**:

1. Enter a unique card **Slug**.
2. Choose whether the card is enabled.
3. Select a theme color.
4. Add the person's/company's information.
5. Add contact information.
6. Add social links and custom links as required.
7. Configure services, products and/or a gallery.
8. Configure business hours if required.
9. Save the card.

The slug is used by the plugin's template functions, for example:

```php
get_vcard('john-doe');
```

Only letters, numbers and hyphens should be used in card slugs.

## Adding a Card to a Theme

VCard Pro deliberately does **not** replace or take over a normal GetSimple page template. Instead, the theme calls the plugin functions when a particular page should display a card.

There are two functions:

```php
get_vcard_head('card-slug');
```

and:

```php
get_vcard('card-slug');
```

### Recommended Template Structure

A theme template can map GetSimple page slugs to VCard Pro card slugs.

This is useful when the page slug and card slug are different.

For example:

```php
<?php
$vcard_map = [
    // page slug => vcard slug
    'tom'   => 'tom',
    'dick'  => 'dick',
    'harry' => 'harry-smith',
];

$vcard_slug = $vcard_map[$id] ?? null;

if ($vcard_slug) {
    get_vcard_head($vcard_slug);
}
?>
```

Then, inside the body:

```php
<?php if ($vcard_slug) { get_vcard($vcard_slug); } ?>
```

And near the end of the body:

```php
<?php get_footer(); ?>
```

### Complete Example

```php
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="icon"
          type="image/png"
          sizes="96x96"
          href="<?php get_site_url(); ?>plugins/VCardPro/assets/favicon.png">

    <title><?php get_page_clean_title(); ?> | <?php get_site_name(); ?></title>

    <?php
    // Both the page slug and card slug are required.
    $vcard_map = [
        // page slug => vcard slug
        'tom'   => 'tom',
        'dick'  => 'dick',
        'harry' => 'harry-smith',
    ];

    $vcard_slug = $vcard_map[$id] ?? null;

    if ($vcard_slug) {
        get_vcard_head($vcard_slug);
    }
    ?>
</head>

<body>

    <?php if ($vcard_slug) { get_vcard($vcard_slug); } ?>

    <?php get_footer(); ?>

</body>
</html>
```

### Important

**Both the page slug and card slug are required in the mapping.**

For example:

```php
'harry' => 'harry-smith',
```

means:

- The GetSimple page has the slug `harry`.
- The VCard Pro card has the slug `harry-smith`.

The page containing the card must also be configured in GetSimple to use the template containing the VCard Pro code.

## Template Functions

### `get_vcard_head()`

```php
get_vcard_head('your-slug');
```

Place this inside the `<head>` section of the template.

It provides the card's PWA-related information, including the web app manifest and installation-related functionality.

It can safely be omitted if PWA installation is not required for a particular template/page. The card itself will still render with `get_vcard()`.

### `get_vcard()`

```php
get_vcard('your-slug');
```

Place this inside the `<body>` section.

This renders the complete digital business card.

### `get_footer()`

Use the normal GetSimple:

```php
get_footer();
```

near the end of the page.

This is important because VCard Pro registers some of its JavaScript assets for output in the theme footer, including the gallery/lightbox and carousel functionality.

## Contact / vCard

When sufficient contact information is available, VCard Pro provides a **Save Contact** function.

The generated contact file is a **vCard 3.0** file and can be imported into compatible contact applications.

The QR code can also be used to quickly access the card and contact functionality from a mobile device.

## WhatsApp

Enter the WhatsApp number using digits and the international country code.

Example:

```text
15551234567
```

Do not enter spaces, brackets or other formatting characters.

The number is used for the WhatsApp contact link and WhatsApp social icon.

## Business Hours

Each day can have:

- Closed status
- First opening/closing range
- Second opening/closing range

For example:

```text
Mon: 09:00 - 13:00, 17:00 - 20:00
Tue: 09:00 - 13:30
Wed: Closed
```

This supports businesses that close during the middle of the day.

The **Open Now / Closed Now** indicator uses the GetSimple site's configured timezone.

## Images

Images selected by VCard Pro are stored/referenced from the normal GetSimple uploads area:

```text
data/uploads/
```

The plugin supports images for:

- Profile photo
- Logo
- Header
- Services
- Products
- Gallery
- Custom link icons

## Services and Products

Services and products can contain:

- Image
- Title
- Description

They can be reordered from the card editor.

A carousel can optionally be enabled for each section.

## Gallery

Gallery items contain:

- Image
- Optional caption

The gallery can be displayed as a normal image grid or as an automatic scrolling carousel.

Clicking gallery images uses **GLightbox**.

## PWA / Install as App

VCard Pro provides PWA-related functionality for supported browsers.

When `get_vcard_head()` is included, the plugin can provide:

- Web app manifest
- Card-specific app name
- Card-specific theme color
- Card logo as the preferred app icon
- Service worker support
- Install-as-App interface where supported

Browser and operating-system support for installation varies.

### iPhone / iPad

On iOS/iPadOS, installation is normally performed through:

**Share → Add to Home Screen**

The card also provides an appropriate hint for iOS users.

## QR Codes

QR codes are generated by the plugin for the card/contact functionality.

The QR code library is bundled with the plugin under:

```text
VCardPro/vendor/qrcode/
```

See its included `LICENSE` file for the applicable third-party license.

## Included Libraries

VCard Pro includes the following third-party components:

### GLightbox

Used for the image gallery lightbox.

```text
VCardPro/assets/glightbox/
```

### Splide

Used for optional services, products and gallery carousels.

```text
VCardPro/vendor/splide/
```

### QR Code library

Used to generate QR codes.

```text
VCardPro/vendor/qrcode/
```

The relevant third-party license files are included with the plugin where applicable.

## Data Storage

VCard Pro uses SQLite3.

The database is:

```text
data/other/VCardPro.db
```

Cards are stored in the `vc_cards` table.

Card settings are stored as JSON within the database.

The plugin automatically creates the database and table when it is loaded.

## Security

The plugin includes input sanitisation for card settings, including:

- Card slugs
- Hex theme colours
- Business hours
- Repeatable service/product entries
- Gallery entries
- Custom links

Uploaded image references are reduced to their filename component before being stored.

Card-specific database queries use prepared statements where appropriate.

As with any CMS plugin, keep GetSimple CMS CE, PHP and the plugin itself up to date.

## Languages

The plugin currently includes:

```text
en_US
es_ES
```

Language files are located at:

```text
VCardPro/lang/
```

Additional translations can be added following the existing GetSimple i18n format.

## File Structure

```text
VCardPro.php
VCardPro/
├── admin/
│   ├── cards-list.php
│   └── edit-card.php
├── assets/
│   ├── .htaccess
│   ├── bg.jpg
│   ├── favicon.png
│   └── glightbox/
│       ├── .htaccess
│       ├── glightbox.min.css
│       ├── glightbox.min.js
│       └── index.html
├── lang/
│   ├── .htaccess
│   ├── en_US.php
│   └── es_ES.php
└── vendor/
    ├── qrcode/
    │   ├── .htaccess
    │   ├── LICENSE
    │   └── qrcode.php
    └── splide/
        ├── .htaccess
        ├── LICENSE
        ├── splide.min.css
        └── splide.min.js
```

## Troubleshooting

### VCard Pro does not appear in the admin area

Check that:

- `VCardPro.php` is directly inside the `plugins` directory.
- The `VCardPro` directory is directly inside `plugins`.
- PHP can load SQLite3.
- The plugin is activated.

### "SQLite3 required" / database errors

Make sure the PHP installation has the SQLite3 extension enabled.

After enabling it, restart the web server/PHP service.

### The card does not appear

Check that:

1. The card exists in **VCard Pro**.
2. The card is enabled.
3. The slug in `get_vcard('...')` exactly matches the VCard Pro card slug.
4. If using `$vcard_map`, the GetSimple page slug is correctly mapped to the VCard Pro card slug.
5. The GetSimple page is using the correct theme template.

### PWA / Install as App is not available

Make sure:

- `get_vcard_head('card-slug')` is inside `<head>`.
- The site is being served over HTTPS in environments that require a secure context.
- The browser supports the relevant PWA functionality.
- The card is enabled.

Some browsers, particularly on iOS, use their own installation workflow.

## Credits

**VCard Pro**  
Created by **risingisland**

Website / support:

https://ko-fi.com/ericmontgomery

Bundled third-party libraries retain their respective authors and licenses. Please refer to the included license files for details.

## Changelog

### 1.0

- Initial VCard Pro release.
- Multiple digital business card support.
- SQLite3 storage.
- Contact/vCard generation.
- QR code support.
- PWA / Install as App support.
- Responsive card rendering.
- Social and custom links.
- Services and products.
- Image gallery and lightbox.
- Optional carousels.
- Business hours and open/closed status.
- English and Spanish translations.
