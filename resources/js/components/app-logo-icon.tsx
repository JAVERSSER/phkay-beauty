import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 1c1.6 9.6 3.4 12.6 6.2 14.1C28.9 16.6 32 18 39 20c-7 2-10.1 3.4-12.8 4.9C23.4 26.4 21.6 29.4 20 39c-1.6-9.6-3.4-12.6-6.2-14.1C11.1 23.4 8 22 1 20c7-2 10.1-3.4 12.8-4.9C16.6 13.6 18.4 10.6 20 1Z" />
        </svg>
    );
}
