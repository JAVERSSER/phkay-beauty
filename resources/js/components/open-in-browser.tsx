import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { chromeLink, isAndroid } from '@/lib/browser';
import { login } from '@/routes';
import { redirect } from '@/routes/social-login';

/** Shown after pressing Google inside another app, where Google refuses logins. */
export default function OpenInBrowser() {
    const [copied, copy] = useClipboard();
    const address = window.location.origin + login.url();
    const android = isAndroid();

    return (
        <div
            role="alert"
            className="grid gap-3 rounded-2xl border bg-muted p-4 text-sm"
        >
            <p>
                Google does not allow login inside this app. Open the shop in{' '}
                {android ? 'Chrome' : 'Safari'} and sign in there.
            </p>

            {android ? (
                <Button className="h-12" asChild>
                    <a href={chromeLink(address)}>Open in Chrome</a>
                </Button>
            ) : (
                <p>
                    Use the menu or Safari button of this app to open the page
                    in Safari, or copy this address:
                </p>
            )}

            {/* Some apps do not let us copy, so the address can be selected too. */}
            <Input
                readOnly
                value={address}
                aria-label="Address of the shop"
                onFocus={(event) => event.target.select()}
            />
            <Button
                type="button"
                variant="outline"
                className="h-12"
                onClick={() => copy(address)}
            >
                {copied ? 'Copied' : 'Copy address'}
            </Button>

            {/* In case this is a normal browser after all. */}
            <a
                href={redirect.url('google')}
                className="text-center underline underline-offset-4"
            >
                Try Google here anyway
            </a>
        </div>
    );
}
