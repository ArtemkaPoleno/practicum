import type { CarBlueprint } from './blueprint';
import type { VehicleKind } from './types';

interface KindTemplate {
  kind: VehicleKind;
  kindLabel: string;
  image: string;
  models: string[];
  specs: string[];
  priceLabel: string;
  landingLabel: string;
}

export const vehicleKinds: KindTemplate[] = [
  {
    kind: 'gazelle',
    kindLabel: 'Газель',
    image: '/images/van.png',
    models: ['ГАЗель Next', 'ГАЗель NN'],
    specs: ['1,5 т', '12 м³', 'длина 3 м'],
    priceLabel: '55 ₽/км',
    landingLabel: 'от 1 300 ₽',
  },
  {
    kind: 'kamaz',
    kindLabel: 'КамАЗ',
    image: '/images/wagon.png',
    models: ['КамАЗ 4308', 'КамАЗ 65117'],
    specs: ['5 т', '30 м³', 'длина 6 м'],
    priceLabel: 'от 4 200 ₽',
    landingLabel: 'подача 700 ₽',
  },
  {
    kind: 'trailer',
    kindLabel: 'Фура',
    image: '/images/truck.png',
    models: ['КамАЗ 5490', 'Тягач с п/п'],
    specs: ['20 т', 'тент 82 м³', '13,6 м'],
    priceLabel: 'от 8 500 ₽',
    landingLabel: 'подача 2 000 ₽',
  },
  {
    kind: 'excavator',
    kindLabel: 'Экскаватор',
    image: '/images/fleet/excavator.svg',
    models: ['Экскаватор гусеничный', 'Экскаватор колёсный'],
    specs: ['ковш 0,5 м³', 'глубина 5 м'],
    priceLabel: 'от 5 500 ₽',
    landingLabel: 'подача 1 500 ₽',
  },
  {
    kind: 'manipulator',
    kindLabel: 'Манипулятор',
    image: '/images/fleet/manipulator.svg',
    models: ['КамАЗ с КМУ', 'Автовышка'],
    specs: ['стрела 8 м', 'кузов 10 т', 'кран 3 т'],
    priceLabel: 'от 4 800 ₽',
    landingLabel: 'подача 1 500 ₽',
  },
  {
    kind: 'evacuator',
    kindLabel: 'Эвакуатор',
    image: '/images/fleet/evacuator.svg',
    models: ['Эвакуатор ломаный', 'Эвакуатор с лебёдкой'],
    specs: ['до 3,5 т', 'ломаная платформа'],
    priceLabel: 'от 1 000 ₽',
    landingLabel: 'подача 1 000 ₽',
  },
  {
    kind: 'tractor',
    kindLabel: 'Трактор',
    image: '/images/fleet/tractor.svg',
    models: ['МТЗ-82', 'Трактор колёсный'],
    specs: ['80 л.с.', 'отвал и щётка'],
    priceLabel: 'от 5 000 ₽',
    landingLabel: 'подача 1 500 ₽',
  },
  {
    kind: 'pickup',
    kindLabel: 'Пикап',
    image: '/images/fleet/pickup.svg',
    models: ['УАЗ Пикап', 'Пикап бортовой'],
    specs: ['1 т', 'открытый борт'],
    priceLabel: '42 ₽/км',
    landingLabel: 'от 1 000 ₽',
  },
];

const routes = ['center', 'north', 'east', 'south', 'west', 'river'];
const letters = 'АВЕКМНОРСТУХ';

function plate(index: number): string {
  const letter = (shift: number) => letters[(index * 3 + shift) % letters.length];
  const number = String(100 + ((index * 73) % 900)).padStart(3, '0');
  return `${letter(0)}${number}${letter(2)}${letter(5)} 18`;
}

export const fleetBlueprints: CarBlueprint[] = Array.from({ length: 36 }, (_, index) => {
  const template = vehicleKinds[index % vehicleKinds.length];
  const busy = index % 3 === 0;
  return {
    id: `izh-${String(index + 1).padStart(2, '0')}`,
    plate: plate(index),
    model: template.models[index % template.models.length],
    kind: template.kind,
    kindLabel: template.kindLabel,
    image: template.image,
    specs: template.specs,
    priceLabel: template.priceLabel,
    landingLabel: template.landingLabel,
    routeId: routes[index % routes.length],
    offset: (index * 0.137) % 1,
    speedMps: 10 + (index % 6) * 1.2,
    moving: busy,
    status: busy ? 'busy' : 'free',
  };
});
