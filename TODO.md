# Roadmap i llista de TODO — NeusiiReads

Full de ruta d'idees, millores i tasques pendents per evolucionar el diari de lectura a la branca `develop`.

---

## Prioritat alta (més valor per al dia a dia)

- [x] **Revisió completa del disseny *responsive* per a mòbil:** barra inferior tipus app nativa en mòbil, capçalera neta, píndoles amb scroll horitzontal, inputs 16px (sense auto-zoom a iOS), targetes/fitxa/còpies sense desbordaments i àrees tàctils còmodes.
- [x] **Simplificar selecció de dates / calendari:** botons ràpids (`Avui`, `Ahir`, `×`), autoompliment automàtic en canviar d'estat (`Llegint` / `Llegit`) i edició directa amb autoguardat a la fitxa del llibre.
- [x] **Autocompletar o suggerir gèneres del llibre:** els gèneres d'Apple Books i Open Library es mapegen automàticament al català en cercar un llibre, i tots els gèneres creats per la usuària apareixen com a botons clicables reutilitzables al formulari.
- [x] **Progrés de lectura en curs (`LLEGINT`) i nombre de capítols:** camp opcional de **capítols totals** (`chapter_count`) en guardar/editar un llibre i a la fitxa tècnica, i seguiment del **progrés mesurat únicament per pàgines** (`current_page / page_count` i %) amb barra discreta a les targetes `Llegint`, autoguardat i botons ràpids `+10` / `+25` a la fitxa (migració `004_afegir_progres_i_capitols`).
- [x] **Suport per a sagues / sèries:** nom de la saga i número de volum (incloent-hi decimals com `#1,5`), autocompletat de sagues existents al formulari, xip i llista de volums de la saga a la fitxa del llibre, filtre per saga (`/?saga=...`) i ordenació per saga i volum a la prestatgeria (migració `005_afegir_sagues`).
- [x] **Repte anual de lectura:** objectiu configurable de llibres per any a SQLite (`reading_goals`), editable en línia des de la prestatgeria i `/estadistiques`, amb barra de progrés i percentatge.
- [x] **Guardar en local les portades externes:** `CoverStorage` descarrega automàticament a `data/uploads/` les portades d'Apple Books, Open Library o URLs enganxades en guardar el llibre (amb protecció anti-SSRF, límit de 8 MB, validació MIME real i *fallback* segur).
- [x] **Pàgina de Cites (`/cites`) i cerca dins les cites:** vista dedicada per repassar totes les cites del diari, cercar per text/llibre/autor, filtrar per llibre, copiar i editar cites en línia (`PUT /api/quotes/{id}`, tant a `/cites` com a la fitxa) i bloc de *cita aleatòria* refrescable (`GET /api/quotes/random`) a la prestatgeria.
- [x] **Estadístiques ampliades (`/estadistiques`):** gràfics 100% offline de llibres i pàgines llegides per mes i per any, gèneres i autors més llegits, nota mitjana, distribució de puntuacions, ritme de lectura (dies mitjans per llibre, llibre més llarg/curt) i formats (`Paper` vs `eBook` vs `Audiollibre`).
- [x] **Recap de lectura (mensual, anual i històric, estil *Wrapped*):** resum visual amb podi dels llibres millor puntuats, collage de portades, gènere i autor estrella, total de pàgines, cita destacada i botó «Imprimir / Desar Recap» amb estils `@media print`.

## Millores de funcionalitat (diari més complet)

- [x] **Llista de desitjos (`Desitjat`):** nou estat destacat en rosa per guardar llibres que vols comprar o demanar, filtrable directament des de la prestatgeria i convertible amb un sol clic a *Per llegir* o *Llegint*.
- [x] **Enllaços on comprar el llibre:** secció discreta a la fitxa del llibre (ressaltada en rosa si està a la Llista de desitjos) amb cerca automàtica per ISBN o títol + autor a TodosTusLibros, Abacus, La Central, Casa del Llibre i Amazon.
- [ ] **Col·leccions o prestatgeries personalitzades:** agrupar llibres en llistes pròpies (ex. *Preferits*, *Sagues*, *Per regalar*, *Club de lectura*).
- [x] **Rerelectures:** taula `reading_sessions` (migració `006_afegir_rerelectures_i_inventari`), botó «Tornar a llegir» per arxivar automàticament la lectura anterior, registre manual de lectures passades i inclusió automàtica al repte anual i a `/estadistiques`.
- [ ] **Importació des de Goodreads / StoryGraph (`.csv`):** facilitar portar una biblioteca existent cap a NeusiiReads.
- [ ] **Exportació bonica d'una fitxa (Markdown / imprimir a PDF):** botó per exportar una fitxa individual de llibre llesta per imprimir o guardar *(el resum anual ja es pot imprimir des del Recap)*.
- [ ] **Exportar Recap i estadístiques com a imatge (`.png`, estil captura/targeta compartible):** a banda del PDF, generar en 1 clic una imatge `.png` nítida (100% offline, format quadrat o vertical tipus *Stories* / captura) del Recap mensual/anual, podi, collage i cita destacada per guardar-la o compartir-la fàcilment.
- [x] **Cercador alternatiu per a llibres en català/castellà:** afegit **Apple Books (`country=ES`)** en paral·lel amb **Open Library** (amb deduplicació i enriquiment automàtic de pàgines/ISBN).

## Experiència d'usuari i disseny

- [x] **Autoguardat discret de ressenyes i notes:** desar automàticament els canvis mentre s'escriu a la fitxa del llibre (amb *debounce* de 900 ms, `keepalive` en tancar/canviar d'app i indicador «Guardant… / Guardat»).
- [x] **Mode lectura nocturna (tema fosc càlid):** paleta sèpia/fosc suau amb variables CSS, botó lluna/sol a la barra superior, detecció inicial sense *flash* blanc i preferència guardada a `localStorage`.
- [x] **Tipografies autoallotjades (100% offline):** `Newsreader` i `DM Sans` (`latin` + `latin-ext` en format `.woff2`) servides en local des de `public/assets/fonts/` i `public/assets/css/fonts.css`, sense dependència de Google Fonts.
- [x] **Vista compacta / llista a la prestatgeria:** interruptor ràpid Graella / Llista a la barra de filtres amb preferència guardada a `localStorage`.
- [x] **Recordatori discret de còpia externa (`.zip`):** avís suau i ajornable (7 dies) a la prestatgeria i a `/copies` quan fa més de 30 dies sense descarregar una còpia externa `.zip`.
- [x] **Selector de paletes i configuració d'aparença:** modal accessible des de la capçalera per triar entre 5 paletes de color (*Turquesa `#27D3F5`*, *Paper i Bosc*, *Lavanda*, *Corall* i *Maragda*) i mode clar/nocturn amb aplicació instantània sense flash.
- [x] **Cerca global ràpida (`Ctrl+K`):** cercador unificat des de qualsevol pàgina per trobar alhora llibres, sagues, cites i ubicacions de casa (`GET /api/search`) amb navegació per teclat.
- [x] **Detecció automàtica de duplicats (`/llibres/nou`):** avís discret en temps real en escriure o importar un llibre si ja existeix el mateix ISBN o títol/autor al diari, a `/casa` o a la paperera (`GET /api/books/duplicates`).
- [x] **Ruleta «Què llegeixo ara?»:** selector aleatori animat des de la prestatgeria i `/casa` (`GET /api/books/roulette`) amb filtres per origen (*Per llegir*, *Pendents a casa*, *Inclou Desitjats*), gènere i extensió, i botó d'1 clic **«Començar ara»**.

## Tècnic, manteniment i qualitat

- [x] **Suport `HEAD` al `Router`:** les peticions `HEAD` sobre rutes `GET` responen `200 OK` sense cos (útil per a *healthchecks* i `curl -I`).
- [ ] **Tests automatitzats:** suite de proves CLI en PHP dins Docker per verificar automàticament Models, API REST, CSRF, migracions i restauració de `.zip` abans de cada release.
- [x] **Eina de neteja i diagnòstic a `/copies`:** mostra l'espai ocupat per `books.db`, `uploads/` i `backups/`, detecta portades òrfenes (respectant la paperera) i permet netejar-les amb un clic (`POST /api/backups/cleanup-orphans`).
- [x] **Ordre de compilació de Tailwind documentat:** afegits `scripts/build-css.ps1`, `scripts/build-css.sh` i instruccions al `README.md`.
- [x] **Sincronitzar branca local `main` i *checklist* de release:** documentat el *checklist* complet de release al `README.md` i branca `main` sincronitzada.
- [x] **Documentar migracions manuals fora de Docker:** documentat `php config/migrate.php` al `README.md`.
- [x] **Consistència d'error `413` a `UploadController::store()`:** comprovació de `CONTENT_LENGTH > 0` quan `$_FILES['cover']` arriba buit per retornar un missatge clar `413` si se supera `post_max_size`.

## Visió a llarg termini (v2.0 / versió pública / comunitat)

- [x] **Biblioteca física / inventari de llibres a casa (`/casa`):** pàgina dedicada separada de la prestatgeria de lectures amb recompte de llibres a casa (llegits, pendents i prestats), ubicació/prestatge, seguiment de préstecs amb botó «Tornat», selector ràpid per marcar llibres ja registrats i gestió directa des del formulari i la fitxa (migració `006_afegir_rerelectures_i_inventari`).
- [ ] **Bloqueig opcional amb PIN/contrasenya per a LAN i Tailscale:** capa lleugera opcional abans del sistema complet d'usuaris (i guia opcional d'HTTPS via Tailscale Serve / *reverse proxy*).
- [ ] **Control de sessions i multiusuari (diferents persones):** registre, inici i tancament de sessió segurs (`password_hash`, cookies `HttpOnly`/`SameSite`, gestió de sessions actives), separació de llibres i cites per `user_id` perquè diverses persones puguin fer servir el mateix servidor amb el seu propi diari, i control de privacitat (privat vs perfil públic).
- [ ] **Comentaris i fòrum de lectura:** permetre que altres lectors comentin ressenyes, comparteixin impressions o debatin sobre un llibre (estil club de lectura / fòrum), amb eines bàsiques de moderació.
- [ ] **Enduriment per a desplegament públic a Internet:** HTTPS, tokens CSRF per sessió, *rate limiting* (antispam/força bruta), separació del panell de `/copies` només per a administradors i avaluació de PostgreSQL/MySQL si la comunitat creix.
