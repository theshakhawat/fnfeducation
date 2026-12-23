/** Uploaded flag, or a flag image derived from the 2-letter country code. */
export function flagUrl(country) {
    if (country?.flag_url) return country.flag_url;
    const code = country?.code?.toLowerCase();
    return code && /^[a-z]{2}$/.test(code) ? `https://flagcdn.com/w80/${code}.png` : null;
}

/** Turn a filter object into a clean query (drops empty values). */
export function cleanQuery(values) {
    return Object.fromEntries(Object.entries(values).filter(([, value]) => value !== '' && value !== null && value !== undefined));
}
