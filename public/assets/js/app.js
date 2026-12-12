const MIN_PARCEL_ZOOM = 16;

let selectedParcelLayer = null;
let activeRequest = null;

const map = L.map('map').setView([50.437, 15.351], 16);

const baseLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
});

baseLayer.addTo(map);

const cadastralLayer = L.tileLayer.wms(
    'https://services.cuzk.gov.cz/wms/inspire-cp-wms.asp',
    {
        layers: 'CP.CadastralParcel',
        styles: '',
        format: 'image/png',
        transparent: true,
        version: '1.3.0',
        minZoom: MIN_PARCEL_ZOOM,
        attribution: '&copy; ČÚZK'
    }
);

cadastralLayer.addTo(map);

async function fetchParcel(lat, lon, signal) {
    const params = new URLSearchParams({
        lat: lat,
        lon: lon
    });

    const response = await fetch(
        `/api/parcel.php?${params}`,
        { signal: signal }
    );

    if (response.status === 404) {
        throw new Error('Na tomto místě nebyla nalezena parcela.');
    }

    if (!response.ok) {
        throw new Error('Nepodařilo se získat informace o parcele.');
    }

    const data = await response.json();

    return data.parcel;
}

map.on('click', async function (event) {
    if (map.getZoom() < MIN_PARCEL_ZOOM) {
        showError('Pro výběr parcely přibližte mapu.');
        return;
    }

    const { lat, lng } = event.latlng;

    if (activeRequest !== null) {
        activeRequest.abort();
    }

    const controller = new AbortController();
    activeRequest = controller;

    hideError();
    clearParcelSelection();
    setLoading(true);

    try {
        const parcel = await fetchParcel(
            lat,
            lng,
            controller.signal
        );

        if (activeRequest !== controller) {
            return;
        }

        highlightParcel(parcel);
        showParcelPopup(parcel, lat, lng);

    } catch (error) {
        if (error.name !== 'AbortError' &&
            activeRequest === controller) {

            console.error(error.message);

            showError(
                error instanceof TypeError
                    ? 'Nepodařilo se připojit k serveru.'
                    : error.message
            );
        }
    } finally {
        if (activeRequest === controller) {
            activeRequest = null;
            setLoading(false);
        }
    }
});

function showParcelPopup(parcel, lat, lon) {
    const content = document.createElement('div');

    const title = document.createElement('h5');
    title.textContent = `Parcela ${parcel.label}`;

    content.appendChild(title);

    const attributes = [
        ['Výměra', `${parcel.area.toLocaleString('cs-CZ')} m²`],
        ['Obec', parcel.municipality],
        ['Katastrální území', parcel.cadastralZone],
        ['Identifikátor', parcel.nationalReference]
    ];

    for (const [label, value] of attributes) {
        const row = document.createElement('div');
        const name = document.createElement('strong');

        name.textContent = `${label}: `;

        row.appendChild(name);
        row.appendChild(document.createTextNode(value));

        content.appendChild(row);
    }

    L.popup()
        .setLatLng([lat, lon])
        .setContent(content)
        .openOn(map);
}

function highlightParcel(parcel) {
    clearParcelSelection();

    const polygons = parcel.polygons.map(polygon => [
        polygon.exterior,
        ...polygon.interiors
    ]);

    selectedParcelLayer = L.polygon(polygons, {
        color: '#2563eb',
        weight: 3,
        fillColor: '#3b82f6',
        fillOpacity: 0.3,
        interactive: false
    }).addTo(map);
}

function setLoading(isLoading) {
    const loading = document.getElementById('map-loading');

    loading.classList.toggle('d-none', !isLoading);
}

function showError(message) {
    const error = document.getElementById('map-error');

    error.textContent = message;
    error.classList.remove('d-none');
}

function hideError() {
    const error = document.getElementById('map-error');

    error.classList.add('d-none');
    error.textContent = '';
}

function clearParcelSelection() {
    if (selectedParcelLayer !== null) {
        map.removeLayer(selectedParcelLayer);
        selectedParcelLayer = null;
    }

    map.closePopup();
}

map.on('zoomend', function () {
    hideError();

    if (map.getZoom() < MIN_PARCEL_ZOOM) {
        if (activeRequest !== null) {
            activeRequest.abort();
            activeRequest = null;
        }

        clearParcelSelection();
        setLoading(false);
    }
});

L.control.scale({
    metric: true,
    imperial: false,
    position: 'bottomleft'
}).addTo(map);

document.getElementById('reset-map').addEventListener('click', function () {
    if (activeRequest !== null) {
        activeRequest.abort();
        activeRequest = null;
    }

    clearParcelSelection();
    hideError();
    setLoading(false);

    map.setView([50.437, 15.351], 16);
});