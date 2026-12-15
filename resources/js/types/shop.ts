export type Artwork =
    | 'bottle'
    | 'dropper'
    | 'tube'
    | 'jar'
    | 'compact'
    | 'lipstick'
    | 'brush'
    | 'pouch';

export type Category = {
    id: number;
    name: string;
    slug: string;
    description: string;
};

export type ProductCardData = {
    id: number;
    name: string;
    slug: string;
    artwork: Artwork;
    color: string;
    /** Lowest price, in cents. */
    price_from: number;
    category: string | null;
    options: number;
    in_stock: boolean;
};

export type ProductVariant = {
    id: number;
    name: string;
    /** Price in cents. */
    price: number;
    stock: number;
    color: string | null;
};

export type ProductDetail = {
    id: number;
    name: string;
    slug: string;
    description: string;
    artwork: Artwork;
    color: string;
    category: Pick<Category, 'id' | 'name' | 'slug'>;
    variants: ProductVariant[];
};

export type CartLine = {
    variant_id: number;
    quantity: number;
    stock: number;
    /** Price of one item, in cents. */
    price: number;
    variant_name: string;
    color: string;
    product_name: string;
    slug: string;
    artwork: Artwork;
};

export type Order = {
    id: number;
    status: string;
    total: number;
    name: string;
    phone: string;
    address: string;
    city: string;
    note: string | null;
    items: {
        id: number;
        product_name: string;
        variant_name: string;
        price: number;
        quantity: number;
    }[];
};
