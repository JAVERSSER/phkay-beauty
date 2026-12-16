import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index, store } from '@/routes/admin/users';

export default function AddAdmin() {
    return (
        <div className="max-w-lg p-4 md:p-6">
            <Head title="Add admin" />
            <h1 className="font-display text-2xl font-bold">Add admin</h1>
            <p className="mt-2 text-sm text-muted-foreground">
                Admins can see and change all orders, products, reviews and
                users. They log in on the admin login page.
            </p>

            <Form
                {...store.form()}
                resetOnError={['password', 'password_confirmation']}
                className="mt-6 grid gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                maxLength={255}
                                autoComplete="off"
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                maxLength={255}
                                autoComplete="off"
                            />
                            <InputError message={errors.email} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autoComplete="new-password"
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Repeat password
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                autoComplete="new-password"
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>
                        <Button
                            type="submit"
                            disabled={processing}
                            className="justify-self-start"
                        >
                            Add admin
                        </Button>
                    </>
                )}
            </Form>
        </div>
    );
}

AddAdmin.layout = {
    breadcrumbs: [
        { title: 'Users', href: index() },
        { title: 'Add admin', href: create() },
    ],
};
