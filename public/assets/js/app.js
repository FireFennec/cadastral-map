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