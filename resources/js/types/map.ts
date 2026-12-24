import type { MapProperty } from './discovery';
import type { PlaceCategoryValue } from './places';

export type MapStyleId =
    | 'street'
    | 'light'
    | 'dark'
    | '3d'
    | 'standard'
    | 'satellite';

/** Base map set-up of the map search page (App\Services\Map\MapSettings::forMapPage). */
export type MapPageConfig = {
    /** Styles on offer, in menu order; `street` is always there. */
    styles: MapStyleId[];
    defaultStyle: MapStyleId;
    /** Group markers that are close together. */
    clustering: boolean;
    /** Directions are switched on and have a routing server. */
    directions: boolean;
    /** Places such as hospitals and schools; `tiles` serves styles that carry none. */
    poi: { tiles: string } | null;
    vector: { street: string; light: string; dark: string };
    satellite: { url: string; attribution: string } | null;
};

export type MapMarkerType =
    | 'house'
    | 'flat'
    | 'room'
    | 'mess'
    | 'sublet'
    | 'shop'
    | 'office'
    | 'warehouse';

/** One listing as the map draws it (`GET /map-search/markers`). */
export type MapPoint = {
    id: number;
    lat: number;
    lng: number;
    rent: number;
    type: MapMarkerType;
};

export type MapMarkersResponse = {
    data: MapPoint[];
    meta: { total: number; limit: number; truncated: boolean };
};

/** One page of the list beside the map (`GET /map-search/data?page=`). */
export type MapListResponse = {
    data: MapProperty[];
    meta: { total: number; page: number; last_page: number };
};

/** A result of the map's search box (`GET /map/search`), named in the page language. */
export type MapSearchHit = { name: string; detail: string | null } & (
    | {
          kind: 'region';
          level: 'division' | 'district' | 'upazila' | 'area';
          division: number | null;
          district: number | null;
          upazila: number | null;
          area: number | null;
          latitude: number | null;
          longitude: number | null;
      }
    | {
          kind: 'place';
          id: number;
          category: PlaceCategoryValue;
          latitude: number;
          longitude: number;
      }
    | {
          kind: 'address';
          type: 'road' | 'area' | 'place';
          latitude: number;
          longitude: number;
      }
);

export type TravelMode = 'car' | 'walk' | 'bicycle';

export type RouteTurn =
    | 'depart'
    | 'straight'
    | 'left'
    | 'right'
    | 'slight_left'
    | 'slight_right'
    | 'sharp_left'
    | 'sharp_right'
    | 'uturn'
    | 'roundabout'
    | 'arrive';

export type RouteStep = {
    turn: RouteTurn;
    /** Which exit of a roundabout to take, when known. */
    exit: number | null;
    /** The road the step follows; may be empty. */
    name: string;
    /** Metres and seconds until the next step. */
    distance: number;
    duration: number;
    /** Where in the route's `geometry` the step starts. */
    index: number;
};

/** One way to get there (App\Services\Routing\RouteProvider). */
export type MapRoute = {
    distance: number;
    duration: number;
    via: string[];
    /** [longitude, latitude] pairs. */
    geometry: [number, number][];
    steps: RouteStep[];
    /** Where in `geometry` each stop and the destination lie. */
    stops: number[];
};

/** Start, stop or destination of a trip. */
export type RoutePoint = {
    /** Null: the visitor's own position, or a point without a name. */
    name: string | null;
    lat: number;
    lng: number;
    kind: 'gps' | 'place';
    propertyId: number | null;
};

/** What a shared directions link opens (`?to=`). */
export type DirectionsTarget = {
    name: string | null;
    lat: number;
    lng: number;
    propertyId: number | null;
    mode: TravelMode | null;
};

/** One of our own verified places (`GET /map/places`). */
export type OwnPlace = {
    id: number;
    name: string;
    category: PlaceCategoryValue;
    lat: number;
    lng: number;
};
