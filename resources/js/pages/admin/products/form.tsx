import { Head, Link, useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AdminPhotoInput } from '@/components/admin-photo-input';
import type { Photo } from '@/components/admin-photo-input';
import InputError from '@/components/input-error';
import { ProductArt } from '@/components/shop/product-art';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { routineNames, routineSteps } from '@/lib/routine';
import type { RoutineStep } from '@/lib/routine';
import { index, store, update } from '@/routes/admin/products';
import type { Artwork } from '@/types';

type Product = {
    id: number;
    category_id: number;
    name: string;
    slug: string;
    description: string;
    artwork: Artwork;
    color: string;
    photo: string | null;
    hover_photo: string | null;
    is_active: boolean;
    routine_step: RoutineStep | null;
    variants: {
        id: number;
        name: string;
        sku: string;
        price: number;
        original_price: number | null;
        stock: number;
        color: string | null;
    }[];
};

type Props = {
    product: Product | null;
    categories: { id: number; name: string }[];
    artworks: Artwork[];
    photosUrl: string;
};

type Option = {
    /** Only for React, so rows keep their inputs when one is removed. */
    key: string;
    id: number | null;
    name: string;
    sku: string;
    price: string;
    /** Empty when there is no discount. */
    original_price: string;
    stock: string;
    seen_stock: number | null;
    color: string | null;
};

const newOption = (): Option => ({
    key: Math.random().toString(36).slice(2),
    id: null,
    name: '',
    sku: '',
    price: '',
    original_price: '',
    stock: '0',
    seen_stock: null,
    color: null,
});

const selectClass =
    'h-9 w-full rounded-md border bg-background px-2 text-sm capitalize';

export default function ProductForm({
    product,
    categories,
    artworks,
    photosUrl,
}: Props) {
    const form = useForm({
        category_id: product?.category_id ?? categories[0]?.id ?? 0,
        name: product?.name ?? '',
        description: product?.description ?? '',
        artwork: product?.artwork ?? artworks[0],
        color: product?.color ?? '#7fb2d9',
        photo: (product?.photo ?? null) as Photo,
        hover_photo: (product?.hover_photo ?? null) as Photo,
        is_active: product?.is_active ?? true,
        routine_step: product?.routine_step ?? null,
        variants: product
            ? product.variants.map((variant): Option => ({
                  ...variant,
                  key: String(variant.id),
                  price: (variant.price / 100).toFixed(2),
                  original_price:
                      variant.original_price === null
                          ? ''
                          : (variant.original_price / 100).toFixed(2),
                  stock: String(variant.stock),
                  seen_stock: variant.stock,
              }))
            : [newOption()],
    });
    const { data, setData, processing } = form;
    const errors: Partial<Record<string, string>> = form.errors;

    const setOption = (position: number, changes: Partial<Option>) =>
        setData(
            'variants',
            data.variants.map((option, i) =>
                i === position ? { ...option, ...changes } : option,
            ),
        );

    return (
        <form
            className="grid max-w-5xl gap-8 p-4 md:p-6"
            onSubmit={(event) => {
                event.preventDefault();
                // PHP only reads uploaded files from a POST request.
                form.transform((values) =>
                    product ? { ...values, _method: 'put' } : values,
                );
                form.post(product ? update.url(product.slug) : store.url(), {
                    preserveScroll: true,
                });
            }}
        >
            <Head title={product ? `Edit ${product.name}` : 'Add product'} />
            <h1 className="font-display text-2xl font-bold">
                {product ? `Edit ${product.name}` : 'Add product'}
            </h1>

            <div className="grid gap-8 md:grid-cols-[1fr_18rem]">
                <div className="grid content-start gap-5">
                    <Field id="name" label="Name" error={errors.name}>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            maxLength={255}
                            required
                        />
                    </Field>
                    <Field
                        id="category_id"
                        label="Category"
                        error={errors.category_id}
                    >
                        <select
                            id="category_id"
                            className={selectClass}
                            value={data.category_id}
                            onChange={(e) =>
                                setData('category_id', Number(e.target.value))
                            }
                        >
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        id="routine_step"
                        label="Skincare routine"
                        error={errors.routine_step}
                    >
                        <select
                            id="routine_step"
                            className={selectClass}
                            value={data.routine_step ?? ''}
                            onChange={(e) =>
                                setData(
                                    'routine_step',
                                    routineSteps.find(
                                        (step) =>
                                            String(step) === e.target.value,
                                    ) ?? null,
                                )
                            }
                        >
                            <option value="">Not part of the routine</option>
                            {routineSteps.map((step) => (
                                <option key={step} value={step}>
                                    Step {step}: {routineNames[step]}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        id="description"
                        label="Description"
                        error={errors.description}
                    >
                        <textarea
                            id="description"
                            rows={4}
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                            maxLength={2000}
                            required
                        />
                    </Field>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            className="size-4 accent-primary"
                            checked={data.is_active}
                            onChange={(e) =>
                                setData('is_active', e.target.checked)
                            }
                        />
                        Show this product in the shop
                    </label>
                </div>

                <div className="grid content-start gap-4">
                    <div className="grid grid-cols-2 gap-3">
                        <AdminPhotoInput
                            id="photo"
                            label="Photo"
                            value={data.photo}
                            photosUrl={photosUrl}
                            error={errors.photo}
                            onChange={(photo) => setData('photo', photo)}
                        />
                        <AdminPhotoInput
                            id="hover_photo"
                            label="Second photo"
                            value={data.hover_photo}
                            photosUrl={photosUrl}
                            error={errors.hover_photo}
                            onChange={(photo) => setData('hover_photo', photo)}
                        />
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Customers see the second photo on hover, or when they
                        swipe on a phone. Square photos look best. Without
                        photos, the shop shows this drawing:
                    </p>
                    <ProductArt
                        artwork={data.artwork}
                        color={data.color}
                        className="aspect-square rounded-2xl"
                    />
                    <Field id="artwork" label="Drawing" error={errors.artwork}>
                        <select
                            id="artwork"
                            className={selectClass}
                            value={data.artwork}
                            onChange={(e) =>
                                setData('artwork', e.target.value as Artwork)
                            }
                        >
                            {artworks.map((artwork) => (
                                <option key={artwork}>{artwork}</option>
                            ))}
                        </select>
                    </Field>
                    <Field id="color" label="Color" error={errors.color}>
                        <input
                            id="color"
                            type="color"
                            className="h-9 w-full rounded-md border"
                            value={data.color}
                            onChange={(e) => setData('color', e.target.value)}
                        />
                    </Field>
                </div>
            </div>

            <fieldset>
                <legend className="font-display text-lg font-bold">
                    Options
                </legend>
                <p className="text-sm text-muted-foreground">
                    Sizes or shades customers can choose. Every product needs at
                    least one. To give a discount, also fill in the old price:
                    customers see it crossed out, with the discount in percent.
                </p>
                <InputError className="mt-2" message={errors.variants} />

                <ul className="mt-4 grid gap-4">
                    {data.variants.map((option, position) => {
                        const id = (field: string) =>
                            `option-${option.key}-${field}`;
                        const error = (field: string) =>
                            errors[`variants.${position}.${field}`];

                        return (
                            <li
                                key={option.key}
                                className="grid grid-cols-2 items-start gap-3 rounded-xl border p-4 lg:grid-cols-[2fr_2fr_1fr_1fr_1fr_auto_auto]"
                            >
                                <Field
                                    id={id('name')}
                                    label="Name"
                                    error={error('name')}
                                >
                                    <Input
                                        id={id('name')}
                                        value={option.name}
                                        placeholder="50 ml"
                                        onChange={(e) =>
                                            setOption(position, {
                                                name: e.target.value,
                                            })
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    id={id('sku')}
                                    label="SKU (unique code)"
                                    error={error('sku') ?? error('id')}
                                >
                                    <Input
                                        id={id('sku')}
                                        value={option.sku}
                                        maxLength={50}
                                        onChange={(e) =>
                                            setOption(position, {
                                                sku: e.target.value,
                                            })
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    id={id('price')}
                                    label="Price ($)"
                                    error={error('price')}
                                >
                                    <Input
                                        id={id('price')}
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        value={option.price}
                                        onChange={(e) =>
                                            setOption(position, {
                                                price: e.target.value,
                                            })
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    id={id('original_price')}
                                    label="Old price ($)"
                                    error={error('original_price')}
                                >
                                    <Input
                                        id={id('original_price')}
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        value={option.original_price}
                                        onChange={(e) =>
                                            setOption(position, {
                                                original_price: e.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field
                                    id={id('stock')}
                                    label="Stock"
                                    error={error('stock')}
                                >
                                    <Input
                                        id={id('stock')}
                                        type="number"
                                        min="0"
                                        value={option.stock}
                                        onChange={(e) =>
                                            setOption(position, {
                                                stock: e.target.value,
                                            })
                                        }
                                        required
                                    />
                                </Field>
                                <div className="grid gap-2 text-sm">
                                    <label className="flex h-3.5 items-center gap-2 font-medium">
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-primary"
                                            checked={option.color !== null}
                                            onChange={(e) =>
                                                setOption(position, {
                                                    color: e.target.checked
                                                        ? data.color
                                                        : null,
                                                })
                                            }
                                        />
                                        Shade
                                    </label>
                                    {option.color !== null && (
                                        <input
                                            type="color"
                                            aria-label="Shade color"
                                            className="h-9 w-16 rounded-md border"
                                            value={option.color}
                                            onChange={(e) =>
                                                setOption(position, {
                                                    color: e.target.value,
                                                })
                                            }
                                        />
                                    )}
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="lg:mt-5.5"
                                    aria-label={`Remove option ${option.name || position + 1}`}
                                    disabled={data.variants.length === 1}
                                    onClick={() => {
                                        form.clearErrors();
                                        setData(
                                            'variants',
                                            data.variants.filter(
                                                (_, i) => i !== position,
                                            ),
                                        );
                                    }}
                                >
                                    Remove
                                </Button>
                            </li>
                        );
                    })}
                </ul>
                <Button
                    type="button"
                    variant="outline"
                    className="mt-4"
                    onClick={() =>
                        setData('variants', [...data.variants, newOption()])
                    }
                >
                    Add option
                </Button>
            </fieldset>

            <div className="flex gap-3 border-t pt-6">
                <Button type="submit" disabled={processing}>
                    Save product
                </Button>
                <Button asChild variant="ghost">
                    <Link href={index()}>Back without saving</Link>
                </Button>
            </div>
        </form>
    );
}

function Field({
    id,
    label,
    error,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

ProductForm.layout = {
    breadcrumbs: [
        { title: 'Products', href: index() },
        { title: 'Product details', href: index() },
    ],
};
