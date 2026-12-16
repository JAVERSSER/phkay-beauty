import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/date';
import { cn } from '@/lib/utils';
import { block, create, destroy, index } from '@/routes/admin/users';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    telegram_username: string | null;
    is_admin: boolean;
    blocked: boolean;
    created_at: string;
    orders: number;
};

type UserType = 'admins' | 'customers' | 'blocked';

const tabs: { value: UserType | null; label: string }[] = [
    { value: null, label: 'All' },
    { value: 'customers', label: 'Customers' },
    { value: 'admins', label: 'Admins' },
    { value: 'blocked', label: 'Blocked' },
];

export default function AdminUsers({
    users,
    q,
    type,
}: {
    users: Paginated<Row>;
    q: string;
    type: UserType | null;
}) {
    const { auth } = usePage().props;

    const toggleBlock = (user: Row) => {
        if (
            user.blocked ||
            window.confirm(
                `Block ${user.name}? They are logged out and cannot log in until you unblock them.`,
            )
        ) {
            router.patch(
                block(user.id),
                { blocked: !user.blocked },
                { preserveScroll: true },
            );
        }
    };

    const remove = (user: Row) => {
        if (
            window.confirm(
                `Delete the account of ${user.name}? Their reviews are deleted too. Their orders stay. This cannot be undone.`,
            )
        ) {
            router.delete(destroy(user.id), { preserveScroll: true });
        }
    };

    return (
        <div className="p-4 md:p-6">
            <Head title="Users" />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-bold">Users</h1>
                <Button asChild>
                    <Link href={create()}>Add admin</Link>
                </Button>
            </div>

            <nav
                aria-label="User type"
                className="mt-4 flex flex-wrap gap-2 text-sm"
            >
                {tabs.map((tab) => (
                    <Link
                        key={tab.label}
                        href={index({
                            query: {
                                ...(tab.value && { type: tab.value }),
                                ...(q && { q }),
                            },
                        })}
                        aria-current={tab.value === type ? 'page' : undefined}
                        className={cn(
                            'rounded-full border px-3 py-1.5',
                            tab.value === type
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'hover:bg-accent',
                        )}
                    >
                        {tab.label}
                    </Link>
                ))}
            </nav>

            <Form {...index.form()} role="search" className="mt-4 flex gap-2">
                {type && <input type="hidden" name="type" value={type} />}
                <Input
                    key={q}
                    type="search"
                    name="q"
                    defaultValue={q}
                    maxLength={100}
                    placeholder="Name, email, phone or Telegram"
                    aria-label="Search users"
                    className="max-w-xs"
                />
                <Button type="submit" variant="outline">
                    Search
                </Button>
            </Form>

            {users.data.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    No users found.
                </p>
            ) : (
                <div className="mt-6 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th className="py-2 pr-4 font-medium">Name</th>
                                <th className="py-2 pr-4 font-medium">
                                    Contact
                                </th>
                                <th className="py-2 pr-4 font-medium">
                                    Joined
                                </th>
                                <th className="py-2 pr-4 text-right font-medium">
                                    Orders
                                </th>
                                <th className="py-2">
                                    <span className="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {users.data.map((user) => (
                                <tr key={user.id}>
                                    <td className="py-3 pr-4">
                                        <span className="mr-2 font-medium">
                                            {user.name}
                                        </span>
                                        {user.is_admin && <Badge>Admin</Badge>}
                                        {user.blocked && (
                                            <Badge variant="destructive">
                                                Blocked
                                            </Badge>
                                        )}
                                    </td>
                                    <td className="py-3 pr-4">
                                        {[
                                            user.email,
                                            user.phone,
                                            user.telegram_username &&
                                                `@${user.telegram_username}`,
                                        ]
                                            .filter(Boolean)
                                            .map((contact) => (
                                                <span
                                                    key={contact}
                                                    className="block"
                                                >
                                                    {contact}
                                                </span>
                                            ))}
                                    </td>
                                    <td className="py-3 pr-4 whitespace-nowrap">
                                        {formatDate(user.created_at)}
                                    </td>
                                    <td className="py-3 pr-4 text-right">
                                        {user.orders}
                                    </td>
                                    <td className="py-3 text-right">
                                        {user.id === auth.user.id ? (
                                            <span className="text-muted-foreground">
                                                You
                                            </span>
                                        ) : (
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    aria-label={`${user.blocked ? 'Unblock' : 'Block'} ${user.name}`}
                                                    onClick={() =>
                                                        toggleBlock(user)
                                                    }
                                                >
                                                    {user.blocked
                                                        ? 'Unblock'
                                                        : 'Block'}
                                                </Button>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    aria-label={`Delete ${user.name}`}
                                                    onClick={() => remove(user)}
                                                >
                                                    Delete
                                                </Button>
                                            </div>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination page={users} />
        </div>
    );
}

AdminUsers.layout = { breadcrumbs: [{ title: 'Users', href: index() }] };
