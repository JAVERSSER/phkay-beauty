import { Form, Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as products } from '@/routes/admin/products';
import { destroy, index, move, store, update } from '@/routes/admin/categories';

type Category = {
    id: number;
    name: string;
    slug: string;
    description: string;
    products_count: number;
};

export default function AdminCategories({
    categories,
}: {
    /** In the order the shop shows them. */
    categories: Category[];
}) {
    const [editing, setEditing] = useState<number | null>(null);

    const remove = (category: Category) => {
        if (window.confirm(`Delete the category ${category.name}?`)) {
            router.delete(destroy(category.id), {
                preserveScroll: true,
                onError: (errors) => toast.error(errors.category),
            });
        }
    };

    const shift = (category: Category, direction: 'up' | 'down') =>
        router.patch(
            move(category.id),
            { direction },
            { preserveScroll: true },
        );

    return (
        <div className="max-w-4xl p-4 md:p-6">
            <Head title="Categories" />
            <h1 className="font-display text-2xl font-bold">Categories</h1>
            <p className="mt-1 text-sm text-muted-foreground">
                The home page and the shop filters show them in this order.
            </p>

            <Form
                {...store.form()}
                resetOnSuccess
                options={{ preserveScroll: true }}
                className="mt-4 grid items-start gap-4 rounded-xl border p-4 sm:grid-cols-2"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                name="name"
                                maxLength={60}
                                autoComplete="off"
                                required
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="description">
                                Description (optional)
                            </Label>
                            <Input
                                id="description"
                                name="description"
                                maxLength={255}
                                autoComplete="off"
                            />
                            <InputError message={errors.description} />
                        </div>
                        <Button
                            type="submit"
                            disabled={processing}
                            className="justify-self-start"
                        >
                            Add category
                        </Button>
                    </>
                )}
            </Form>

            {categories.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    No categories yet.
                </p>
            ) : (
                <ul className="mt-6 divide-y rounded-xl border">
                    {categories.map((category, position) =>
                        editing === category.id ? (
                            <li key={category.id} className="p-4">
                                <Form
                                    {...update.form(category.id)}
                                    options={{ preserveScroll: true }}
                                    onSuccess={() => setEditing(null)}
                                    className="grid items-start gap-4 sm:grid-cols-2"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`name-${category.id}`}
                                                >
                                                    Name
                                                </Label>
                                                <Input
                                                    id={`name-${category.id}`}
                                                    name="name"
                                                    defaultValue={category.name}
                                                    maxLength={60}
                                                    autoComplete="off"
                                                    required
                                                    autoFocus
                                                />
                                                <InputError
                                                    message={errors.name}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`description-${category.id}`}
                                                >
                                                    Description (optional)
                                                </Label>
                                                <Input
                                                    id={`description-${category.id}`}
                                                    name="description"
                                                    defaultValue={
                                                        category.description
                                                    }
                                                    maxLength={255}
                                                    autoComplete="off"
                                                />
                                                <InputError
                                                    message={errors.description}
                                                />
                                            </div>
                                            <div className="flex gap-2">
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    Save
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setEditing(null)
                                                    }
                                                >
                                                    Cancel
                                                </Button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            </li>
                        ) : (
                            <li
                                key={category.id}
                                className="flex flex-wrap items-center gap-3 p-4"
                            >
                                <div className="flex flex-col">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="size-7"
                                        disabled={position === 0}
                                        onClick={() => shift(category, 'up')}
                                        aria-label={`Move ${category.name} up`}
                                    >
                                        <ArrowUp />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="size-7"
                                        disabled={
                                            position === categories.length - 1
                                        }
                                        onClick={() => shift(category, 'down')}
                                        aria-label={`Move ${category.name} down`}
                                    >
                                        <ArrowDown />
                                    </Button>
                                </div>
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium">
                                        {category.name}
                                    </p>
                                    {category.description && (
                                        <p className="text-sm wrap-anywhere text-muted-foreground">
                                            {category.description}
                                        </p>
                                    )}
                                    <Link
                                        href={products({
                                            query: { category: category.id },
                                        })}
                                        className="text-sm underline underline-offset-4"
                                    >
                                        {category.products_count === 1
                                            ? '1 product'
                                            : `${category.products_count} products`}
                                    </Link>
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setEditing(category.id)}
                                    >
                                        Edit
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={category.products_count > 0}
                                        title={
                                            category.products_count > 0
                                                ? 'Move its products to another category first'
                                                : undefined
                                        }
                                        onClick={() => remove(category)}
                                    >
                                        Delete
                                    </Button>
                                </div>
                            </li>
                        ),
                    )}
                </ul>
            )}
        </div>
    );
}

AdminCategories.layout = {
    breadcrumbs: [{ title: 'Categories', href: index() }],
};
