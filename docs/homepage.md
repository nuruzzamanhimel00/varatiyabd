# Home page and page banners

How the home page, the sections it shares with other pages and the drawn banners of the other public pages are built, what admins can change, and where the pictures come from.

## In short

- `GET /` and `GET /en`: `App\Http\Controllers\Public\HomeController`, page `resources/js/pages/public/home.tsx`, sections in `resources/js/components/home/`.
- Admin: `/admin/homepage` (`Admin\HomePageController`, pages in `resources/js/pages/admin/homepage/`). Saving is live at once; there is no draft.
- Text and pictures are editable. Listings, categories, areas and every number come from the database and cannot be typed in.

## Sections

The keys are in `App\Enums\HomeSectionKey`, in the default order. The hero is always first and always visible.

| Key          | What it shows                                               | Settings besides title and subtitle                                                                          |
| ------------ | ----------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| `hero`       | Drawn street (or photo slider) and search                   | Drawing or photos, text on the "to let" board, 1 to 5 slides with alt text, seconds between slides (4 to 15) |
| `categories` | Main categories with a photo, and types that have listings  | One picture per category                                                                                     |
| `featured`   | Selected listings                                           | Automatic or hand-picked, how many                                                                           |
| `story`      | The brand film                                              | YouTube link, button text, picture before the video starts, other pages                                      |
| `stats`      | Live totals as a pop-up map                                 | Order, wording and visibility of the six numbers (at least three visible), smallest number worth showing     |
| `map`        | Small live map                                              | Button text. Left out while the map search is switched off                                                   |
| `budget`     | Rent slider over a street; windows light up per category    | Where the slider starts, highest budget, other pages                                                         |
| `latest`     | Newest listings that are not already under `featured`       | How many                                                                                                     |
| `areas`      | Areas with the most listings, districts, newly listed areas | How many                                                                                                     |
| `how`        | Steps for seekers and for owners                            | Steps; at least one in each group                                                                            |
| `approval`   | How a listing gets approved                                 | 3 to 5 steps, text on the stamp                                                                              |
| `why`        | Reasons                                                     | Reasons with an icon from a fixed list                                                                       |
| `visit`      | Viewing checklist on a drawn room                           | 4 to 7 tips, each tied to a different thing in the room, stamp and button text, other pages                  |
| `owner`      | Invitation to post a listing                                | Button text, picture, text on the "to let" board                                                             |
| `faq`        | Questions and answers                                       | Questions                                                                                                    |

The numbers are public listings, approved owners, approved renters, areas with listings, verified owners and rented listings (`DiscoveryStats::communityCounts()`). Pending, suspended and blocked accounts are not counted. A number below the chosen minimum is left out, and with fewer than three left the whole section is hidden.

The budget slider stops at the rents in `HomePage::BUDGETS`. Each category has its live count per stop (`DiscoveryStats::countsUpTo()`), and the links open the same listings through `max_rent`. The section is left out when no public listing is within the highest budget.

The story plays our own film, `public/videos/story.mp4`, until an admin gives a YouTube link; clearing the link brings the film back. Only the video id is stored (`App\Support\YouTube`), and other sites are refused. Visitors get a picture first, and nothing is loaded before they press play. The YouTube player comes from `youtube-nocookie.com`, which is the one host `SecurityHeaders` lets pages frame besides the ad hosts. The five people below it (`StoryCast.tsx`) say what they are looking for; with our own film they also jump to their part, and the one the film is about turns by themselves. Their names, lines and seconds are in the code (`lib/story.ts`, `home.story.*`), so change them together with the film. The film's source is in `demo/brand-video/`; the site has a smaller copy (1280×720) of `out/full.mp4`.

### Sections on other pages

`story`, `stats`, `budget`, `approval` and `visit` can also be on about, how it works, safety, help and every listing page (`HomePage::PLACES`, ticked under "Other pages to show it on"). Until an admin saves: `story` and `stats` on about, `approval` on how it works, `visit` on safety and listings (`HomeSectionKey::defaultPlaces()`). Hiding a section on the home page does not change the other pages.

`App\Services\Cms\SectionFigures` adds the live numbers and builds the `extra` prop; `ExtraSections.tsx` draws it.

"Featured" is not a paid or stored flag. Hand-picked listings come first, and free places are filled with public listings that have a photo, verified owners first, then the newest. A picked listing that is rented, hidden or expired drops out by itself, and the admin page says so.

## Storage

- Table `home_sections`: `key`, `is_visible`, `sort_order`, `content` (JSON, every text as `{bn, en}`), `settings` (JSON), `updated_by`. A row exists only after an admin has saved something, so nothing needs seeding.
- `App\Services\Cms\HomePage` merges saved values over the built-in text in `lang/{bn,en}/home.php` and the default pictures. A blank English field falls back to the built-in English text, then to the Bangla text.
- "Restore the original" clears `content` and `settings`, and keeps the position and visibility.
- Sections are cached and the cache is cleared on every save. Counts and areas (`App\Services\Search\DiscoveryStats`) are cached for five minutes, so a new listing can take that long to change a number.

## Pictures

- Built-in: `public/images/home/`, WebP at 640, 1024 and 1600 px.
- Uploads: checked and re-encoded by `App\Services\Cms\HomeImages` into the same three widths, on the uploads disk under `home/`. Smallest size is 1200×675 for the hero and the story and 800×600 elsewhere. A replaced upload is deleted; built-in pictures never are.
- `HomeImage.tsx` shows plain green when a picture is missing.

### Licences

`story` and the people in `story/` are our own drawings (`node render.mjs full poster` and `full cast` in `demo/brand-video/`). All other built-in pictures are under the [Pexels License](https://www.pexels.com/license/): free for commercial use, changes allowed, credit not required. The same list is in `public/images/home/CREDITS.json`.

| File                   | Title                                      | Author          | Source                                                                 |
| ---------------------- | ------------------------------------------ | --------------- | ---------------------------------------------------------------------- |
| `hero-dhaka`           | City buildings under blue sky, Dhaka       | Ferdous         | <https://www.pexels.com/photo/13525370/>                               |
| `hero-block`           | Colorful apartment building in Savar       | Shrabanmonir    | <https://www.pexels.com/photo/39616235/>                               |
| `hero-living`          | Bright living room with city view          | Naimbic         | <https://www.pexels.com/photo/2030037/>                                |
| `category-residential` | Residential buildings in warm sunset light | Gaurav Nik      | <https://www.pexels.com/photo/14043284/>                               |
| `category-commercial`  | Interior of a boutique with clothes        | Rachel Claire   | <https://www.pexels.com/photo/5490970/>                                |
| `category-office`      | Open office interior with desks and chairs | Myhq Workspaces | <https://www.pexels.com/photo/5444186/>                                |
| `category-industrial`  | Warehouse with Concrete Floors             | Tiger Lily      | <https://www.pexels.com/photo/warehouse-with-concrete-floors-4483610/> |
| `owner`                | White apartment buildings with balconies   | Dropshado       | <https://www.pexels.com/photo/7672061/>                                |

## Page banners

`App\Enums\PageBannerKey` lists the public pages with a banner and `forRoute()` maps route names to them. The current page's banner is the shared Inertia prop `banner`, or null when the page has none.

- Admin: `/admin/page-banners` (`Admin\PageBannerController`): show or hide, one of seven drawings, or an own picture (800×600 or larger). "Restore the original" keeps the visibility.
- Text: listings, contact, sign in, registration and password recovery have their own title and subtitle. About, how it works, safety, help and FAQ take theirs from `/admin/pages`; category and area pages name the category or area.
- Table `page_banners`; a row exists only after a save. `App\Services\Cms\PageBanners` puts it over `lang/{bn,en}/banners.php` and shows the built-in banner if the table cannot be read.
- Browser: `PageBanner.tsx` for ordinary pages, `AuthLayout.tsx` for the sign-in pages.
- The drawing on the 404 page and on empty search results is part of the code, not the CMS.

## Drawings and motion

- Drawings are our own SVG in `resources/js/components/art/`. Motion is CSS in `resources/css/motion.css` and four hooks (`useInView`, `useCountUp`, `useTilt`, `useGlide`). There is no animation library.
- Only `transform` and `opacity` move. An entrance ends within five seconds; after that things move only when someone points, taps or focuses.
- With reduced motion everything shows its final state. Nothing is told by hover alone, and screen readers get the final number, not the counting.
- From a card to its listing the photo grows into the gallery with the browser's own view transition (`lib/listingPhoto.ts`). Only one element may carry the name `listing-photo`. Browsers without view transitions just open the page.
- An element that also moves on hover must not keep the last frame of its entrance (`both` or `forwards`): that frame wins over the hover style.

## Rules to keep

- Everything an admin types is plain text. No field takes HTML, and the only link is the YouTube address of the story; button targets are fixed in the code.
- A saved picture name must be one the section already uses, so a request cannot point the page at another file.
- All admin routes need `auth`, `approved` and `role:admin`, and changes go to the activity log.
- The home page looks up the viewer's favourites in one query for both lists (`CardFavouritesTest`).
- The photo slider has a pause button, waits while the pointer or focus is on it, and does not start by itself with reduced motion.

## Hero search

It opens `/properties` with `category`, `subcategory`, `division`, `district` and `max_rent`; empty fields are left out (`heroSearchParams` in `resources/js/lib/home.ts`). "Near me" opens `/map-search?lat=&lng=`.

## Navigation

`PublicLayout` reads categories and busiest areas from the shared prop `siteNav` (`HandleInertiaRequests`). The menu has little room at 1280 px: check both languages, signed in and out, after adding or renaming an entry.

## Adding a section

Add a case to `HomeSectionKey`, its text to both `lang/*/home.php` files, its type to `resources/js/types/home.ts`, a component, and a case in `home.tsx`.
