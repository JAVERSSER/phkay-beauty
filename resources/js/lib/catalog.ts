/** The part of the catalog filters that the Filter panel changes. */
export type PanelFilters = {
    category: string;
    /** Prices in dollars, or empty for no limit. */
    min: string;
    max: string;
    in_stock: boolean;
};

export type CatalogFilterValues = PanelFilters & {
    q: string;
    sort: string;
};

export const noFilters: PanelFilters = {
    category: '',
    min: '',
    max: '',
    in_stock: false,
};

/** The URL query for these filters, leaving out those at their default. */
export function catalogQuery(
    filters: CatalogFilterValues,
): Record<string, string> {
    const query: Record<string, string> = {};

    if (filters.q) {
        query.q = filters.q;
    }

    if (filters.category) {
        query.category = filters.category;
    }

    if (filters.sort !== 'newest') {
        query.sort = filters.sort;
    }

    if (filters.min) {
        query.min = filters.min;
    }

    if (filters.max) {
        query.max = filters.max;
    }

    if (filters.in_stock) {
        query.in_stock = '1';
    }

    return query;
}
