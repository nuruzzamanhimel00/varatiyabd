# Home page

How the home page is built, what admins can change, and where its pictures come from.

## In short

- `GET /` and `GET /en`: `App\Http\Controllers\Public\HomeController`, page `resources/js/pages/public/home.tsx`, sections in `resources/js/components/home/`.
- Admin: `/admin/homepage` (`Admin\HomePageController`, pages in `resources/js/pages/admin/homepage/`). Saving is live at once; there is no draft.
- Text and pictures are editable. Listings, categories, areas and every number come from the database and cannot be typed in.

## Sections

The keys are in `App\Enums\HomeSectionKey`, in the default order. The hero is always first and always visible.

| Key          | What it shows                                               | Settings besides title and subtitle                           |
| ------------ | ----------------------------------------------------------- | ------------------------------------------------------------- |
| `hero`       | Photo slider and search                                     | 1 to 5 slides with alt text, seconds between slides (4 to 15) |
| `categories` | Main categories with a photo, and types that have listings  | One picture per category                                      |
| `featured`   | Selected listings                                           | Automatic or hand-picked, how many                            |
| `map`        | Small live map                                              | Button text. Left out while the map search is switched off    |
| `latest`     | Newest listings that are not already under `featured`       | How many                                                      |
| `areas`      | Areas with the most listings, districts, newly listed areas | How many                                                      |
| `how`        | Steps for seekers and for owners                            | Steps; at least one in each group                             |
| `why`        | Reasons                                                     | Reasons with an icon from a fixed list                        |
| `owner`      | Invitation to post a listing                                | Button text, picture                                          |
| `faq`        | Questions and answers                                       | Questions                                                     |

"Featured" is not a paid or stored flag. Hand-picked listings come first, and free places are filled with public listings that have a photo, verified owners first, then the newest. A picked listing that is rented, hidden or expired drops out by itself, and the admin page says so.

## Storage

- Table `home_sections`: `key`, `is_visible`, `sort_order`, `content` (JSON, every text as `{bn, en}`), `settings` (JSON), `updated_by`. A row exists only after an admin has saved something, so nothing needs seeding.
- `App\Services\Cms\HomePage` merges saved values over the built-in text in `lang/{bn,en}/home.php` and the default pictures. A blank English field falls back to the built-in English text, then to the Bangla text.
- "Restore the original" clears `content` and `settings`, and keeps the position and visibility.
- Sections are cached and the cache is cleared on every save. Counts and areas (`App\Services\Search\DiscoveryStats`) are cached for five minutes, so a new listing can take that long to change a number.

## Pictures

- Built-in: `public/images/home/`, WebP at 640, 1024 and 1600 px.
- Uploads: checked and re-encoded by `App\Services\Cms\HomeImages` into the same three widths, on the uploads disk under `home/`. Smallest size is 1200×675 for the hero and 800×600 elsewhere. A replaced upload is deleted; built-in pictures never are.
- `HomeImage.tsx` shows plain green when a picture is missing.

### Licences

All built-in pictures are under the [Pexels License](https://www.pexels.com/license/): free for commercial use, changes allowed, credit not required. The same list is in `public/images/home/CREDITS.json`.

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

## Rules to keep

- Everything an admin types is plain text. No field takes HTML or a link; button targets are fixed in the code.
- A saved picture name must be one the section already uses, so a request cannot point the page at another file.
- All admin routes need `auth`, `approved` and `role:admin`, and changes go to the activity log.
- The home page looks up the viewer's favourites in one query for both lists (`CardFavouritesTest`).
- The slider has a pause button, waits while the pointer or focus is on it, and does not start by itself with reduced motion.

## Hero search

It opens `/properties` with `category`, `subcategory`, `division`, `district` and `max_rent`; empty fields are left out (`heroSearchParams` in `resources/js/lib/home.ts`). "Near me" opens `/map-search?lat=&lng=`.

## Navigation

`PublicLayout` reads categories and busiest areas from the shared prop `siteNav` (`HandleInertiaRequests`). The menu has little room at 1280 px: check both languages, signed in and out, after adding or renaming an entry.

## Adding a section

Add a case to `HomeSectionKey`, its text to both `lang/*/home.php` files, its type to `resources/js/types/home.ts`, a component, and a case in `home.tsx`.
