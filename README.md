# NeusiiReads

Aplicació web personal de *book journal* per portar un diari de lectura digital inspirat en un quadern en paper. Està construïda amb **PHP 8.3 pur seguint el patró MVC**, **PDO + SQLite**, **Tailwind CSS** i **JavaScript vanilla (ES6+)**, preparada per executar-se en local amb Docker al port **2626**.

## Requisits previs

- Tenir instal·lat **Docker Desktop** (obert i en execució).
- Tenir **Git** instal·lat per poder actualitzar l'aplicació amb `git pull`.

## Com arrencar-ho per primer cop

### Opció ràpida (un sol clic)
- **Windows:** fes doble clic a `obrir-journal.bat`.
- **Mac:** la primera vegada dona permisos d'execució amb `chmod +x obrir-journal.command` des del Terminal i després fes doble clic a `obrir-journal.command`.

L'script farà automàticament:
1. `git pull` per descarregar novetats.
2. `docker compose up -d --build` per construir i arrencar el contenidor (incloent-hi les migracions i còpies automàtiques).
3. Obrirà el navegador a **http://localhost:2626**.

### Opció manual (des de la terminal)
```bash
git pull
docker compose up -d --build
```
Després obre **http://localhost:2626** al navegador.

## Accés des de la LAN de casa (i Tailscale)

Per defecte, `docker-compose.yml` escolta a `0.0.0.0:2626` (configurable copiant `.env.example` a `.env` amb `APP_BIND_IP` i `APP_PORT`), de manera que pots deixar el PC amb Docker encès i obrir NeusiiReads des del mòbil, tauleta o qualsevol altre ordinador connectat a la mateixa Wi-Fi de casa:

1. **Esbrina la IP local del PC Windows:** obre PowerShell i executa `ipconfig` (busca `Dirección IPv4` a l'adaptador Wi-Fi o Ethernet, per exemple `192.168.1.50`).
2. **Obre el port TCP `2626` al Firewall de Windows (només en xarxa Privada):** executa PowerShell **com a Administrador** i crea la regla:
   ```powershell
   New-NetFirewallRule -DisplayName "NeusiiReads (LAN 2626)" -Direction Inbound -Protocol TCP -LocalPort 2626 -Profile Private -Action Allow
   ```
   *(Assegura't que la Wi-Fi/Ethernet de casa estigui marcada com a **Xarxa privada** a Configuració de Windows → Xarxa i Internet; així la regla no s'aplicarà mai en Wi-Fis públiques).*
3. **Accedeix des d'un altre dispositiu de casa:** obre `http://<IP-LAN-DEL-PC>:2626` al navegador (ex. `http://192.168.1.50:2626`).
4. **Opcional — Accés remot amb Tailscale:** si tens Tailscale actiu al PC i al mòbil, podràs entrar també via `http://<IP-TAILSCALE>:2626` (sense obrir ports al router). Si vols limitar l'accés *només* a Tailscale, defineix `APP_BIND_IP=<IP-TAILSCALE>` dins `.env`.

> **Nota de seguretat:** NeusiiReads encara no té inici de sessió ni autenticació d'usuaris. **No obris ni redirigeixis mai el port `2626` al router cap a Internet.** Fes-lo servir únicament dins la xarxa domèstica de confiança (o a través d'una VPN privada com Tailscale). Si fas servir l'aplicació en un portàtil a Wi-Fis públiques, crea un fitxer `.env` amb `APP_BIND_IP=127.0.0.1` i torna a executar `docker compose up -d`.

## Protecció de dades i còpies de seguretat

Totes les dades personals viuen dins `./data/` (ignorada per Git i fora del `DocumentRoot` d'Apache):
- `data/books.db`: base de dades SQLite en mode WAL.
- `data/uploads/`: portades pujades manualment.
- `data/backups/`: còpies automàtiques consistents (`VACUUM INTO`) creades cada dia i abans de cada migració.

Des de la pestanya **Còpies** (`/copies`) de la pròpia aplicació es pot:
- **Descarregar una còpia completa (`.zip`)** amb un sol clic (inclou `books.db`, totes les portades i un `diari_lectura.json` llegible per sempre) per guardar-la a Google Drive, iCloud o un USB.
- **Restaurar** una còpia `.zip`, `.db` o qualsevol instantània local (creant sempre una còpia d'emergència prèvia abans de restaurar).
- **Recuperar llibres de la Paperera** si se n'ha eliminat algun per error.

## Arquitectura MVC del projecte

- `public/`: única carpeta exposada per Apache (`DocumentRoot`), amb el **Front Controller** (`public/index.php`) i `public/assets/` (incloent-hi `tailwind.css` compilat i tipografies offline a `public/assets/fonts/`).
- `app/Core/`: nucli MVC (`Database.php`, `Router.php`, `Controller.php`).
- `app/Models/`: accés a dades PDO i serveis (`Book.php`, `Quote.php`, `ReadingGoal.php`, `StatsService.php`, `CoverStorage.php`, `BackupService.php`).
- `app/Controllers/`: controladors HTML, API REST, cerca externa, estadístiques, portades i còpies (`BookController.php`, `StatsController.php`, `ApiBookController.php`, `ApiBookSearchController.php`, `ApiGoalController.php`, `ApiQuoteController.php`, `UploadController.php`, `BackupController.php`).
- `app/Views/`: plantilles HTML5 amb escapat XSS `e()` (`layouts/`, `partials/`, `books/`, `stats/`, `backups/`).
- `config/`: migracions automàtiques amb còpia prèvia (`migrate.php`) i funcions auxiliars (`helpers.php`).
- `scripts/`: scripts auxiliars de manteniment (`build-css.ps1` / `build-css.sh`).

## Desenvolupament i manteniment

### Recompilar Tailwind CSS (sense instal·lar Node)
Sempre que afegeixis classes noves de Tailwind a `app/Views/` o `public/assets/js/`, recompila `public/assets/css/tailwind.css`:
- **Windows (PowerShell):** `.\scripts\build-css.ps1`
- **Mac / Linux:** `./scripts/build-css.sh`

### Migracions manuals fora de Docker
Dins Docker, `entrypoint.sh` executa automàticament les migracions (amb còpia prèvia `premigracio_*.db`) en cada arrencada. En canvi, `public/index.php` només crida `runMigrations()` si encara no existeix `data/books.db`. Si proves una migració nova **fora de Docker** contra una base de dades existent, executa manualment:
```bash
php config/migrate.php
```

## Flux de branques Git i *checklist* de release

- **`main` (producció / versió estable):** és l'única branca d'on descarreguen les actualitzacions els scripts `obrir-journal.bat` i `obrir-journal.command` (`git pull --ff-only origin main`). Només s'hi pugen versions provades.
- **`develop` (desenvolupament):** branca de treball habitual per fer proves, millores i noves funcionalitats sense afectar mai la versió que fa servir la usuària.

### Checklist abans de publicar una versió nova (`develop` → `main`)
1. Si s'han afegit classes Tailwind noves, recompilar `public/assets/css/tailwind.css` (`.\scripts\build-css.ps1`).
2. Reconstruir el contenidor (`docker compose up -d --build`) i verificar als logs que les migracions s'han aplicat sense errors.
3. Passar comprovació de sintaxi PHP (`docker exec neusiireads sh -c "find app config public -name '*.php' -exec php -l {} +"`) i provar les rutes principals.
4. Sincronitzar `main`, fer el merge, etiquetar i pujar:
```bash
git checkout main
git pull --ff-only origin main
git merge develop
git tag -a vX.Y.Z -m "vX.Y.Z"
git push origin main --tags
git checkout develop
```
Després, quan la usuària obri `obrir-journal.bat` (o `.command`), rebrà l'actualització automàticament amb còpia de seguretat prèvia i migracions.
