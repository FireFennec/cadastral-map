let selectedParcelLayer = null;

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
        attribution: '&copy; ČÚZK'
    }
);

cadastralLayer.addTo(map);

async function fetchParcel(lat, lon) {
    const params = new URLSearchParams({
        lat: lat,
        lon: lon
    });

    const response = await fetch(
        `/api/parcel.php?${params}`
    );

    const data = await response.json();

    if (!response.ok) {
        throw new Error(data.error || 'Unable to retrieve parcel.');
    }

    return data.parcel;
}

map.on('click', async function (event) {
    const { lat, lng } = event.latlng;

    try {
        const parcel = await fetchParcel(lat, lng);

        highlightParcel(parcel);
        showParcelPopup(parcel, lat, lng);

    } catch (error) {
        console.error(error.message);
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
    if (selectedParcelLayer !== null) {
        map.removeLayer(selectedParcelLayer);
    }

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