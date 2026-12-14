export function enhanceBookingLocation(form, reportError) {
    const section = form.querySelector('#booking-location');
    if (!section) return;
    const controls = Object.fromEntries(['venue', 'region', 'province', 'city', 'barangay', 'street']
        .map(part => [part, form.elements['location_' + part]]));
    const address = form.elements.event_location;
    const status = section.querySelector('#location-load-status');
    const retry = section.querySelector('#location-retry');
    const saved = Object.fromEntries(['region', 'province', 'city', 'barangay']
        .map(part => [part, controls[part].dataset.saved]));
    let data;

    function options(control, rows, placeholder) {
        control.replaceChildren(new Option(placeholder, ''));
        for (const row of [...rows].sort((a, b) => a.name.localeCompare(b.name, 'en'))) {
            control.append(new Option(row.name, row.code));
        }
        control.disabled = rows.length === 0;
    }

    function region() {
        return data?.regions.find(row => row.code === controls.region.value);
    }

    function cities() {
        const selected = region();
        if (!selected) return [];
        return controls.province.value === 'independent'
            ? selected.independent
            : data.areas[controls.province.value]?.cities || [];
    }

    function barangays() {
        const area = controls.province.value === 'independent' ? controls.city.value : controls.province.value;
        return data?.areas[area]?.cities.find(row => row.code === controls.city.value)?.barangays || [];
    }

    function updateAddress() {
        const selectedRegion = region();
        const province = selectedRegion?.provinces.find(row => row.code === controls.province.value);
        const city = cities().find(row => row.code === controls.city.value);
        const barangay = barangays().find(row => row[0] === controls.barangay.value);
        const venue = controls.venue.value.trim().replace(/\s+/gu, ' ');
        const street = controls.street.value.trim().replace(/\s+/gu, ' ');
        address.value = selectedRegion && city && barangay && street
            ? [venue, street, barangay[1], barangay[2], city.name, province?.name, selectedRegion.name, 'Philippines']
                .filter(Boolean)
                .filter((part, index, parts) => parts.findIndex(value => value.toLowerCase() === part.toLowerCase()) === index)
                .join(', ')
            : '';
        address.dispatchEvent(new Event('input', { bubbles: true }));
        if ([...address.value].length > 255) {
            reportError('Shorten the venue or street details so the complete address is within 255 characters.');
        }
    }

    function updateBarangays() {
        options(controls.barangay, barangays().map(([code, name, district]) => ({
            code, name: district ? name + ' (' + district + ')' : name,
        })), 'Select barangay');
        updateAddress();
    }

    function updateCities() {
        options(controls.city, cities(), 'Select city / municipality');
        updateBarangays();
    }

    function updateProvinces() {
        const selected = region();
        const rows = [...(selected?.provinces || [])];
        if (selected?.independent.length) rows.push({ code: 'independent', name: 'Not applicable (independent city / municipality)' });
        options(controls.province, rows, 'Select province');
        controls.province.required = Boolean(selected?.provinces.length);
        if (selected && !selected.provinces.length) {
            controls.province.value = 'independent';
            controls.province.disabled = true;
        }
        updateCities();
    }

    controls.region.addEventListener('change', updateProvinces);
    controls.province.addEventListener('change', updateCities);
    controls.city.addEventListener('change', updateBarangays);
    controls.barangay.addEventListener('change', updateAddress);
    controls.venue.addEventListener('input', updateAddress);
    controls.street.addEventListener('input', updateAddress);
    retry.addEventListener('click', load);

    async function load() {
        retry.hidden = true;
        status.textContent = 'Loading Philippine location options…';
        section.setAttribute('aria-busy', 'true');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(new URL('../data/psgc.json', import.meta.url), { signal: controller.signal });
            if (!response.ok) throw new Error('Location data unavailable');
            const loaded = await response.json();
            if (!loaded.regions?.length || !loaded.areas) throw new Error('Invalid location data');
            data = loaded;
            options(controls.region, data.regions, 'Select region');
            controls.region.value = saved.region;
            updateProvinces();
            if (saved.province) controls.province.value = saved.province;
            updateCities();
            controls.city.value = saved.city;
            updateBarangays();
            controls.barangay.value = saved.barangay;
            updateAddress();
            status.textContent = '';
        } catch {
            address.value = '';
            status.textContent = 'Location options could not load. Please retry to choose your event address.';
            retry.hidden = false;
        } finally {
            clearTimeout(timeout);
            section.removeAttribute('aria-busy');
        }
    }

    load();
}
