import {
    BrickWall, Briefcase, Calculator, Camera, Cctv, Cpu, DraftingCompass, Droplets, GraduationCap, Hammer, HardHat,
    KeyRound, Laptop, Package, PaintRoller, PartyPopper, Ruler, Scale, Scissors, Sparkles, Trees, Truck, Wrench, Zap,
    type LucideIcon, Shapes,
} from 'lucide-vue-next';

// Íconos disponibles para categorías (nombre guardado en la base -> componente).
// Se importan solo estos para no cargar toda la librería.
const ICONS: Record<string, LucideIcon> = {
    zap: Zap, droplets: Droplets, 'hard-hat': HardHat, 'brick-wall': BrickWall, 'paint-roller': PaintRoller, hammer: Hammer,
    'key-round': KeyRound, sparkles: Sparkles, trees: Trees, wrench: Wrench, cpu: Cpu, laptop: Laptop, cctv: Cctv,
    truck: Truck, package: Package, scissors: Scissors, camera: Camera, 'party-popper': PartyPopper, scale: Scale,
    calculator: Calculator, 'drafting-compass': DraftingCompass, ruler: Ruler, briefcase: Briefcase, 'graduation-cap': GraduationCap,
};

export const categoryIcon = (name: string | null | undefined): LucideIcon => (name && ICONS[name]) || Shapes;
export const iconNames = Object.keys(ICONS);
