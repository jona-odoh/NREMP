/**
 * Lightweight client-side Nigeria State centroid lookup for GPS reverse-geocode suggestion.
 * No external API calls — suggestion only, reporter may override manually.
 */
const NIGERIA_BOUNDS = {
    minLat: 4.0,
    maxLat: 14.0,
    minLng: 2.5,
    maxLng: 15.0,
};

const STATE_CENTROIDS = [
    { code: 'AB', name: 'Abia', lat: 5.4527, lng: 7.5248 },
    { code: 'AD', name: 'Adamawa', lat: 9.3265, lng: 12.3984 },
    { code: 'AK', name: 'Akwa Ibom', lat: 4.9057, lng: 7.8537 },
    { code: 'AN', name: 'Anambra', lat: 6.2209, lng: 6.9370 },
    { code: 'BA', name: 'Bauchi', lat: 10.7761, lng: 9.9992 },
    { code: 'BY', name: 'Bayelsa', lat: 4.7719, lng: 6.0699 },
    { code: 'BE', name: 'Benue', lat: 7.3369, lng: 8.7404 },
    { code: 'BO', name: 'Borno', lat: 11.8846, lng: 13.1520 },
    { code: 'CR', name: 'Cross River', lat: 5.8702, lng: 8.5988 },
    { code: 'DE', name: 'Delta', lat: 5.5325, lng: 5.8987 },
    { code: 'EB', name: 'Ebonyi', lat: 6.2649, lng: 8.0137 },
    { code: 'ED', name: 'Edo', lat: 6.6342, lng: 5.9304 },
    { code: 'EK', name: 'Ekiti', lat: 7.7190, lng: 5.3110 },
    { code: 'EN', name: 'Enugu', lat: 6.5364, lng: 7.4356 },
    { code: 'FC', name: 'Federal Capital Territory', lat: 8.8941, lng: 7.1860 },
    { code: 'GO', name: 'Gombe', lat: 10.3638, lng: 11.1928 },
    { code: 'IM', name: 'Imo', lat: 5.5720, lng: 7.0588 },
    { code: 'JI', name: 'Jigawa', lat: 12.2280, lng: 9.5616 },
    { code: 'KD', name: 'Kaduna', lat: 10.3764, lng: 7.7095 },
    { code: 'KN', name: 'Kano', lat: 11.7471, lng: 8.5247 },
    { code: 'KT', name: 'Katsina', lat: 12.3797, lng: 7.6306 },
    { code: 'KE', name: 'Kebbi', lat: 11.4942, lng: 4.2333 },
    { code: 'KG', name: 'Kogi', lat: 7.7337, lng: 6.6906 },
    { code: 'KW', name: 'Kwara', lat: 8.9669, lng: 4.3874 },
    { code: 'LA', name: 'Lagos', lat: 6.5244, lng: 3.3792 },
    { code: 'NS', name: 'Nasarawa', lat: 8.4998, lng: 8.1997 },
    { code: 'NG', name: 'Niger', lat: 9.9309, lng: 5.5983 },
    { code: 'OG', name: 'Ogun', lat: 6.9980, lng: 3.4737 },
    { code: 'ON', name: 'Ondo', lat: 7.0932, lng: 4.8417 },
    { code: 'OS', name: 'Osun', lat: 7.5629, lng: 4.5200 },
    { code: 'OY', name: 'Oyo', lat: 8.1574, lng: 3.6147 },
    { code: 'PL', name: 'Plateau', lat: 9.2182, lng: 9.5179 },
    { code: 'RI', name: 'Rivers', lat: 4.8396, lng: 6.9112 },
    { code: 'SO', name: 'Sokoto', lat: 13.0533, lng: 5.3223 },
    { code: 'TA', name: 'Taraba', lat: 7.9994, lng: 10.7740 },
    { code: 'YO', name: 'Yobe', lat: 12.2939, lng: 11.4390 },
    { code: 'ZA', name: 'Zamfara', lat: 12.1222, lng: 6.2236 },
];

export function isWithinNigeria(lat, lng) {
    return (
        typeof lat === 'number' &&
        typeof lng === 'number' &&
        lat >= NIGERIA_BOUNDS.minLat &&
        lat <= NIGERIA_BOUNDS.maxLat &&
        lng >= NIGERIA_BOUNDS.minLng &&
        lng <= NIGERIA_BOUNDS.maxLng
    );
}

export function suggestStateFromCoords(lat, lng) {
    if (!isWithinNigeria(lat, lng)) {
        return null;
    }

    let nearest = null;
    let minDistSq = Infinity;

    for (const state of STATE_CENTROIDS) {
        const dLat = lat - state.lat;
        const dLng = lng - state.lng;
        const distSq = dLat * dLat + dLng * dLng;
        if (distSq < minDistSq) {
            minDistSq = distSq;
            nearest = state;
        }
    }

    return nearest;
}

window.rempGeography = {
    isWithinNigeria,
    suggestStateFromCoords,
};
