import { fleetBlueprints } from './catalog';
import { buildTrack, pointAlong, type Track } from './geometry';
import { drivingRoutes } from './routes';
import type { FleetCar, FleetFeed } from './types';

interface Agent {
  routeId: string;
  distance: number;
  speedMps: number;
  baseMoving: boolean;
  car: FleetCar;
}

function buildAgents(): Agent[] {
  const tracks = new Map<string, Track>(
    Object.entries(drivingRoutes).map(([id, points]) => [id, buildTrack(points)]),
  );

  return fleetBlueprints.map((blueprint) => {
    const track = tracks.get(blueprint.routeId) ?? buildTrack([[56.85281, 53.211]]);
    const distance = blueprint.offset * track.length;
    const point = pointAlong(track, distance);
    const car: FleetCar = {
      id: blueprint.id,
      plate: blueprint.plate,
      model: blueprint.model,
      kind: blueprint.kind,
      kindLabel: blueprint.kindLabel,
      image: blueprint.image,
      specs: blueprint.specs,
      priceLabel: blueprint.priceLabel,
      landingLabel: blueprint.landingLabel,
      status: blueprint.status,
      lat: point.lat,
      lon: point.lon,
      bearing: point.bearing,
      speedKmh: blueprint.moving ? Math.round(blueprint.speedMps * 3.6) : 0,
      moving: blueprint.moving,
      heldByDemo: false,
    };
    return {
      routeId: blueprint.routeId,
      distance,
      speedMps: blueprint.speedMps,
      baseMoving: blueprint.moving,
      car,
    };
  });
}

/** Virtual Izhevsk fleet. Positions advance along baked street routes. */
export function createSimulatedFleet(): FleetFeed {
  const tracks = new Map<string, Track>(
    Object.entries(drivingRoutes).map(([id, points]) => [id, buildTrack(points)]),
  );
  const agents = buildAgents();
  const cars = agents.map((agent) => agent.car);
  const listeners = new Set<() => void>();
  let frame = 0;
  let last = 0;

  function emit(): void {
    listeners.forEach((listener) => listener());
  }

  function tick(now: number): void {
    const dt = Math.min(1, last ? (now - last) / 1000 : 0);
    last = now;
    for (const agent of agents) {
      if (!agent.car.moving || agent.speedMps <= 0) continue;
      const track = tracks.get(agent.routeId);
      if (!track || track.length <= 0) continue;
      agent.distance = (agent.distance + agent.speedMps * dt) % track.length;
      const point = pointAlong(track, agent.distance);
      agent.car.lat = point.lat;
      agent.car.lon = point.lon;
      agent.car.bearing = point.bearing;
    }
  }

  return {
    start() {
      if (frame) return;
      last = 0;
      const loop = (now: number) => {
        tick(now);
        frame = requestAnimationFrame(loop);
      };
      frame = requestAnimationFrame(loop);
    },
    stop() {
      cancelAnimationFrame(frame);
      frame = 0;
    },
    cars: () => cars,
    fromServer: () => false,
    subscribe(listener) {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    book(id) {
      const agent = agents.find((item) => item.car.id === id);
      if (!agent || agent.car.status !== 'free') return false;
      agent.car.status = 'busy';
      agent.car.moving = true;
      agent.car.speedKmh = Math.round(agent.speedMps * 3.6);
      agent.car.heldByDemo = true;
      emit();
      return true;
    },
    release(id) {
      const agent = agents.find((item) => item.car.id === id);
      if (!agent?.car.heldByDemo) return false;
      agent.car.status = 'free';
      agent.car.heldByDemo = false;
      agent.car.moving = false;
      agent.car.speedKmh = 0;
      emit();
      return true;
    },
  };
}

export const demoFleet = createSimulatedFleet();
