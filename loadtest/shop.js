// Simulates shoppers who open random pages, one after another, without pausing.
import http from 'k6/http';
import { check } from 'k6';
import { Trend } from 'k6/metrics';

const base = __ENV.BASE_URL;
const products = 100000;
const categories = ['skincare', 'sun-care', 'makeup', 'tools', 'gift-sets'];
const words = [
    'lotus',
    'river',
    'amber',
    'cloud',
    'mango',
    'silk',
    'pearl',
    'ginger',
    'balm',
    'serum',
    'mist',
    'tint',
];

const pick = (list) => list[Math.floor(Math.random() * list.length)];
const number = (max) => 1 + Math.floor(Math.random() * max);
// Most people stay on the first page; some go deeper.
const page = () => (Math.random() < 0.6 ? 1 : number(20));

// [share of visits in %, name, address]
/** @type {[number, string, () => string][]} */
const pages = [
    [15, 'home', () => '/'],
    [25, 'all_products', () => `/products?page=${page()}`],
    [
        20,
        'category',
        () => `/products?category=${pick(categories)}&page=${page()}`,
    ],
    [
        10,
        'sort_by_price',
        () =>
            `/products?sort=${pick(['price_asc', 'price_desc'])}&page=${page()}`,
    ],
    [10, 'search', () => `/products?q=${pick(words)}`],
    [20, 'product', () => `/products/item-${number(products)}`],
];
const times = Object.fromEntries(
    pages.map(([, name]) => [name, new Trend(`page_${name}`, true)]),
);

export const options = {
    scenarios: {
        shoppers: {
            executor: 'constant-vus',
            vus: Number(__ENV.VUS || 50),
            duration: __ENV.DURATION || '30s',
        },
    },
    summaryTrendStats: ['med', 'p(95)', 'count'],
};

export default function () {
    let dice = Math.random() * 100;
    const [, name, address] = pages.find(([share]) => (dice -= share) < 0);

    const response = http.get(base + address(), {
        tags: { name },
        timeout: '60s',
    });
    check(response, { 'status is 200': (r) => r.status === 200 });
    times[name].add(response.timings.duration);
}

export function handleSummary({ metrics }) {
    const ms = (metric) => ({
        median_ms: Math.round(metric.values.med),
        p95_ms: Math.round(metric.values['p(95)']),
        requests: metric.values.count,
    });
    const result = {
        test: __ENV.NAME,
        shoppers: options.scenarios.shoppers.vus,
        requests_per_second:
            Math.round(metrics.http_reqs.values.rate * 10) / 10,
        failed_percent:
            Math.round(metrics.http_req_failed.values.rate * 10000) / 100,
        all_pages: {
            ...ms(metrics.http_req_duration),
            requests: metrics.http_reqs.values.count,
        },
    };

    for (const [, name] of pages) {
        if (metrics[`page_${name}`]) {
            result[name] = ms(metrics[`page_${name}`]);
        }
    }

    const text = JSON.stringify(result, null, 2) + '\n';

    return { stdout: text, [`/loadtest/results/${__ENV.NAME}.json`]: text };
}
