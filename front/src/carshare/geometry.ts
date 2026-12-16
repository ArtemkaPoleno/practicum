export interface Track {
  points: number[][];
  cum: number[];
  length: number;
}

export interface TrackPoint {
  lat: number;
  lon: number;
  bearing: number;
}

function distanceMeters(lat1: number, lon1: number, lat2: number, lon2: number): number {
  const earth = 6371000;
  const p1 = (lat1 * Math.PI) / 180;
  const p2 = (lat2 * Math.PI) / 180;
  const dp = ((lat2 - lat1) * Math.PI) / 180;
  const dl = ((lon2 - lon1) * Math.PI) / 180;
  const h = Math.sin(dp / 2) ** 2 + Math.cos(p1) * Math.cos(p2) * Math.sin(dl / 2) ** 2;
  return 2 * earth * Math.asin(Math.min(1, Math.sqrt(h)));
}

function bearingDegrees(lat1: number, lon1: number, lat2: number, lon2: number): number {
  const p1 = (lat1 * Math.PI) / 180;
  const p2 = (lat2 * Math.PI) / 180;
  const dl = ((lon2 - lon1) * Math.PI) / 180;
  const y = Math.sin(dl) * Math.cos(p2);
  const x = Math.cos(p1) * Math.sin(p2) - Math.sin(p1) * Math.cos(p2) * Math.cos(dl);
  return (Math.atan2(y, x) * 180) / Math.PI;
}

export function buildTrack(points: number[][]): Track {
  const cum = [0];
  for (let index = 1; index < points.length; index += 1) {
    const previous = points[index - 1];
    const current = points[index];
    cum.push(cum[index - 1] + distanceMeters(previous[0], previous[1], current[0], current[1]));
  }
  return { points, cum, length: cum[cum.length - 1] || 0 };
}

export function pointAlong(track: Track, distance: number): TrackPoint {
  const points = track.points;
  if (points.length === 0) return { lat: 0, lon: 0, bearing: 0 };
  if (points.length === 1 || track.length <= 0) {
    return { lat: points[0][0], lon: points[0][1], bearing: 0 };
  }

  const along = ((distance % track.length) + track.length) % track.length;
  let high = 1;
  while (high < track.cum.length && track.cum[high] < along) high += 1;
  const low = Math.max(0, high - 1);
  const start = points[low];
  const end = points[Math.min(high, points.length - 1)];
  const span = Math.max(1, track.cum[Math.min(high, track.cum.length - 1)] - track.cum[low]);
  const ratio = Math.min(1, Math.max(0, (along - track.cum[low]) / span));
  const lat = start[0] + (end[0] - start[0]) * ratio;
  const lon = start[1] + (end[1] - start[1]) * ratio;

  const lookAhead = pointAhead(track, along);
  const bearing = bearingDegrees(lat, lon, lookAhead.lat, lookAhead.lon);
  return { lat, lon, bearing: Number.isFinite(bearing) ? (bearing + 360) % 360 : 0 };
}

function pointAhead(track: Track, distance: number): { lat: number; lon: number } {
  const ahead = (distance + 24) % track.length;
  let high = 1;
  while (high < track.cum.length && track.cum[high] < ahead) high += 1;
  const index = Math.min(high, track.points.length - 1);
  const point = track.points[index];
  return { lat: point[0], lon: point[1] };
}
