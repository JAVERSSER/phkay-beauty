// ISO 3166 country codes. The names come from the browser in the shopper's
// language; the English name is what is saved.
const codes =
    'AF AL DZ AD AO AG AR AM AU AT AZ BS BH BD BB BY BE BZ BJ BT BO BA BW BR BN BG BF BI CV KH CM CA CF TD CL CN CO KM CG CD CR CI HR CU CY CZ DK DJ DM DO EC EG SV GQ ER EE SZ ET FJ FI FR GA GM GE DE GH GR GD GT GN GW GY HT HN HK HU IS IN ID IR IQ IE IL IT JM JP JO KZ KE KI KP KR XK KW KG LA LV LB LS LR LY LI LT LU MO MG MW MY MV ML MT MH MR MU MX FM MD MC MN ME MA MZ MM NA NR NP NL NZ NI NE NG MK NO OM PK PW PS PA PG PY PE PH PL PT QA RO RU RW KN LC VC WS SM ST SA SN RS SC SL SG SK SI SB SO ZA SS ES LK SD SR SE CH SY TW TJ TZ TH TL TG TO TT TN TR TM TV UG UA AE GB US UY UZ VU VA VE VN YE ZM ZW'.split(
        ' ',
    );

// Most customers are from here, so it comes first.
const first = 'KH';

/** Countries to choose from, by name in the given language. */
export function countryNames(
    locale: string,
): { value: string; label: string }[] {
    const english = new Intl.DisplayNames('en', { type: 'region' });
    const local = new Intl.DisplayNames(locale, { type: 'region' });
    const countries = codes.map((code) => ({
        code,
        value: english.of(code) ?? code,
        label: local.of(code) ?? code,
    }));

    countries.sort((a, b) =>
        a.code === first
            ? -1
            : b.code === first
              ? 1
              : a.label.localeCompare(b.label, locale),
    );

    return countries.map(({ value, label }) => ({ value, label }));
}
