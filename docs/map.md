# Map system

How the map search, places, directions and navigation work, how to configure them, and what to run yourself before real traffic arrives. For what visitors and admins see, read the user manual (`demo/VaratiyaBD_User_Manual.md`, sections 6.2 and 8.13).

## Before launch

1. Set `MAP_TILE_URL` to a tile provider you may use in production. It draws the location pickers, the small map on a listing and the "standard" style. The default, `tile.openstreetmap.org`, is for development only.
2. Decide on the three free community servers in [Providers](#providers). They work today without a key, but none promises to stay up.
3. Use HTTPS. Browsers give no GPS position without it (localhost is the exception).
4. Run the scheduler. `cache:prune-expired` runs hourly and keeps the `cache` table small; without it, saved routes and searches pile up.
5. Open the site only under the host in `APP_URL`, and redirect `www` or non-`www` to it. Image addresses use `APP_URL`, so `CSP_MODE=enforce` blocks them on any other host.

## Architecture

```
Browser (React, MapLibre GL)
  |-- map tiles, styles, fonts ------------------> OpenFreeMap / tile provider   (direct)
  |-- /map-search/markers, /data, /cards/{id} ---> Laravel -> MySQL
  |-- /map/places -------------------------------> Laravel -> MySQL (own verified places)
  |-- /map/search -------------------------------> Laravel -> MySQL, then Photon
  `-- /map/route --------------------------------> Laravel -> OSRM
```

The browser never talks to Photon or OSRM. Laravel sends them only the typed text or the coordinates: no IP address, cookie or account.

| Part                                      | Where                                                                    |
| ----------------------------------------- | ------------------------------------------------------------------------ |
| Page                                      | `resources/js/pages/public/map-search.tsx`                               |
| Map, controls, styles, markers, clusters  | `resources/js/components/map/gl/`                                        |
| Directions, guidance, voice, GPS tracking | `resources/js/components/map/directions/`                                |
| Places from the tiles                     | `resources/js/components/map/poi/`                                       |
| Search queries (list, map, nearby)        | `app/Services/PropertySearch.php`, `app/Services/Search/GeoDistance.php` |
| Admin settings, single source             | `app/Services/Map/MapSettings.php`                                       |
| Address search                            | `app/Services/Geocoding/`                                                |
| Directions                                | `app/Services/Routing/` (`RouteProvider` interface, `OsrmRouter`)        |

- `maplibre-gl` loads on the map page only. Without WebGL2 the page uses the older Leaflet map: search and directions work, turn-by-turn navigation does not.
- Places such as hospitals come out of the map tiles and are shown, never stored. Verified places from `/admin/places` are added to them.
- To use another routing service, write a class for `RouteProvider` and bind it in `AppServiceProvider`.

## Providers

| Need                             | Default         | Terms and limits                                       | Replace with                           |
| -------------------------------- | --------------- | ------------------------------------------------------ | -------------------------------------- |
| Vector map, 3D buildings, places | OpenFreeMap     | No key, commercial use allowed, no uptime promise      | `MAP_STYLE_*_URL`, `MAP_POI_TILES_URL` |
| Raster map                       | OpenStreetMap   | Development only                                       | `MAP_TILE_URL`, `MAP_ATTRIBUTION`      |
| Road and address search          | Photon (komoot) | Fair use, no uptime promise                            | `GEOCODING_URL`                        |
| Directions                       | FOSSGIS OSRM    | Community server, exact limits not confirmed           | `ROUTING_URL`                          |
| Satellite                        | Off             | Needs an Esri key; check the terms for a site with ads | `MAP_SATELLITE_KEY`                    |

When a provider fails:

- Photon: own areas and places still come up. Photon is left alone for 60 seconds.
- OSRM: the panel says directions are unavailable. OSRM is left alone for 30 seconds.
- Vector style: the page falls back to the standard raster map.

Keep the OpenStreetMap credit visible on the map; its licence requires it.

## Environment

All are optional except `MAP_TILE_URL` in production.

| Variable                                                            | Default                                                              | Meaning                                                                                          |
| ------------------------------------------------------------------- | -------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| `MAP_TILE_URL`, `MAP_ATTRIBUTION`                                   | OpenStreetMap                                                        | Raster tiles and their credit line                                                               |
| `MAP_STYLE_STREET_URL`, `MAP_STYLE_LIGHT_URL`, `MAP_STYLE_DARK_URL` | OpenFreeMap                                                          | MapLibre style addresses                                                                         |
| `MAP_POI_TILES_URL`                                                 | OpenFreeMap                                                          | Places for styles that have none of their own                                                    |
| `MAP_SATELLITE_KEY`                                                 | empty                                                                | Shows the satellite style. Browsers see this key: restrict it to your domain and to basemaps     |
| `MAP_SATELLITE_URL`, `MAP_SATELLITE_ATTRIBUTION`                    | Esri                                                                 | Satellite tiles and their credit line                                                            |
| `MAP_CSP_ORIGINS`                                                   | empty                                                                | Extra hosts for the Content-Security-Policy, when a style loads tiles or fonts from another host |
| `GEOCODING_URL`                                                     | `https://photon.komoot.io/api/`                                      | Empty switches address search off                                                                |
| `GEOCODING_MAX_PER_MINUTE`                                          | 60                                                                   | Requests the whole site may send to Photon                                                       |
| `ROUTING_URL`                                                       | `https://routing.openstreetmap.de/routed-{profile}/route/v1/driving` | `{profile}` becomes `car`, `foot` or `bike`. Empty switches directions off                       |
| `ROUTING_MAX_PER_MINUTE`                                            | 60                                                                   | Requests the whole site may send to OSRM                                                         |

Centre, zoom, radius list, styles and the switches for map search, GPS, directions, places and clustering are admin settings at `/admin/settings/map`.

## Endpoints

JSON, public, `GET`, also under `/en`. Limits are per visitor per minute. Bad input to the search, places and route endpoints gives 422, and 429 means the limit is reached.

| Path                     | Parameters                                                               | Answer                                                                    | Limit |
| ------------------------ | ------------------------------------------------------------------------ | ------------------------------------------------------------------------- | ----- |
| `/map-search/markers`    | The list filters, `lat`, `lng`, `radius`, `bounds=south,west,north,east` | `id`, `lat`, `lng`, `rent`, `type` of up to 2,000 listings, and the total | 60    |
| `/map-search/data`       | Same, plus `page`                                                        | 30 listing cards a page, same total. Without `page`: the first 200        | 60    |
| `/map-search/cards/{id}` |                                                                          | One public listing's card                                                 | 120   |
| `/map/places`            | `bounds`, `categories=hospital,school`                                   | Up to 200 own verified places                                             | 60    |
| `/map/search`            | `q`, `addresses=1`                                                       | Areas and own places; with `addresses=1` roads and addresses              | 60    |
| `/map/route`             | `points=lat,lng;lat,lng` (2 to 5), `mode=car`, `walk` or `bicycle`       | Routes with distance, time, line and steps. 503 when OSRM is unavailable  | 60    |

A directions link is `/map-search?to=<listing id>` or `/map-search?to=<lat>,<lng>&to_name=<name>&mode=<mode>`. It never holds the starting point.

## Database

The map needed no migration. It uses `properties.latitude` and `properties.longitude` (existing index), `places`, and the `map` rows in `system_settings`.

A radius search takes three steps:

1. A box around the circle, which can use the index.
2. A smaller box inside the circle, whose listings need no distance check.
3. The exact distance (haversine) for the rest.

A page of the list first sorts ids only, then loads that page's cards.

### Speed with 20,000 public listings

Measured on 2026-12-24 on the development PC (MySQL 8.0.30, PHP 8.3, 25,000 rows of which 20,000 public, cold application cache). Times are whole requests inside Laravel, without web server or network, one request at a time; 20 requests per row. Target: under 300 ms.

| Search from central Dhaka | Matches | Markers, median (95%) | List page, median (95%) | List page before |
| ------------------------- | ------- | --------------------- | ----------------------- | ---------------- |
| 5 km                      | 3,649   | 151 (170) ms          | 144 (180) ms            | 215 (245) ms     |
| 10 km                     | 9,143   | 199 (324) ms          | 196 (220) ms            | 298 (325) ms     |
| 30 km                     | 12,187  | 199 (226) ms          | 185 (211) ms            | 331 (377) ms     |
| Whole country in view     | 20,000  | 241 (276) ms          | 245 (270) ms            | 365 (404) ms     |

- One value is above the target: the 95% figure for markers within 10 km. Its median is well below, and times on this PC varied from run to run.
- Sixty mixed searches gave the same listings in the same order before and after the change.
- A MySQL SPATIAL index was tried and left out. Counting the matches took 122 to 136 ms with it against 53 ms without at 5 km, and it did not help at 30 km. These searches match a large share of the table, so an index saves little.
- Not measured: many visitors at once.

If the site grows far beyond this, first try an index on `(status, latitude, longitude, expires_at, user_id, monthly_rent, category_id, subcategory_id)`. In the same test it cut the 5 km marker query from 75 to 50 ms.

## Security and privacy

- Markers hold five public fields. Cards never hold a phone number, email or owner id. Only approved, unexpired listings of approved owners appear.
- The Photon and OSRM addresses come from the server's configuration, and routes must lie inside Bangladesh, so neither endpoint can be used to reach other hosts.
- Each visitor and the whole site have request limits, listed above.
- Laravel never stores a visitor's position. Navigation watches GPS only between Start and End. Coordinates do reach OSRM, and they appear in the web server's access log, because they are part of the address: keep those logs short or leave out the query string for `/map/route`.
- The Content-Security-Policy lists the configured map hosts automatically.

## Running your own servers

Do this when real traffic arrives, or when the public servers become slow. The commands come from each project's documentation; we have not run them for this site. After changing `.env`, run `php artisan config:clear` and raise the matching `*_MAX_PER_MINUTE`.

### Directions (OSRM)

Download the Bangladesh extract (`bangladesh-latest.osm.pbf`) from Geofabrik. Prepare each travel mode in its own folder, here `car`:

```bash
docker run -t -v "${PWD}/car:/data" ghcr.io/project-osrm/osrm-backend osrm-extract -p /opt/car.lua /data/bangladesh-latest.osm.pbf
docker run -t -v "${PWD}/car:/data" ghcr.io/project-osrm/osrm-backend osrm-partition /data/bangladesh-latest.osrm
docker run -t -v "${PWD}/car:/data" ghcr.io/project-osrm/osrm-backend osrm-customize /data/bangladesh-latest.osrm
docker run -d -p 127.0.0.1:5001:5000 -v "${PWD}/car:/data" ghcr.io/project-osrm/osrm-backend osrm-routed --algorithm mld /data/bangladesh-latest.osrm
```

Repeat with `/opt/foot.lua` in `foot` on port 5002 and `/opt/bicycle.lua` in `bike` on port 5003. Let Nginx map the three names to the ports, reachable from the application server only:

```nginx
location /routed-car/  { proxy_pass http://127.0.0.1:5001/; }
location /routed-foot/ { proxy_pass http://127.0.0.1:5002/; }
location /routed-bike/ { proxy_pass http://127.0.0.1:5003/; }
```

Then set `ROUTING_URL=http://<that server>/routed-{profile}/route/v1/driving`. Repeat the preparation now and then to pick up new roads.

### Address search (Photon)

Photon needs Java 21 or newer. Download the jar from its GitHub releases and a database dump that matches the version from `https://download1.graphhopper.com/public`. Check there whether a Bangladesh dump exists: the worldwide one needs about 95 GB of disk and 64 GB of memory is recommended. Start it with `java -jar photon-*.jar serve`, then set `GEOCODING_URL=http://<that server>:2322/api/`.

### Map tiles

OpenFreeMap publishes its own hosting setup at `https://github.com/hyperknot/openfreemap`. Point `MAP_STYLE_*_URL` and `MAP_POI_TILES_URL` at your copy.

## Known limits

- Car times ignore traffic. The panel says so.
- No live traffic colours, and no bus, train or motorcycle routes: there is no free data for them.
- A web page cannot navigate with the screen locked. The map keeps the screen on where the browser allows it.
- Voice uses the device's own voices. Without a Bangla one it speaks English; without either, the button is hidden.
- Places are as complete as OpenStreetMap. Add missing ones at `/admin/places`.

## Test report

Last full run: 2026-12-24.

| Check                                                                            | Result          |
| -------------------------------------------------------------------------------- | --------------- |
| Whole Pest suite, SQLite                                                         | 2,129 passed    |
| Map, discovery and places tests, MySQL                                           | 316 passed      |
| JavaScript tests                                                                 | 42 passed       |
| PHPStan, Pint, TypeScript, lint                                                  | No errors       |
| Speed with 20,000 listings                                                       | See above       |
| Map with `CSP_MODE=enforce`: five styles, places, a route, home, list, a listing | Nothing blocked |

Browser checks used headless Chrome with a simulated GPS position: search by area, road and GPS, clusters, previews, places, routes in all three modes, a simulated drive with a wrong turn and arrival, GPS refused, a 390 px wide screen, and a browser without WebGL2.

Not checked:

- a real drive or walk with a phone
- how the voice sounds
- Safari and Firefox
- a drive with stops
- the satellite style (no key)
- many visitors at once
- self-hosted OSRM and Photon
