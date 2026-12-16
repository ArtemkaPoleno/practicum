export interface MapPoint {
  lat: number;
  lng: number;
}

export interface RoutePoints {
  from: MapPoint | null;
  to: MapPoint | null;
}
