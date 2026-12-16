import type { VehicleKind, VehicleStatus } from './types';

export interface CarBlueprint {
  id: string;
  plate: string;
  model: string;
  kind: VehicleKind;
  kindLabel: string;
  image: string;
  specs: string[];
  priceLabel: string;
  landingLabel: string;
  routeId: string;
  offset: number;
  speedMps: number;
  moving: boolean;
  status: VehicleStatus;
}
