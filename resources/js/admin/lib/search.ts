/** Same rule as the backend (App\Support\ProductName): case-insensitive, extra spaces ignored. */
export function normalizeName(value: string): string {
    return value.trim().replace(/\s+/g, ' ').toLowerCase();
}

export function matchesSearch(name: string, query: string): boolean {
    const q = normalizeName(query);
    return q === '' || normalizeName(name).includes(q);
}
