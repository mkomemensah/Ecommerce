# Photography & video shot list

I cannot download media from inside the build environment, and I will not invent URLs.
Download these from https://unsplash.com or https://pexels.com (free licences; check each
photo's page), save them with EXACTLY these filenames, and the site picks them up
automatically. Until a file exists, the site shows a branded placeholder - nothing breaks.

Tips: square crop (1200x1200) for products, JPG ~80% quality, consistent warm lighting.
Search terms are suggestions only - always match the photo to the product.

## products/ (one per cookie, square)
| File | Search for |
|---|---|
| classic-chocolate-chip.jpg | "chocolate chip cookie close up" |
| double-chocolate-fudge.jpg | "double chocolate cookie" |
| gooey-salted-caramel.jpg | "caramel cookie broken gooey" |
| red-velvet-cream-cheese.jpg | "red velvet cookie" |
| peanut-butter-crunch.jpg | "peanut butter cookie" |
| oatmeal-cinnamon-raisin.jpg | "oatmeal raisin cookie" |
| white-chocolate-raspberry.jpg | "white chocolate raspberry cookie" |
| vegan-oat-and-cocoa.jpg | "oat chocolate cookie" |
| lemon-blueberry.jpg | "lemon blueberry cookie" |
| triple-chocolate-brownie.jpg | "brownie cookie chocolate" |
| pistachio-crunch.jpg | "pistachio cookie" |
| harmattan-spice.jpg | "ginger spice cookie" |

## banners/
| File | Use |
|---|---|
| hero.jpg | Hero poster / fallback (landscape, 2000x1100): cookies on a pink or cream surface |

## videos/ (keep each under ~8 MB, 1080p or lower, H.264 MP4, no audio needed)
| File | Use |
|---|---|
| hero.mp4 | Looping muted hero (cookie broken apart, chocolate pour, fresh from the oven) |

## Cookie Lab (Phase 3)
The Cookie Lab shows each flavour inside the box using the product photo, cropped to a circle
(`object-fit: cover`). Product photos with the cookie centred on a plain background look best.

## Status (Nov 2026)
All 12 product photos, `banners/hero.jpg`, `banners/hero-video-poster.jpg` and `videos/hero.webm` are now in place
(sourced from Wikimedia Commons; attribution lives in `views/credits.php`, linked from the footer).
To swap any of them, overwrite the file with the same name. An optional `videos/hero.mp4` is also picked up if present.
