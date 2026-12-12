# Architektura aplikace

## 1. Přehled architektury

Aplikace je rozdělena na frontend a backend.

Frontend odpovídá za vykreslování mapy, interakci s uživatelem
a zobrazování informací o parcelách.

Backend odpovídá za komunikaci se službou WFS, zpracování
katastrálních dat a vyhledávání parcel podle souřadnic.

## 2. Architektonické schéma

```mermaid
flowchart TD
    U[Uživatel] --> F[Frontend - Leaflet a JavaScript]

    F --> OSM[OpenStreetMap]
    F --> WMS[ČÚZK WMS]
    F --> API[PHP API]

    API --> C[ParcelController]
    C --> S[ParcelService]

    S --> W[WfsClient]
    S --> P[GmlParser]
    S --> G[GeometryService]

    W --> WFS[ČÚZK WFS]
    P --> M[Parcel]
    G --> M
```

## 3. Odpovědnosti jednotlivých komponent

### WfsClient

- Sestavuje URL požadavků na službu WFS.
- Komunikuje s externí službou pomocí cURL.
- Kontroluje HTTP stavový kód odpovědi.
- Ošetřuje chyby komunikace a časové limity.
- Vrací nezpracovanou GML odpověď.

### GmlParser

- Zpracovává XML dokumenty ve formátu GML.
- Pracuje s XML namespaces pomocí DOMXPath.
- Získává atributy a geometrii jednotlivých parcel.
- Validuje souřadnice polygonů.
- Vytváří objekty třídy Parcel.

### Parcel

- Reprezentuje datový model katastrální parcely.
- Uchovává identifikátor, parcelní číslo, výměru,
  obec, katastrální území a geometrii.
- Používá readonly vlastnosti.

### GeometryService

- Určuje, zda zadaný bod leží uvnitř parcely.
- Využívá algoritmus Ray Casting.
- Podporuje vnitřní otvory polygonů.
- Zohledňuje body ležící na hranicích polygonů.

### ParcelService

- Koordinuje vyhledávání parcely podle souřadnic.
- Vytváří malou oblast BBOX kolem vybraného bodu.
- Získává kandidátní parcely prostřednictvím WfsClient.
- Zpracovává odpověď pomocí GmlParser.
- Vyhledává odpovídající parcelu pomocí GeometryService.

### ParcelController

- Přijímá vstupní souřadnice.
- Provádí validaci vstupních parametrů.
- Volá ParcelService.
- Vytváří JSON odpovědi.
- Nastavuje odpovídající HTTP stavové kódy.

## 4. Průběh výběru parcely

```mermaid
sequenceDiagram
    actor U as Uživatel
    participant F as Frontend
    participant C as ParcelController
    participant S as ParcelService
    participant W as WfsClient
    participant E as ČÚZK WFS
    participant P as GmlParser
    participant G as GeometryService

    U->>F: Kliknutí do mapy
    F->>C: HTTP požadavek se souřadnicemi
    C->>C: Validace souřadnic
    C->>S: Vyhledání parcely
    S->>W: Požadavek s BBOX
    W->>E: WFS GetFeature
    E-->>W: GML odpověď
    W-->>S: GML dokument
    S->>P: Zpracování GML
    P-->>S: Objekty Parcel
    S->>G: Kontrola kandidátních parcel
    G-->>S: Výsledek geometrické kontroly
    S-->>C: Nalezená parcela nebo null
    C-->>F: JSON odpověď
    F-->>U: Informace a zvýraznění parcely
```

## 5. Technická rozhodnutí

### Kombinace WMS a WFS

WMS poskytuje vykreslenou mapovou vrstvu, zatímco WFS
poskytuje samotná geografická data.

Kombinace těchto služeb umožňuje zobrazovat velké množství
parcel bez nutnosti přenášet jejich kompletní vektorovou
geometrii do prohlížeče.

Detailní data jsou získávána až při výběru konkrétní parcely.

### Získávání dat za běhu

Aplikace využívá online služby ČÚZK namísto předem
stažených datových souborů.

Výhodou je jednoduchá správa dat a absence nutnosti
implementovat vlastní synchronizaci katastrálních dat.

Nevýhodou je závislost na dostupnosti a rychlosti
externích služeb.

### Čisté PHP bez frameworku

Vzhledem k rozsahu aplikace nebylo nutné zavádět
PHP framework.

Objektově orientovaný návrh, Composer a oddělení
odpovědností jednotlivých tříd poskytují dostatečnou
strukturu pro současný rozsah projektu.

### Vyhledávání pomocí BBOX

WFS požadavek je omezen na malou oblast kolem souřadnic,
na které uživatel kliknul.

Tím se omezuje množství přenášených a zpracovávaných dat.

Protože BBOX může vrátit více kandidátních parcel,
je následně provedena geometrická kontrola.

### Absence databáze a cache

Aplikace neukládá katastrální data lokálně.

Výkonnostní měření ukázalo, že zpracování dat v PHP
je u testované parcely velmi rychlé.

Lokální cache by mohla omezit opakovanou komunikaci
se službou WFS, ale přidala by nutnost řešit platnost
a aktualizaci uložených dat.

Pro současný rozsah aplikace nebyla implementována.

## 6. Výkonnostní opatření

- Vykreslování parcel pomocí WMS mapových dlaždic.
- Načítání detailních dat pouze při výběru parcely.
- Omezení WFS požadavku pomocí BBOX.
- Zobrazení katastrální vrstvy od úrovně přiblížení 16.
- Časové limity při komunikaci s externí službou.
- Rušení zastaralých požadavků na straně prohlížeče.
- Ukončení geometrického vyhledávání po nalezení parcely.

## 7. Bezpečnost a odolnost

- Validace vstupních souřadnic.
- Ověřování SSL certifikátů.
- Zákaz síťového přístupu XML parseru pomocí LIBXML_NONET.
- Kontrola platnosti GML odpovědí.
- Validace souřadnic a uzavření polygonových prstenců.
- Bezpečné vkládání textových hodnot do HTML pomocí
  textContent a createTextNode.
- Oddělení interních chybových zpráv od veřejných
  API odpovědí.

## 8. Omezení architektury

- Závislost na externích službách ČÚZK.
- Absence lokálního úložiště a cache.
- Rušení požadavku v prohlížeči nemusí ukončit již
  probíhající zpracování na PHP serveru.
- Při výběru společné hranice více parcel je vrácena
  první odpovídající parcela.
- Výkonnostní měření nepředstavuje komplexní zátěžový test.