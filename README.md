# PawRescue

Platformë digjitale për shpërndarjen e ushqimit për qentë në strehimore.

Projekt për lëndën **Dizajni i Sistemit të Softuerit**, Kolegji UBT, 2026.

## Dokumentet

- [Modeli konceptual](docs/modeliKonceptual.pdf) (burimi: `docs/Modeli_Konceptual.puml`)
- [SAD: Dokumenti i arkitekturës së softuerit](docs/sadDocument.pdf)
- [DDD: Dokumenti i dizajnit të detajuar](docs/DDD-document.pdf)

Renditja e punës: modeli konceptual → SAD → DDD → kodi.

## Anëtarët dhe tabela e përgjegjësive

| Anëtari | Llogaria GitHub | Moduli | Paketat dhe klasat |
|---|---|---|---|
| Altina Rramanaj | `Altina17` | **A: Inventari dhe Dhurimet** | `presentation/inventari`: `InventarController`<br>`business/inventari`: `InventarService`, `InventarServiceInterface`, `DhurimService`, `DonatorFactory`, `NjoftimStokuObserver`<br>`data/inventari`: `StokRepository`, `DhurimRepository`, `Ushqim`, `Stok`, `Donator`, `DonatorIndividual`, `DonatorKompani`, `Dhurim` |
| Anita Fetahu | `anita065` | **B: Kërkesat dhe Shpërndarja** | `presentation/shperndarje`: `ShperndarjeController`<br>`business/shperndarje`: `ShperndarjeService`, `ShperndarjeServiceInterface`, `RacionCalculator`, `RacionStrategy`, `RacionSipasPeshes`, `RacionKushteTeVecanta`<br>`data/shperndarje`: `StrehimoreRepository`, `KerkeseRepository`, `DergeseRepository`, `Strehimore`, `Qen`, `Kerkese`, `ArtikullKerkese`, `Dergese`, `Vullnetar` |
| Të dy | | Puna e përbashkët | `common/` (`Config`, `Database`, `Auth`, përjashtimet), `config/`, `src/bootstrap.php`, `public/index.php`, `tests/`, `bin/demo.php` |

## Stili arkitekturor

Stili **Layered Architecture** (shtresor): `presentation → business → data`, plus `common` për pjesët e përbashkëta. Një shtresë thërret vetëm shtresën poshtë saj. Çdo modul kalon nëpër të tria shtresat.

Modulet komunikojnë vetëm përmes ndërfaqeve:

- **B përdor A** (`InventarServiceInterface`): kontrollon dhe zbret stokun kur krijon një dërgesë.
- **A përdor B** (`ShperndarjeServiceInterface`): pas një dhurimi merr kërkesat e hapura dhe sugjeron cilat mund të plotësohen.

## Design patterns

- **Observer** (moduli A): `InventarService` njofton `NjoftimStokuObserver` kur stoku bie nën prag.
- **Factory** (moduli A): `DonatorFactory` krijon `DonatorIndividual` ose `DonatorKompani`.
- **Strategy** (moduli B): `RacionCalculator` zgjedh `RacionSipasPeshes` ose `RacionKushteTeVecanta`.

## Struktura

```
docs/       modeli konceptual, SAD, DDD
config/     config.php (lidhja me bazën, tokeni)
public/     index.php (pika hyrëse e API-së)
src/
  presentation/  inventari/  shperndarje/
  business/      inventari/  shperndarje/
  data/          inventari/  shperndarje/
  common/
  bootstrap.php
tests/      arkitektura.php, smoke.php
bin/        demo.php
```

## Si ta ekzekutoni (PHP 8.1+)

```bash
composer install
php tests/arkitektura.php          # rregulli i shtresave dhe numri i moduleve
php tests/smoke.php                # testet funksionale
php bin/demo.php                   # skenari i plotë në terminal
php -S localhost:8000 -t public    # API-ja
```

Çdo kërkesë te API-ja kërkon header-in `X-Api-Token` (vlera te `config/config.php`). Shembull:

```bash
curl -H "X-Api-Token: ndrysho-kete-token" http://localhost:8000/kerkesa/te-hapura
```

| Metoda | Rruga | Moduli |
|---|---|---|
| POST | `/ushqime` | A |
| POST | `/dhurime` | A |
| GET | `/stok/{id}` | A |
| POST | `/strehimore` | B |
| POST | `/qen` | B |
| GET | `/qen/{id}/racion` | B |
| POST | `/kerkesa` | B |
| GET | `/kerkesa/te-hapura` | B |
| POST | `/dergese` | B |
| POST | `/dergese/{id}/status` | B |
