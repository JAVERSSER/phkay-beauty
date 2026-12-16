import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import { useEffect, useRef, useState, useSyncExternalStore } from 'react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { ProductArt } from '@/components/shop/product-art';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import { index as allProducts, show } from '@/routes/products';
import type { ProductCardData } from '@/types';

const SECONDS_PER_SLIDE = 6;
const PRODUCT_SLIDES = 3;

const reducedMotion = '(prefers-reduced-motion: reduce)';

function subscribeToReducedMotion(onChange: () => void) {
    const query = window.matchMedia(reducedMotion);
    query.addEventListener('change', onChange);

    return () => query.removeEventListener('change', onChange);
}

function usePrefersReducedMotion() {
    return useSyncExternalStore(
        subscribeToReducedMotion,
        () => window.matchMedia(reducedMotion).matches,
        () => false,
    );
}

const slideGrid =
    'grid h-full content-between items-center gap-6 p-6 sm:p-8 md:grid-cols-2 md:content-center md:gap-10 md:px-12 md:py-10';
const slideTitle =
    'font-display text-3xl leading-[1.1] font-bold text-balance md:text-5xl';
const slideButton =
    'mt-5 inline-flex rounded-full px-5 py-2.5 font-semibold hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-4 md:mt-7';

function WelcomeSlide({ products }: { products: ProductCardData[] }) {
    const { t } = useTranslation();

    return (
        <div className="h-full bg-[#232752] text-white">
            <div className={slideGrid}>
                <div>
                    <h1 className={slideTitle}>
                        {t('Small things that make you shine')}
                    </h1>
                    <p className="mt-3 max-w-md text-white/80 md:mt-4 md:text-lg">
                        {t(
                            'Skincare, sun care and makeup for warm days and late nights.',
                        )}
                    </p>
                    <Link
                        href={allProducts()}
                        className={cn(
                            slideButton,
                            'bg-star text-[#232752] focus-visible:outline-white',
                        )}
                    >
                        {t('Shop all products')}
                    </Link>
                </div>
                <div className="relative mx-auto grid w-full max-w-sm grid-cols-4 gap-2 md:max-w-80 md:grid-cols-2 md:gap-4">
                    <AppLogoIcon className="absolute top-1/2 left-1/2 z-10 size-9 -translate-1/2 fill-star md:size-20" />
                    {products.slice(0, 4).map((product) => (
                        <ProductArt
                            key={product.id}
                            artwork={product.artwork}
                            photos={product.photos}
                            color={product.color}
                            className="aspect-square rounded-2xl"
                        />
                    ))}
                </div>
            </div>
        </div>
    );
}

function ProductSlide({ product }: { product: ProductCardData }) {
    const { t } = useTranslation();

    return (
        <div
            className="h-full text-[#232752]"
            style={{
                // The same tint as ProductArt, so the drawing has no edges.
                backgroundColor: `color-mix(in oklab, ${product.color} 26%, white)`,
            }}
        >
            <div className={slideGrid}>
                <div>
                    <h2 className={slideTitle}>{product.name}</h2>
                    <p className="mt-3 md:mt-4 md:text-lg">
                        {product.category && `${product.category}, `}
                        <span className="font-semibold">
                            {formatPrice(product.price_from)}
                        </span>
                    </p>
                    <Link
                        href={show(product.slug)}
                        className={cn(
                            slideButton,
                            'bg-[#232752] text-white focus-visible:outline-[#232752]',
                        )}
                    >
                        {t('View product')}
                    </Link>
                </div>
                <ProductArt
                    artwork={product.artwork}
                    photos={product.photos}
                    color={product.color}
                    className="mx-auto size-40 md:size-80 [&>svg]:size-full"
                />
            </div>
        </div>
    );
}

/**
 * The slides sit side by side in a box that scrolls sideways, so swiping on a
 * phone works without extra code.
 */
export function HeroSlideshow({ products }: { products: ProductCardData[] }) {
    const { t } = useTranslation();
    const track = useRef<HTMLDivElement>(null);
    const [current, setCurrent] = useState(0);
    const [held, setHeld] = useState(false);
    // Null until the visitor presses pause or play.
    const [choice, setChoice] = useState<boolean | null>(null);
    const prefersReducedMotion = usePrefersReducedMotion();
    const playing = choice ?? !prefersReducedMotion;

    const slides: { key: string | number; content: ReactNode }[] = [
        { key: 'welcome', content: <WelcomeSlide products={products} /> },
        ...products.slice(0, PRODUCT_SLIDES).map((product) => ({
            key: product.id,
            content: <ProductSlide product={product} />,
        })),
    ];
    const total = slides.length;

    function goTo(slide: number) {
        const box = track.current;
        box?.scrollTo({
            left: ((slide + total) % total) * box.clientWidth,
            behavior: prefersReducedMotion ? 'instant' : 'smooth',
        });
    }

    useEffect(() => {
        if (!playing || held || total < 2) {
            return;
        }

        const timer = setTimeout(() => {
            const box = track.current;
            box?.scrollTo({
                left: ((current + 1) % total) * box.clientWidth,
                behavior: prefersReducedMotion ? 'instant' : 'smooth',
            });
        }, SECONDS_PER_SLIDE * 1000);

        return () => clearTimeout(timer);
    }, [current, held, playing, prefersReducedMotion, total]);

    return (
        <section
            aria-roledescription="carousel"
            aria-label={t('Featured products')}
            className="mx-auto max-w-6xl px-4 pt-4 sm:px-6 sm:pt-6"
            // Wait while someone is swiping or using the keyboard.
            onTouchStart={() => setHeld(true)}
            onTouchEnd={() => setHeld(false)}
            onTouchCancel={() => setHeld(false)}
            onFocus={(event) =>
                event.target.matches(':focus-visible') && setHeld(true)
            }
            onBlur={() => setHeld(false)}
        >
            <div
                ref={track}
                onScroll={(event) => {
                    const box = event.currentTarget;
                    setCurrent(Math.round(box.scrollLeft / box.clientWidth));
                }}
                className="flex snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto overscroll-x-contain rounded-3xl [&::-webkit-scrollbar]:hidden"
            >
                {slides.map(({ key, content }, slide) => (
                    <div
                        key={key}
                        role="group"
                        aria-roledescription="slide"
                        aria-label={t('Slide :number of :total', {
                            number: slide + 1,
                            total,
                        })}
                        inert={slide !== current}
                        className="w-full shrink-0 snap-start snap-always"
                    >
                        {content}
                    </div>
                ))}
            </div>

            {total > 1 && (
                <div className="mt-2 flex items-center justify-between">
                    <div className="-ml-1 flex">
                        {slides.map(({ key }, slide) => (
                            <button
                                key={key}
                                type="button"
                                aria-label={t('Slide :number of :total', {
                                    number: slide + 1,
                                    total,
                                })}
                                aria-current={slide === current}
                                onClick={() => goTo(slide)}
                                className="group flex h-10 min-w-7 cursor-pointer items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-ring"
                            >
                                <span className="size-2 rounded-full bg-foreground/25 transition-all group-hover:bg-foreground/50 group-aria-[current=true]:w-5 group-aria-[current=true]:bg-foreground motion-reduce:transition-none" />
                            </button>
                        ))}
                    </div>
                    <div className="-mr-2 flex items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={t(
                                playing ? 'Pause slideshow' : 'Play slideshow',
                            )}
                            onClick={() => setChoice(!playing)}
                            className="size-10"
                        >
                            {playing ? (
                                <Pause aria-hidden="true" />
                            ) : (
                                <Play aria-hidden="true" />
                            )}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={t('Previous slide')}
                            onClick={() => goTo(current - 1)}
                            className="size-10"
                        >
                            <ChevronLeft
                                aria-hidden="true"
                                className="size-5"
                            />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={t('Next slide')}
                            onClick={() => goTo(current + 1)}
                            className="size-10"
                        >
                            <ChevronRight
                                aria-hidden="true"
                                className="size-5"
                            />
                        </Button>
                    </div>
                </div>
            )}
        </section>
    );
}
