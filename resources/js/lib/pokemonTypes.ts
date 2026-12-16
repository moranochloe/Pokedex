export type TypeStyle = {
    label: string;
    /** Solid type colour, for badges and accents. */
    bg: string;
    /** Readable text colour on `bg` (white or near-black, whichever contrasts more). */
    text: string;
    /** Diagonal gradient built from the same colour, for hero and card backdrops. */
    gradient: string;
};

/** The one place a Pokémon type gets its colour. Everything else reads `typeStyles`. */
const baseColors: Record<string, string> = {
    normal: '#A8A77A',
    fire: '#EE8130',
    water: '#6390F0',
    electric: '#F7D02C',
    grass: '#7AC74C',
    ice: '#96D9D6',
    fighting: '#C22E28',
    poison: '#A33EA1',
    ground: '#E2BF65',
    flying: '#A98FF3',
    psychic: '#F95587',
    bug: '#A6B91A',
    rock: '#B6A136',
    ghost: '#735797',
    dragon: '#6F35FC',
    dark: '#705746',
    steel: '#B7B7CE',
    fairy: '#D685AD',
};

const DARK_TEXT = '#1c1917';
const LIGHT_TEXT = '#ffffff';

function channel(value: number): number {
    const v = value / 255;

    return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
}

function luminance(hex: string): number {
    const n = parseInt(hex.slice(1), 16);

    return (
        0.2126 * channel((n >> 16) & 255) +
        0.7152 * channel((n >> 8) & 255) +
        0.0722 * channel(n & 255)
    );
}

function contrast(a: string, b: string): number {
    const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);

    return (hi + 0.05) / (lo + 0.05);
}

function readableOn(bg: string): string {
    return contrast(bg, LIGHT_TEXT) >= contrast(bg, DARK_TEXT)
        ? LIGHT_TEXT
        : DARK_TEXT;
}

function styleFor(name: string, bg: string): TypeStyle {
    return {
        label: name.charAt(0).toUpperCase() + name.slice(1),
        bg,
        text: readableOn(bg),
        gradient: `linear-gradient(135deg, color-mix(in oklab, ${bg} 78%, white) 0%, ${bg} 55%, color-mix(in oklab, ${bg} 80%, black) 100%)`,
    };
}

export const typeStyles: Record<string, TypeStyle> = Object.fromEntries(
    Object.entries(baseColors).map(([name, bg]) => [name, styleFor(name, bg)]),
);

/** Style for any type name; unknown names (new generations) get a neutral grey. */
export function typeStyle(name: string): TypeStyle {
    const key = name.toLowerCase();

    return typeStyles[key] ?? styleFor(key, '#9CA3AF');
}

/** Backdrop for a Pokémon: the gradient of its first type. */
export function backdropFor(types: string[]): string {
    return typeStyle(types[0] ?? 'normal').gradient;
}

/** "#0025" style dex number. */
export function dexNumber(id: number): string {
    return `#${String(id).padStart(4, '0')}`;
}
