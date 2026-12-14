/**
 * Convertit la position d'une cyclofiche (« lat,lng ») en [lng, lat] pour maplibre.
 * @returns {[number, number]|null} null si la position est absente ou invalide
 *          (une adresse saisie à la main peut donner « , » : ne pas la placer en 0,0)
 */
export function parseLocation(location) {
    const parts = String(location ?? '').split(',').map(part => part.trim());
    if (parts.length !== 2 || parts.some(part => part === '')) {
        return null;
    }
    const [lat, lng] = parts.map(Number);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
        return null;
    }
    return [lng, lat];
}
