# Viagem – Katastrální mapa

Interaktivní webová aplikace pro zobrazování katastrálních parcel
v okrese Jičín, vytvořená jako technické zadání pro společnost
Viagem a.s.

## Funkcionalita

- Interaktivní mapa s podkladovou vrstvou OpenStreetMap.
- Zobrazení hranic katastrálních parcel prostřednictvím ČÚZK WMS.
- Výběr parcely kliknutím do mapy.
- Získávání aktuálních informací o parcelách prostřednictvím ČÚZK WFS.
- Zvýraznění geometrie vybrané parcely.
- Podpora polygonů s vnitřními otvory a více polygonovými částmi.
- Indikátor načítání a zpracování chybových stavů.
- Rušení zastaralých požadavků na straně klienta.
- Tlačítko pro návrat na výchozí pozici v Jičíně.

## Požadavky

- PHP 8.4 nebo vyšší
- Composer
- PHP rozšíření: cURL, DOM, libxml, JSON
- Připojení k internetu
- Moderní webový prohlížeč

## Instalace

Naklonování repozitáře a instalace závislostí:

```bash
git clone https://github.com/FireFennec/cadastral-map.git
cd cadastral-map
composer install
```

Pro naklonování soukromého repozitáře je nutné mít přidělený přístup.
Pokud byl projekt poskytnut jako ZIP archiv, stačí jej rozbalit
a spustit příkaz `composer install` v kořenovém adresáři projektu.

## Spuštění aplikace

Spuštění vestavěného vývojového PHP serveru:

```bash
php -S localhost:8001 -t public
```

Aplikace bude dostupná na adrese:

http://localhost:8001

## Použité technologie

### Backend

- PHP (objektově orientované programování bez frameworku)
- Composer (PSR-4 autoloading)
- cURL
- DOMDocument a DOMXPath
- PHPUnit

### Frontend

- HTML5
- CSS3
- Vanilla JavaScript
- Leaflet 1.9.4
- Bootstrap 5.3.3

### Datové zdroje

- OpenStreetMap
- ČÚZK INSPIRE WMS
- ČÚZK INSPIRE WFS

## Struktura projektu

```text
public/
    api/
    assets/
        css/
        js/
    index.php

src/
    Client/
    Controller/
    Model/
    Parser/
    Service/

templates/
tests/
    Fixtures/
    Integration/
    Unit/

docs/
```

## Architektura

Aplikace využívá jednoduchou objektově orientovanou architekturu
s oddělenými odpovědnostmi jednotlivých tříd.

- WfsClient – komunikace s externí službou WFS.
- GmlParser – zpracování GML odpovědí a jejich převod na objekty parcel.
- Parcel – datový model reprezentující katastrální parcelu.
- GeometryService – geometrické výpočty a určení, zda bod leží
  uvnitř parcely.
- ParcelService – koordinace vyhledávání parcely podle souřadnic.
- ParcelController – validace vstupních parametrů a vytváření
  JSON odpovědí.

Frontend využívá službu WMS pro zobrazování hranic katastrálních
parcel. Detailní informace o vybrané parcele získává prostřednictvím
vlastního PHP API, které komunikuje se službou WFS.

Aplikace nevyžaduje databázi ani PHP framework.

## API

### Získání parcely podle souřadnic

```http
GET /api/parcel.php?lat=50.4370&lon=15.3510
```

API vrací informace o parcele a její polygonovou geometrii
ve formátu JSON.

### HTTP stavové kódy

| Kód | Popis |
|-----|-------|
| 200 | Parcela byla úspěšně nalezena |
| 400 | Neplatné vstupní souřadnice |
| 404 | Parcela nebyla nalezena |
| 502 | Nepodařilo se získat nebo zpracovat externí data |

## Automatizované testování

Spuštění testů pomocí PHPUnit:

```bash
vendor/bin/phpunit
```

### Výsledky testování

- 25 úspěšných testů
- 62 kontrolních tvrzení (assertions)

Automatizované testy pokrývají:

- Sestavování WFS požadavků.
- Zpracování GML dokumentů.
- Validaci souřadnic polygonů.
- Geometrické výpočty.
- Podporu vnitřních otvorů polygonů.
- Zpracování bodů na hranicích polygonů.
- Vyhledávání parcel podle souřadnic.
- Zpracování neplatných GML odpovědí.

## Měření výkonu

Spuštění výkonnostního testu:

```bash
php tests/performance_test.php
```

Byla provedena dvě měření, každé obsahující deset požadavků.

### Výsledky měření

| Metrika | Výsledek |
|---------|----------|
| Celkový počet požadavků | 20 |
| Úspěšné požadavky | 20/20 |
| Požadavky dokončené pod 100 ms | 19/20 (95 %) |
| Běžná doba zpracování | Přibližně 64–85 ms |
| Nejpomalejší požadavek | Přibližně 1,5 sekundy |
| Zpracování GML a geometrie | Méně než 1 ms |

Měření ukázalo, že hlavním faktorem ovlivňujícím rychlost
získávání informací o parcele je komunikace s externí službou WFS,
nikoliv samotné zpracování dat v PHP.

Na základě těchto výsledků nebyla implementována databáze
ani lokální cache.

Měření bylo provedeno opakovanými požadavky na jednu konkrétní
parcelu. Nejedná se o komplexní zátěžový test aplikace.

## Geografické pokrytí

Aplikace využívá aktuální katastrální data poskytovaná ČÚZK.

Manuální testování proběhlo v následujících lokalitách okresu Jičín:

- Jičín
- Hořice
- Nová Paka
- Sobotka
- Kopidlno

Ve všech uvedených lokalitách bylo úspěšně ověřeno zobrazování
a vybírání katastrálních parcel.

Aplikace není technicky omezena pouze na okres Jičín a umožňuje
zobrazovat parcely také v dalších oblastech pokrytých službami ČÚZK.

## Známá omezení

- Aplikace vyžaduje aktivní připojení k internetu.
- Rychlost a dostupnost dat závisí na externích službách WMS a WFS.
- Katastrální parcely se zobrazují od úrovně přiblížení 16.
- Aplikace nevyužívá lokální cache ani databázové úložiště.
- Geografické pokrytí není omezeno pouze na okres Jičín.
- Pokud vybraný bod leží na společné hranici více parcel,
  je vrácena první odpovídající parcela.
- Nebylo provedeno vyčerpávající testování všech parcel okresu Jičín.
- Aplikace byla manuálně testována v prohlížeči Google Chrome.
  Kompatibilita s Mozilla Firefox nebyla prakticky ověřena.

## Řešení problémů

### Chyba SSL certifikátu

Pokud PHP cURL nedokáže ověřit SSL certifikát externí služby,
je potřeba nakonfigurovat platný balíček CA certifikátů.

Balíček certifikátů lze stáhnout z:

https://curl.se/docs/caextract.html

V konfiguračním souboru php.ini je následně potřeba nastavit:

```ini
curl.cainfo = "/path/to/cacert.pem"
openssl.cafile = "/path/to/cacert.pem"
```

Uvedenou cestu je nutné nahradit skutečnou cestou
k souboru s certifikáty.

Po změně konfigurace je potřeba restartovat PHP server.

Ověřování SSL certifikátů by nemělo být vypínáno.

## Další dokumentace

- [Technický deník](docs/technical-journal.md)
- [Architektura aplikace a technická rozhodnutí](docs/architecture.md)

## Stav projektu

Implementace aplikace a automatizované testování byly dokončeny.

Projekt byl vytvořen jako technické zadání pro společnost
Viagem a.s.