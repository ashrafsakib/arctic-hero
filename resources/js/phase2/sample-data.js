/**
 * Arctic Hero Phase 2 — Sample API Payloads (Oulu, Finland)
 *
 * Used by Period 1 frontend modules so interfaces can be built and verified
 * against agreed response contracts prior to backend API completion.
 */

export const SAMPLE_DRIVERS = [
    {
        id: 1,
        code: 'DRV-101',
        name: 'Mikko Virtanen',
        email: 'mikko.virtanen@arctichero.fi',
        phone: '+358 40 512 8801',
        status: 'on_duty',
        license_number: 'FI-OUL-88412',
        license_expires_at: '2028-06-15',
        assigned_vehicle: 'Arctic Sedan 01 (ABC-123)',
        rating: 4.9,
        completed_trips: 412,
        documents: [
            { id: 11, type: 'Taxi Driver Permit', number: 'TDP-9021', status: 'verified', expires_at: '2028-06-15' },
            { id: 12, type: 'Winter Driving Certificate', number: 'WDC-4410', status: 'verified', expires_at: '2027-11-30' },
            { id: 13, type: 'Medical Clearance', number: 'MED-3319', status: 'expiring_soon', expires_at: '2027-01-12' },
        ],
    },
    {
        id: 2,
        code: 'DRV-102',
        name: 'Sanna Korhonen',
        email: 'sanna.korhonen@arctichero.fi',
        phone: '+358 40 734 2219',
        status: 'available',
        license_number: 'FI-OUL-73920',
        license_expires_at: '2027-09-01',
        assigned_vehicle: 'Polar Van 04 (XYZ-456)',
        rating: 4.8,
        completed_trips: 328,
        documents: [
            { id: 21, type: 'Taxi Driver Permit', number: 'TDP-8814', status: 'verified', expires_at: '2027-09-01' },
            { id: 22, type: 'First Aid & Tourist Safety', number: 'FAS-1192', status: 'verified', expires_at: '2027-08-20' },
        ],
    },
    {
        id: 3,
        code: 'DRV-103',
        name: 'Juha Laine',
        email: 'juha.laine@arctichero.fi',
        phone: '+358 44 902 1140',
        status: 'inactive',
        license_number: 'FI-OUL-61205',
        license_expires_at: '2026-12-01',
        assigned_vehicle: null,
        rating: 4.7,
        completed_trips: 189,
        documents: [
            { id: 31, type: 'Taxi Driver Permit', number: 'TDP-6012', status: 'expired', expires_at: '2026-12-01' },
            { id: 32, type: 'Background Check', number: 'BGC-2019', status: 'verified', expires_at: '2027-05-01' },
        ],
    },
];

export const SAMPLE_SAFE_ROUTES = {
    origin: { name: 'Oulu Market Square', lat: 65.0136, lng: 25.4648 },
    destination: { name: 'Oulu Airport (OUL)', lat: 64.9296, lng: 25.3546 },
    evaluated_at: '2026-12-10T18:30:00+02:00',
    weather_context: {
        temperature_c: -7,
        condition: 'Light snow & coastal wind',
        visibility_km: 6.5,
    },
    disclaimer: 'Estimated risk is derived from model outputs and available data. Estimates are indicative only and do not guarantee personal safety.',
    routes: [
        {
            id: 'route-safe',
            name: 'Recommended Safe Route (Lentokentäntie via Kempele)',
            recommended: true,
            distance_km: 15.8,
            duration_min: 22,
            estimated_fare: 39.5,
            risk_score: 18,
            risk_level: 'low',
            summary: 'Well-lit arterial road with recent snow clearance and low historical winter incident density.',
            factors: ['Recent plowing reported', 'Low intersection density', 'Full street lighting'],
            coordinates: [
                [65.0136, 25.4648],
                [64.9980, 25.4712],
                [64.9725, 25.4580],
                [64.9482, 25.4190],
                [64.9296, 25.3546],
            ],
            segments: [
                { name: 'Kauppatori → Limingantie', length_km: 4.6, risk_score: 14, note: 'Clear urban arterial' },
                { name: 'Limingantie → Lentokentäntie', length_km: 6.4, risk_score: 21, note: 'Moderate traffic flow' },
                { name: 'Lentokentäntie Approach', length_km: 4.8, risk_score: 19, note: 'Salted airport corridor' },
            ],
        },
        {
            id: 'route-fastest',
            name: 'Fastest Coastal Corridor (Oulunsalo Direct)',
            recommended: false,
            distance_km: 14.3,
            duration_min: 19,
            estimated_fare: 36.2,
            risk_score: 46,
            risk_level: 'moderate',
            summary: '3 minutes faster, but includes exposed coastal crosswind sections near Oulunsalo.',
            factors: ['Coastal crosswind gusts', 'Darker secondary stretch', '2 tighter roundabouts'],
            coordinates: [
                [65.0136, 25.4648],
                [65.0020, 25.4390],
                [64.9760, 25.4050],
                [64.9490, 25.3740],
                [64.9296, 25.3546],
            ],
            segments: [
                { name: 'City Centre → Nuottasaari', length_km: 3.9, risk_score: 28, note: 'Evening commuter flow' },
                { name: 'Oulunsalo Coastal Road', length_km: 6.2, risk_score: 58, note: 'Drifting snow patches' },
                { name: 'Airport Terminal Loop', length_km: 4.2, risk_score: 34, note: 'Standard winter grip' },
            ],
        },
        {
            id: 'route-scenic',
            name: 'Alternate Harbour Bypass',
            recommended: false,
            distance_km: 17.4,
            duration_min: 27,
            estimated_fare: 43.0,
            risk_score: 68,
            risk_level: 'elevated',
            summary: 'Longer industrial harbour corridor with lower maintenance priority during snowfalls.',
            factors: ['Heavy freight vehicle traffic', 'Unplowed shoulder sections', 'Black-ice advisory'],
            coordinates: [
                [65.0136, 25.4648],
                [65.0060, 25.4180],
                [64.9850, 25.3790],
                [64.9560, 25.3490],
                [64.9296, 25.3546],
            ],
            segments: [
                { name: 'Harbour Access Road', length_km: 5.5, risk_score: 72, note: 'Heavy truck rutting' },
                { name: 'Oritkari → Varjakka Link', length_km: 7.1, risk_score: 69, note: 'Slippery coastal curve' },
                { name: 'Terminal East Entrance', length_km: 4.8, risk_score: 42, note: 'Moderate visibility' },
            ],
        },
    ],
};

export const SAMPLE_TOURIST_STOPS = [
    { id: 'stop-1', name: 'Oulu Market Square (Kauppatori)', category: 'City Centre', lat: 65.0136, lng: 25.4648, stay_minutes: 30 },
    { id: 'stop-2', name: 'Nallikari Lighthouse & Beach', category: 'Coastal Landmark', lat: 65.0294, lng: 25.4055, stay_minutes: 45 },
    { id: 'stop-3', name: 'Pikisaari Artisan Island', category: 'Culture', lat: 65.0169, lng: 25.4533, stay_minutes: 40 },
    { id: 'stop-4', name: 'Tietomaa Science Centre', category: 'Attraction', lat: 65.0185, lng: 25.4852, stay_minutes: 60 },
    { id: 'stop-5', name: 'Oulu University Botanical Gardens', category: 'Nature', lat: 65.0616, lng: 25.4655, stay_minutes: 45 },
    { id: 'stop-6', name: 'Oulu Airport (OUL)', category: 'Transport Hub', lat: 64.9296, lng: 25.3546, stay_minutes: 0 },
];

export const SAMPLE_NOTIFICATIONS = [
    {
        id: 'ntf-1',
        title: 'Driver assigned for AH-2026-1042',
        body: 'Mikko Virtanen (Arctic Sedan 01 · ABC-123) is assigned for your 09:30 airport transfer.',
        category: 'dispatch',
        created_at: '10 min ago',
        read: false,
    },
    {
        id: 'ntf-2',
        title: 'Winter route advisory',
        body: 'Safe-routing recommends Lentokentäntie via Kempele (Low risk · 18/100) for your upcoming trip.',
        category: 'safety',
        created_at: '45 min ago',
        read: false,
    },
    {
        id: 'ntf-3',
        title: 'Booking reminder — tomorrow at 09:30',
        body: 'Pickup from Oulu Market Square to Oulu Airport. Estimated duration 22 min.',
        category: 'reminder',
        created_at: '3 hours ago',
        read: true,
    },
];
