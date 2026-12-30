=== Bandwidth Saver: Image CDN ===
Contributors: imgpro
Tags: image cdn, cdn, images, core web vitals, page speed
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Serve your images from the img.pro image CDN. Each image is copied to your own img.pro project the first time a page shows it.

== Description ==

**Image CDN for WordPress, powered by img.pro.**

Heavy images slow down your site. When images lag, visitors leave, Core Web Vitals suffer, and search rankings drop.

Bandwidth Saver serves the images on your pages from your own [img.pro](https://img.pro) project, through img.pro's image CDN. Each image is copied the first time a page shows it, so your project holds the images visitors actually see and nothing else. Your server stops sending image bytes to every visitor, and pages load faster.

**Your files, your account.** Images are uploaded straight from your server's disk, so it works on staging sites, password-protected sites and sites that are not public yet. Everything lives in an img.pro project you own, and you can delete it from the plugin at any time. Copies on img.pro can be loaded by anyone who has their address.

= How It Works =

1. Sign in to img.pro, open your project, and create an API key with Read and Write permission.
2. Paste the key in **Settings > Bandwidth Saver**.
3. The first time a page shows an image, the plugin copies it to your project in the background. Until the copy is ready, the image loads from your server.
4. From then on, pages load the image from img.pro. Images no page shows are not copied unless you copy them from the Media Library, so until then they use none of your project's images.

WordPress stays in charge of your images. On img.pro's paid plans, a JPEG or WebP photo is copied once, at its full size, and img.pro makes its other sizes from that copy, at the dimensions WordPress gave them. Sizes img.pro cannot make that way, such as cropped thumbnails, are copied unchanged, and so is every size in a project without transformations: one on Free, or with that add-on turned off. Either way your theme, srcset and image editor keep working exactly as before.

= Why Use an Image CDN? =

* **Faster page loads.** Images come from img.pro's global network instead of your web host.
* **Better Core Web Vitals.** Faster image delivery helps LCP (Largest Contentful Paint).
* **Less load on your server.** Your host no longer serves image traffic for copied images.
* **Safe by design.** If img.pro cannot deliver an image, the browser loads it from your server instead.

= Supported Image Formats =

JPG, PNG, GIF, WebP, AVIF and HEIC, up to 20 MB per file.

SVG, BMP, ICO, TIFF, animated PNGs and files over 20 MB stay on your server and keep working as normal.

= Pricing =

The plugin is free. Storage and delivery are provided by your img.pro project. Its plan says how many images the project keeps, how many new ones it adds in a month, and how many transformations it includes in a month. Bandwidth is not counted.

Your project's first 100 images are free. To keep more than 100, or to add more than 100 in a month, the project needs a plan:

* **Start**: 1,000 images, for $1 a month.
* **Growth**: 10,000 images, for $10 a month.
* **Unlimited**: unlimited images, for $29 a month.

Each includes 1,000 uploads and 1,000 transformations a month, and can go past them at $1 for each 1,000 of either, up to a spending limit. The project's Owner or an Admin sets the limit in the project's Settings on img.pro. It begins at zero, so nothing extra is charged until they raise it.

See [img.pro pricing](https://img.pro/product/pricing) for the current plans.

On a paid plan, a photo is one image, and each size img.pro makes of it is one transformation. WordPress saves every photo in several sizes, and when a page shows a photo, its srcset offers the browser most of them, so a new photo usually uses 1 image and 3 to 5 transformations. That makes 1,000 transformations about 200 to 300 new photos a month. A size is made and counted once, however often it is viewed.

These are copied as they are and count as one image each: cropped sizes, such as square thumbnails and WooCommerce's product thumbnails, and every size of a PNG, GIF, AVIF or lossless WebP. A project on Free, or with the Transformations add-on turned off, has no transformations, so there every size of a photo is copied too, usually 4 to 6 for a photo on a page. Images no page shows use nothing, unless you copy them yourself.

Months start on the 1st (UTC). Deleting an image makes room among the images your project keeps, but the month's counts stay as they are.

Moving a big site? Write to support@img.pro and we'll plan the move with you.

= The Media Library =

* An **img.pro** column in list view, and an img.pro line in each image's details, show whether an image is copied, queued, not copied yet, or stays on your server, and why a copy failed.
* **Copy to img.pro** copies an image ahead of time, from its row, its details or its edit screen. To copy several, select them in list view and choose Copy to img.pro from Bulk actions.
* **Copy img.pro URL** copies the address of an image's img.pro copy, for images used where Bandwidth Saver does not change URLs, such as theme CSS.

= What Gets Served From img.pro =

* Images from your media library that your pages show, in every size they use
* Images inserted in posts, pages and widgets
* Featured images and images your theme or plugins output with `wp_get_attachment_image()`, such as WooCommerce product images, including srcset
* Images your posts load from other websites, such as an earlier domain of your site or an image inserted from a URL. img.pro copies each one from its address the first time a page shows it. You can turn this off in **Settings > Bandwidth Saver**.

Theme files and other files on your own server that are not in the media library are left alone.

= Works With Your Theme and Plugins =

* **Block editor and classic editor**
* **WooCommerce** product images and gallery thumbnails
* **Page builders** that output standard media library image URLs
* **Lazy loading**, native and plugin-based
* **Responsive images** with full srcset support
* **Caching plugins** such as WP Rocket, LiteSpeed Cache, W3 Total Cache and WP Super Cache

= Need Video or Audio? =

This plugin is for images only. Video, audio and other files keep loading from your server.

== Installation ==

1. Install and activate the plugin.
2. Sign in at [img.pro/apps](https://img.pro/apps) and open a project. A new account opens on its first one. To make another, choose **New project** on the **Projects** page, then **Create project**. A project's first 100 images are free.
3. In a new project, choose **Create a key**. In any other, open **API keys** and choose **New key**, with **Read** and **Write** ticked. img.pro shows the key once, so copy it.
4. In WordPress, go to **Settings > Bandwidth Saver**, paste the key and click **Connect**.

From then on, each image is copied the first time a page shows it, and switches to img.pro as soon as its copy is ready. The settings page shows how many files are copied, queued and not copied yet.

On a multisite network, each site connects its own key from its own **Settings > Bandwidth Saver** page.

== Frequently Asked Questions ==

= Do I need an img.pro account? =

Yes. Bandwidth Saver 2.0 serves images from your own img.pro project, so you need an img.pro account and an API key. See [img.pro pricing](https://img.pro/product/pricing) for what it costs.

= Will this change the files on my server? =

No. Your original files stay on your server and your database keeps its normal URLs. The plugin only uploads copies to img.pro and changes image URLs on your public pages. Deactivate it and every image loads from your server again.

= How many img.pro images will my site use? =

Only images your pages show are copied. On a paid plan, a JPEG or WebP photo is one image, and img.pro makes its other sizes, each of which is one transformation: usually 3 to 5 for a photo. Cropped sizes, and every size of a PNG, GIF, AVIF or lossless WebP, are copied as they are, one image each. A project without transformations, on Free or with that add-on turned off, gets every size of a photo that way, usually 4 to 6. Images no page shows, such as old uploads nothing links to, use none. Images your posts load from other websites count too, one image each. A file that is copied again, such as a regenerated thumbnail, is a new image of the month again. The settings page shows how many files are copied, how many images your project stores, and how many images and transformations it used this month.

Copies made by an earlier version of the plugin, which copied every size, stay as they are and keep working. They are not copied again.

= Can I copy an image before a page shows it? =

Yes. In the Media Library, choose **Copy to img.pro** under the image in list view, or in its details. To copy several, select them in list view and choose **Copy to img.pro** from Bulk actions. Every size of the image is copied, also the ones no page shows. Each uses one transformation of the month if img.pro makes it, or one image of your project if it is copied, as every size is in a project without transformations.

Bandwidth Saver changes image URLs in post content, widgets, featured images and images output with `wp_get_attachment_image()`. Images whose URL a theme or plugin reads directly, such as background images in theme CSS or a social sharing image, keep their server address; copy them and use **Copy img.pro URL** in their details.

= What happens when my img.pro project reaches a limit of its plan? =

Images that were already copied keep loading from img.pro, and new ones keep loading from their original address. At a limit of images, copying pauses. At the limit of transformations, only the sizes img.pro makes wait. The settings page says which limit it is:

* **The images your project keeps.** The project's Owner or an Admin can upgrade it in its Settings on img.pro, or you can delete media you no longer use in WordPress, which deletes its copies too. Copying starts again on its own once the project has room.
* **The transformations of the month.** Sizes img.pro has not made yet load from your server until the 1st, and are made then on their own. That goes for most new photos; cropped sizes, PNGs and photos your pages show at full size are still copied. For more, the project's Owner or an Admin can set a spending limit in its Settings on img.pro, or raise it.
* **The new images of the month.** Copying starts again on its own on the 1st. To copy sooner, the project's Owner or an Admin can open its Settings on img.pro. On Free, they can upgrade the project. On a paid plan, they can set a spending limit, or raise it. Deleting media does not help here.

After a change there, open or reload the settings page to copy right away.

Deleting this site's images in the img.pro project itself does not make room for long: WordPress still uses those files, so Bandwidth Saver notices the missing copies (it checks up to 200 of its copies every hour, oldest first) and copies the files again, as new images of the month. Until then, pages load those images from your server.

= Does img.pro resize or convert my images? =

If your project has transformations, as on img.pro's paid plans, it makes the smaller sizes of JPEG and WebP photos from the copy of the full size, at the dimensions WordPress gave them, give or take a pixel in height, and Bandwidth Saver checks each one before a page uses it. Otherwise WordPress's own files are copied, every size as it is. WordPress still creates every size on your server too, for pages to fall back to. Where a size is not simply the photo made smaller, WordPress's own file is copied: cropped sizes, PNGs, GIFs and AVIFs, animated images, lossless WebP files (mostly logos and screenshots), and photos whose rotation WordPress did not apply. Bandwidth Saver also compares each size with the full photo first, so a size that a plugin gave a watermark or cropped by hand is copied as it is. A mark too faint to notice may be missed: developers can keep any size with the `imgpro_cdn_make_size` filter.

img.pro sets the quality of the sizes it makes. If an image optimizer compresses the files on your server hard, they can be lighter than img.pro's. To have your own files copied instead, return false from the `imgpro_cdn_make_size` filter. It applies to sizes not made yet.

img.pro serves a high-quality copy in the same format (lossless for PNG). It removes hidden photo metadata, such as camera details and GPS location, and converts colors to sRGB. HEIC files are served as JPEG. Animated PNGs stay on your server, because img.pro shows PNGs as still images. The files you uploaded are stored unchanged.

= Can several sites use the same img.pro project? =

Yes. Each image is labelled with the site it came from, and the plugin only lists or deletes images that carry its own site's label. All sites share the project's limits: the images it keeps, and the new images and transformations of the month.

= I copied my site to a staging site. What should I do? =

A copy of your site keeps the original site's img.pro connection. On the copy, go to **Settings > Bandwidth Saver** and click **Disconnect and keep images**. If you want the copy to use img.pro too, connect it again afterwards (any key works, even one for the same project): it then gets its own label and copies its own images, and never touches the original site's. While a copy is still connected as the original, deleting media there also deletes the original site's copies from img.pro. Never click **Delete images from img.pro and disconnect** on a copy that is still connected as the original: it deletes the original site's images.

= What happens when I delete or edit an image in WordPress? =

Deleting an image deletes its copies from img.pro. Editing an image (crop, rotate, scale) creates new files, which are copied the first time a page shows them, or right away with **Copy to img.pro**. WordPress keeps the previous files so you can restore them, and posts may still use them, so their copies stay on img.pro until WordPress deletes those files.

= How do I remove my images from img.pro? =

Go to **Settings > Bandwidth Saver** and click **Delete images from img.pro and disconnect**. This deletes every image this site uploaded and forgets the API key. Uninstalling the plugin does not delete anything on img.pro, so you can reinstall and reconnect to the same project without uploading again. If the site's address changed since it first connected, a reinstalled plugin cannot find those copies and uploads the files again, leaving the old copies in your project. To avoid that, click **Delete images from img.pro and disconnect** before uninstalling. On a copy of another site, such as a staging copy, use **Disconnect and keep images** instead.

= What happens if img.pro is unavailable? =

Each image keeps a copy of its original URL, and the browser falls back to your server if img.pro does not answer. Visitors still see every image.

Copying waits and tries again later, without marking your images as failed. If it waits for a long time, click **Try again now** on the settings page to try again right away.

= I use a page cache. When do images switch to img.pro? =

Image URLs are chosen when a page is rendered, and a cached page keeps the URLs it was saved with. The first time a page is rendered after you connect, it asks for copies of its images and still shows them from your server, and your cache stores that version. Once the settings page shows nothing waiting to be copied, clear your page cache to switch those pages to img.pro. Clear it too after you replace an image, or delete one in your project on img.pro: saved pages still have the old address.

= My posts show images from other websites. Are those copied too? =

Yes, unless you turn off **Images from other websites** in **Settings > Bandwidth Saver**. WordPress shows any image a post points to, wherever it is: an image inserted from a URL, another website's image, or your own site's images at an earlier domain. The first time a page shows one, img.pro copies it from its address, and from then on the page loads the copy. Each copy counts as one image in your project.

An image at your site's earlier domain that WordPress recognizes as one of your media library files (it adds that file's sizes to the page) uses the copy of your own file instead, and so does an image at your own address with or without www. These keep loading from where they are:

* Images img.pro cannot reach, such as ones on a local or private address, and images whose website refuses or fails to send them.
* Tracking pixels and images from ad and analytics services, which have to keep reaching their own servers.
* Addresses that change from one view to the next, such as signed or expiring links.
* Images in a preview or in a post that is not published yet; they are copied once the post is public.

Copy only images you have the right to use. A copy is made once: if the image at that address changes later, the copy does not. An animated PNG from another website becomes a still image, like any PNG on img.pro. Copies stay in your project, also after a post stops showing them or you turn the setting off, until you click **Delete images from img.pro and disconnect**. Developers can leave out more images with the `imgpro_cdn_copy_remote_image` filter.

= Can I use my own domain for image URLs? =

Not at the moment. Images are served from img.pro's own domain.

= I used version 1.x. What changed? =

Version 2.0 replaces the old managed CDN and the self-hosted Cloudflare Worker with img.pro. Bandwidth Saver no longer uses the old service, so after updating your images load from your server until you connect an img.pro API key. Old settings, subscriptions and custom domains do not carry over.

== Screenshots ==

1. Connect your img.pro project with an API key
2. See what is copied to img.pro, how many images your project stores, and what it used this month
3. The img.pro column and Copy to img.pro in the Media Library

== Privacy ==

The plugin does not add cookies, tracking scripts or analytics to your site.

When you connect an img.pro API key, the plugin uploads the image files your pages show, the full size of each photo img.pro makes sizes of, and the images you copy from the Media Library, to your img.pro project. Images your pages load from other websites are copied by img.pro from their address, so those websites receive a request from img.pro. Each upload includes your site's address, the attachment ID, the image size name, its path in the uploads folder, its file size and a fingerprint of its contents (an MD5 hash), so the plugin can find and manage its images later. Your API key is stored encrypted in your WordPress database.

Images on img.pro are public: anyone who has an image's img.pro address can load it, without a key. Copying from a private, password-protected or staging site makes those images reachable at their img.pro address. The address of a size img.pro makes is the full photo's address with a width behind it, so anyone who sees a small size of a photo can load the full photo too, also when no page shows it or your server blocks it. To avoid that, return false from the `imgpro_cdn_make_size` filter before you update from an earlier version or connect: each size is then copied under an address of its own. Sizes img.pro has already made keep their address. To replace those, add the filter, click **Disconnect and keep images** in **Settings > Bandwidth Saver**, and connect again. Addresses already given out work until the photo is deleted from your project.

Visitors' browsers load copied images from img.pro, so img.pro receives the usual request data a browser sends to any website, such as IP address and user agent.

== External Services ==

This plugin connects to **img.pro**, an image hosting and CDN service, to store your images and deliver them to visitors. Nothing is sent until you paste an img.pro API key on the settings page.

* **img.pro API** (`api.img.pro`): used to check your API key and plan, upload images, list the images this site uploaded and delete them. Data sent: your API key, image files from your media library, and the site address, attachment ID, size name, file path, file size and MD5 hash of each image, plus the address of each image from another website that a page shows (img.pro then fetches it from that address). Requests are made when you connect, when a page shows an image that is not copied yet (it is uploaded in the background), when you copy images from the Media Library, when images are deleted or replaced, during the background sync, and when you view the settings page or, while copying is paused, the Media Library.
* **img.pro CDN** (`src.img.pro`): visitors' browsers load copied images from this domain. Your server connects to it too, if your project has transformations, to have each size of a photo made and checked once; the request names the site's address. If your host only allows connections to some addresses, allow both `api.img.pro` and `src.img.pro`.

Service provider: img.pro. [Terms of Service](https://img.pro/terms), [Privacy Policy](https://img.pro/privacy).

== Changelog ==

= 2.1.1 =
* Changed: img.pro calls an App a project now, and so does the plugin. Nothing changes in your setup or your API key.
* Changed: On img.pro, the Start plan is $1 a month, and every paid plan can go past the uploads and transformations it includes, up to a spending limit. At a limit on Start, the plugin now says to set or raise it, and it no longer warns you while there is money left.
* Changed: The steps to get an API key name img.pro's pages and buttons as they are now.
* Fixed: The plugin also warns you near the month's included uploads when your spending limit is already used up.

= 2.1.0 =
* New: On img.pro's paid plans, a JPEG or WebP photo is copied to your App once, at its full size, and img.pro makes its other sizes from that copy. A photo that used 4 to 6 images of your App now usually uses 1, and each size img.pro makes counts as one transformation of the month.
* New: The settings page shows how many transformations your App used this month, warns you when few are left, and says what you can do to get more.
* New: When the month's transformations are used up, the sizes img.pro has not made yet load from your server and are made on their own on the 1st.
* New: A size that does not look like the full photo, such as one with a watermark or cropped by hand, is copied as it is. The `imgpro_cdn_make_size` filter does the same for any size.
* Note: The address of a size img.pro makes leads to the full photo too, without its width. If your full photos should not be public, see Privacy.
* New: Your server connects to `src.img.pro` too, not only to `api.img.pro`. If your host only allows some addresses, allow both.
* Unchanged: Images already copied stay as they are. Cropped sizes, and every size of a PNG, GIF, AVIF or lossless WebP, are still copied one by one, and so is every size in an App without transformations, such as one on Free.

= 2.0.4 =
* Changed: On img.pro, an App's plan, add-ons and spending limit are now in the App's own Settings, and the plugin says so.
* Changed: When the month's new images are used up, the plugin names what helps on your plan: a spending limit on Growth and Unlimited, or an upgrade on Start and Free.
* Fixed: The plugin warns you again when few new images are left in the month, also when the Uploads add-on is on without a spending limit.

= 2.0.3 =
* Changed: img.pro's plans now say how many images an App keeps and how many new ones it adds in a month. Start keeps 1,000, Growth 10,000, and Unlimited as many as you like. Each adds up to 1,000 new ones a month. An App's first 100 images are free.
* New: The settings page shows how many new images your App added this month, and warns you when few are left.
* New: When the month's new images are used up, copying pauses and starts again on its own on the 1st. The settings page and the Media Library say so, and what you can do to copy sooner.
* Fixed: At the month's limit, the settings page no longer reloads over and over.

= 2.0.2 =
* Changed: The settings page and this page say that an App's first 100 images are free.

= 2.0.1 =
* Changed: img.pro has new plans. An App's first 100 images are free. Start holds up to 1,000 images, Growth up to 10,000, and Unlimited has no image limit. An App at or over its limit keeps every image it has, and those keep loading from img.pro. New ones keep loading from their original address until the App has room.
* Changed: The settings page links to img.pro's plans instead of repeating their limits.
* Fixed: The settings page names your App's plan when it is Start or Growth.
* Fixed: The notice for a full App no longer suggests a plan img.pro does not sell any more.
* Fixed: Deleting the only images a site had copied now deletes their copies from img.pro at once. They stayed in the App until another image was copied.
* Fixed: The texts about API keys match img.pro, which has one kind of key now. No key works while its App is paused.
* Tested with WordPress 7.2.

= 2.0.0 =
* New: Bandwidth Saver now runs on img.pro. Connect your own img.pro App with an API key.
* New: Images are uploaded from your server's disk, so staging, private and local sites work.
* New: Images are copied on demand, the first time a page shows them, so your App only holds images visitors see.
* New: An img.pro column in the Media Library, and Copy to img.pro from an image's row, details or edit screen, or as a bulk action.
* New: Images posts load from other websites, such as an earlier domain or an image inserted from a URL, are copied too, by their address. On by default; you can turn it off in Settings > Bandwidth Saver.
* New: The settings page shows what is copied, queued and not copied yet, with retries and error details.
* New: Every WordPress image size is served from img.pro, including srcset.
* New: Deleting an image in WordPress deletes its copies from img.pro, and regenerated thumbnails replace theirs.
* New: Several sites can share one img.pro App. Each site only manages its own images; a copy of a site, such as a staging copy, needs its own connection.
* New: "Delete images from img.pro and disconnect" removes every image the site uploaded.
* New: Settings page shows your img.pro plan and how many images your App stores.
* New: Copy img.pro URL in an image's details, for images used where Bandwidth Saver does not change URLs.
* Removed: The managed CDN and its old $9.99 a month plan, custom CDN domains and the self-hosted Cloudflare Worker mode.
* Removed: Bandwidth and request charts.
* Removed: The HTML comment and X-Image-CDN-Version header the plugin added to every page.
* Changed: SVG, BMP, ICO, TIFF, animated PNGs and files over 20 MB stay on your server.
* Changed: Settings from 1.x are not kept. After updating, images load from your server until you connect an img.pro API key.

= 1.1.3 =
* Fixed: Source URLs section showing empty on initial page load
* Fixed: Custom domain removal failing on sites with stale local data
* Fixed: Paid plans blocked from adding source URLs (unlimited domains)
* Fixed: Stale cached data overwriting settings after domain changes
* Improved: Custom domain state now syncs correctly when removed server-side

= 1.1.2 =
* New: Cleaner dashboard — see only what matters for your plan
* Fixed: Subscription not activating after checkout in some cases
* Fixed: Compatibility with accounts created in earlier versions
* Improved: Streamlined settings page with fewer distractions

= 1.1.1 =
* Fixed: Subscription status now updates correctly after checkout
* Improved: Smoother activation experience

= 1.1 =
* Changed: Converted from Media CDN to Image CDN
* Removed: Video, audio, and HLS streaming support (use Unlimited CDN plugin instead)
* Simplified: Image-only focus for better positioning and simpler codebase
* Updated: All UI text and documentation for Image CDN

= 1.0 =
* New: Rebranded as "Bandwidth Saver: Unlimited Media CDN"
* New: Simplified pricing - single Unlimited tier at $9.99/mo
* New: Video and audio CDN support with range requests
* New: HLS streaming support (M3U8 and TS segments)
* New: Request-based analytics (bandwidth tracking deprecated)
* Improved: Media-focused messaging and UI
* Improved: Unlimited bandwidth for paid tier

== Upgrade Notice ==

= 2.1.1 =
img.pro calls an App a project now, its Start plan is $1 a month, and every paid plan can go past what it includes. This version says so. Nothing changes in your setup or your API key.

= 2.1.0 =
On img.pro's paid plans, a photo now takes one image of your App, not 4 to 6: img.pro makes its other sizes, which count as transformations of the month. Images already copied stay as they are. If your host only lets your server reach some addresses, allow src.img.pro too.

= 2.0.4 =
img.pro moved an App's plan and add-ons to its Settings. This version says where to go when your App reaches a limit, and warns you before it does.

= 2.0.3 =
img.pro's plans now count the new images an App adds in a month. This version shows that number, and pauses until the 1st when it is used up. Please update: at that limit, the settings page of earlier versions keeps reloading.

= 2.0.2 =
Only words changed: the settings page says that your App's first 100 images are free.

= 2.0.1 =
img.pro has new plans. This version links to them, and names your App's plan correctly on the settings page.

= 2.0.0 =
Major change: the managed CDN and self-hosted mode are gone. Bandwidth Saver now uses your own img.pro App. After updating, images load from your server until you connect an img.pro API key. If you use a page cache, clear it after updating.

== Support ==

* [Support Forum](https://wordpress.org/support/plugin/bandwidth-saver/)
* [img.pro API documentation](https://img.pro/api)
