/** "solar-power" → "Solar Power". */
export function headline(slug: string): string {
    return slug
        .split('-')
        .filter(Boolean)
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

const statLabels: Record<string, string> = {
    hp: 'HP',
    attack: 'Attack',
    defense: 'Defense',
    'special-attack': 'Sp. Atk',
    'special-defense': 'Sp. Def',
    speed: 'Speed',
};

export function statLabel(name: string): string {
    return statLabels[name] ?? headline(name);
}

/** Highest value any base stat can have; stat bars are drawn against it. */
export const MAX_BASE_STAT = 255;

export function formatDate(iso: string | null): string | null {
    if (!iso) {
        return null;
    }

    const date = new Date(iso);

    return Number.isNaN(date.getTime())
        ? null
        : new Intl.DateTimeFormat(undefined, {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(date);
}
