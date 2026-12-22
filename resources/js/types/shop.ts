import type { RoutineStep } from '@/lib/routine';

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
    /** Addresses of at most two photos, the main one first. */
    photos: string[];
    color: string;
    /** Lowest price, in cents. */
    price_from: number;
    category: string | null;
    variants: Pick<
        ProductVariant,
        'id' | 'name' | 'price' | 'original_price' | 'stock'
    >[];
    /** Average stars, or 0 without reviews. */
    rating: number;
    reviews_count: number;
    in_stock: boolean;
};

export type ProductVariant = {
    id: number;
    name: string;
    /** Price in cents. */
    price: number;
    /** The price before the discount, when it is on sale. */
    original_price: number | null;
    stock: number;
    color: string | null;
};

export type ProductDetail = {
    id: number;
    name: string;
    slug: string;
    description: string;
    artwork: Artwork;
    /** Addresses of at most two photos, the main one first. */
    photos: string[];
    color: string;
    category: Pick<Category, 'id' | 'name' | 'slug'>;
    variants: ProductVariant[];
    routine_step: RoutineStep | null;
};

export type OwnReview = { rating: number; comment: string | null };

export type Review = OwnReview & {
    id: number;
    created_at: string;
    /** First name, or null when the customer has none. */
    author: string | null;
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
    /** Addresses of at most two photos, the main one first. */
    photos: string[];
};

export type Paginated<T> = {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
    prev_url: string | null;
    next_url: string | null;
};

export type OrderStatus =
    | 'pending'
    | 'confirmed'
    | 'packing'
    | 'shipped'
    | 'delivered'
    | 'cancelled';

/** An online payment. Cash orders have none. */
export type Payment = {
    paid_at: string | null;
    expires_at: string;
    /** Opens the payment in ABA Mobile on this device. */
    deeplink: string | null;
};

/** A payment that has arrived, as shown on the receipt. */
export type PaidPayment = {
    tran_id: string;
    paid_at: string;
};

export type OrderSummaryRow = {
    id: number;
    status: OrderStatus;
    total: number;
    created_at: string;
    items: number;
};

/** One step on the delivery timeline: a status change, or where the parcel arrived. */
export type OrderUpdate = {
    id: number;
    status: OrderStatus | null;
    location: string | null;
    created_at: string;
};

export type Order = {
    id: number;
    status: OrderStatus;
    created_at: string;
    /** In cents, with the delivery fee. */
    total: number;
    delivery_fee: number;
    name: string;
    phone: string;
    address: string;
    city: string;
    note: string | null;
    delivery_company: string | null;
    tracking_number: string | null;
    items: {
        id: number;
        product_name: string;
        variant_name: string;
        price: number;
        quantity: number;
    }[];
};
