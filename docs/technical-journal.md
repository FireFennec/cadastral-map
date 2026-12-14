# Technický deník – Viagem

## 1. Analýza zadání

Nejprve jsem se seznámil se zadáním a možnostmi získávání katastrálních dat. Zaměřil jsem se především na služby WMS a WFS poskytované ČÚZK a na rozdíly mezi nimi.

## 2. Výběr technologií

Pro backend jsem zvolil čisté objektově orientované PHP bez frameworku, jelikož byl tento přístup preferován v zadání. Vzhledem k rozsahu projektu jsem nepovažoval použití frameworku za nutné.

Pro frontend jsem zvolil JavaScript, Leaflet a Bootstrap 5. Jako podkladovou mapu jsem použil OpenStreetMap.

## 3. Výběr datových zdrojů

Prozkoumal jsem dokumentaci služeb WMS a WFS prostřednictvím požadavků GetCapabilities a následně ověřil jejich funkčnost pomocí konkrétních požadavků.

Rozhodl jsem se kombinovat dvě služby:

- WMS pro vykreslování hranic katastrálních parcel.
- WFS pro získávání atributů a geometrie konkrétních parcel.

Díky tomuto rozdělení není nutné stahovat a zpracovávat geometrii všech zobrazených parcel najednou.

## 4. Návrh architektury

Backend jsem rozdělil do několika tříd s oddělenými odpovědnostmi:

- WfsClient
- GmlParser
- Parcel
- GeometryService
- ParcelService
- ParcelController

Pro automatické načítání tříd jsem použil Composer a standard PSR-4.

HTML, CSS, JavaScript a PHP jsou umístěny v samostatných souborech.

## 5. Implementace mapy

Nejprve byla vytvořena základní interaktivní mapa pomocí Leafletu a OpenStreetMap. Následně byla přidána katastrální vrstva WMS.

Zobrazení parcel je omezeno na vyšší úrovně přiblížení, aby se zbytečně nenačítala katastrální vrstva při vzdáleném pohledu na mapu.

## 6. Získávání a zpracování dat

Pro komunikaci se službou WFS byl vytvořen samostatný klient využívající cURL.

Během implementace nastal problém s ověřováním SSL certifikátu. Ten byl vyřešen konfigurací CA certifikátů v PHP bez vypnutí bezpečnostního ověřování.

Data získaná ze služby WFS jsou ve formátu GML. Pro jejich zpracování byly použity DOMDocument a DOMXPath.

## 7. Geometrie parcel

Samotný WFS požadavek s parametrem BBOX nemusí vrátit pouze parcelu, na kterou uživatel kliknul.

Proto bylo nutné implementovat geometrický algoritmus, který určí, zda vybraný bod skutečně leží uvnitř konkrétní parcely.

Pro tento účel byl použit algoritmus Ray Casting, doplněný o podporu vnitřních otvorů polygonů a bodů ležících na hranicích.

## 8. Propojení frontendu a backendu

Bylo vytvořeno vlastní PHP API, které přijímá zeměpisné souřadnice a vrací informace o nalezené parcele ve formátu JSON.

Frontend následně zobrazí informace o parcele a zvýrazní její geometrii.

Pro zlepšení uživatelského komfortu byl přidán indikátor načítání, zpracování chybových stavů a rušení zastaralých požadavků pomocí AbortController.

## 9. Testování

Pro automatizované testování byl použit PHPUnit.

Výsledkem je 25 úspěšných testů a 62 assertions.

Manuálně byla ověřena funkčnost aplikace v pěti lokalitách okresu Jičín:

- Jičín
- Hořice
- Nová Paka
- Sobotka
- Kopidlno

Kompatibilita s prohlížečem Firefox nebyla manuálně ověřena.

## 10. Měření výkonu

Bylo provedeno měření celkové odezvy API a následně samostatné měření jednotlivých komponent backendu.

Při dvou sériích výkonnostních testů bylo úspěšně dokončeno všech 20 požadavků. Z toho 19 požadavků bylo dokončeno za méně než 100 ms.

Jeden požadavek na externí službu WFS trval přibližně 1,5 sekundy.

Měření ukázalo, že největší část času zabírá komunikace s externí službou, zatímco samotné zpracování GML a geometrické výpočty u testované parcely trvaly méně než jednu milisekundu.

Vzhledem k naměřeným výsledkům nebyla implementována lokální cache ani databáze.

## 11. Zajímavá zjištění během vývoje

- Nejzajímavější částí projektu pro mě byla první zkušenost s vývojem aplikace využívající interaktivní mapu.
- Během vývoje jsem se seznamoval s fungováním katastru nemovitostí, geografickými daty a principem vykreslování jednotlivých mapových vrstev.
- Jelikož se pro mě jednalo o novou oblast, musel jsem věnovat značnou část času studiu dokumentace, získávání informací a pochopení jednotlivých technických principů. Při tomto procesu jsem ve velké míře využíval také AI jako pomocný vzdělávací nástroj.
- Celkově pro mě byl tento projekt přínosnou zkušeností, díky které jsem si rozšířil znalosti a vyzkoušel práci s technologiemi, se kterými jsem se dříve nesetkal.

## 12. Možnosti dalšího rozvoje

S větším množstvím času by bylo možné implementovat:

- Vyhledávání podle parcelního čísla.
- Vyhledávání podle obce nebo katastrálního území.
- Zobrazení hranic okresu Jičín.
- Lokální cache pro opakované požadavky.
- Rozsáhlejší výkonnostní a integrační testování.
- Automatizované testování uživatelského rozhraní.
- Uživatelské rozhraní s osobními profily, ve kterých by si uživatelé mohli ukládat vybrané parcely a přidávat k nim vlastní poznámky.

## 13. Využití AI

Během vývoje byl využíván ChatGPT jako pomocný nástroj při návrhu architektury, implementaci, vysvětlování technických principů, řešení problémů a testování aplikace.