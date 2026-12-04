# Roadmap i llista de TODO — NeusiiReads

Full de ruta d'idees, millores i tasques pendents per evolucionar el diari de lectura a la branca `develop`.

---

## Prioritat alta (més valor per al dia a dia)

- [ ] **Revisió completa del disseny *responsive* per a mòbil:** arreglar la barra de navegació superior (evitar que els botons s'apretin o desbordin en pantalles petites), adaptar formularis, píndoles de filtre, fitxa del llibre, noms de fitxers a `/copies` i mides tàctils (estrelles, botons i inputs) perquè al mòbil es vegi i s'usi com una app nativa.
- [ ] **Simplificar selecció de dates / calendari:** botons ràpids (`Avui`, `Ahir`), assignació automàtica en canviar d'estat (`Llegint` / `Llegit`) i selector ràpid Dia/Mes/Any per a llibres antics.
- [x] **Autocompletar o suggerir gèneres del llibre:** els gèneres d'Apple Books i Open Library es mapegen automàticament al català en cercar un llibre, i tots els gèneres creats per la usuària apareixen com a botons clicables reutilitzables al formulari.
- [ ] **Progrés de lectura en curs (`LLEGINT`):** camp de pàgina actual (o percentatge) amb una barra de progrés discreta a la targeta i a la fitxa del llibre.
- [ ] **Repte anual de lectura:** definir un objectiu de llibres per any (ex. 20 llibres) amb progrés visible a la capçalera de la prestatgeria.
- [ ] **Guardar en local les portades d'Open Library:** opció (o comportament automàtic) de descarregar la portada a `data/uploads/` en guardar el llibre, perquè funcioni 100% offline i no depengui d'URLs externes.
- [ ] **Pàgina de Cites (`/cites`) i cerca dins les cites:** vista dedicada per repassar totes les cites del diari, filtrar per llibre/text, editar cites existents i mostrar una *cita aleatòria* a la prestatgeria.
- [ ] **Estadístiques ampliades (`/estadistiques`):** gràfics de llibres i pàgines llegides per mes i per any, gèneres i autors més llegits, nota mitjana, distribució de puntuacions, ritme de lectura (dies mitjans per llibre, llibre més llarg/curt) i formats (`Paper` vs `eBook` vs `Audiollibre`).
- [ ] **Recap de lectura (mensual i anual, estil *Wrapped*):** resum visual bonic de l'any o del mes amb el podi dels llibres millor puntuats, collage de portades llegides, gènere estrella, total de pàgines, cita destacada i opció de desar/compartir com a imatge o imprimir.

## Millores de funcionalitat (diari més complet)

- [x] **Llista de desitjos (`Desitjat`):** nou estat destacat en rosa per guardar llibres que vols comprar o demanar, filtrable directament des de la prestatgeria i convertible amb un sol clic a *Per llegir* o *Llegint*.
- [ ] **Enllaços on comprar el llibre:** secció discreta a la fitxa del llibre (especialment útil per a llibres «Per llegir» o recomanacions) amb enllaços automàtics per ISBN o títol + autor cap a diverses llibreries (ex. TodosTusLibros / llibreries independents, Abacus, La Central, Casa del Llibre, Amazon, etc.).
- [ ] **Col·leccions o prestatgeries personalitzades:** agrupar llibres en llistes pròpies (ex. *Preferits*, *Sagues*, *Per regalar*, *Club de lectura*).
- [ ] **Suport per a sagues / sèries:** nom de la saga i número de volum (ex. *L'arxiu de les tempestes #1*) per ordenar i agrupar fàcilment.
- [ ] **Rerelectures:** poder registrar més d'una lectura (dates d'inici/fi) per a un mateix llibre sense perdre l'historial anterior.
- [ ] **Importació des de Goodreads / StoryGraph (`.csv`):** facilitar portar una biblioteca existent cap a NeusiiReads.
- [ ] **Exportació bonica (Markdown / imprimir a PDF):** botó per exportar una fitxa o el resum anual (*Resum de l'any*) llest per imprimir o guardar.
- [x] **Cercador alternatiu per a llibres en català/castellà:** afegit **Apple Books (`country=ES`)** en paral·lel amb **Open Library** (amb deduplicació i enriquiment automàtic de pàgines/ISBN).

## Experiència d'usuari i disseny

- [x] **Autoguardat discret de ressenyes i notes:** desar automàticament els canvis mentre s'escriu a la fitxa del llibre (amb *debounce* de 900 ms, `keepalive` en tancar/canviar d'app i indicador «Guardant… / Guardat»).
- [x] **Mode lectura nocturna (tema fosc càlid):** paleta sèpia/fosc suau amb variables CSS, botó lluna/sol a la barra superior, detecció inicial sense *flash* blanc i preferència guardada a `localStorage`.
- [ ] **Tipografies autoallotjades (100% offline):** incloure `Newsreader` i `DM Sans` en local (`public/assets/fonts/`) per no dependre tampoc de Google Fonts sense connexió.
- [ ] **Vista compacta / llista a la prestatgeria:** interruptor entre graella de portades i vista de taula/llista per a biblioteques grans.
- [ ] **Recordatori discret de còpia externa (`.zip`):** avís suau quan faci més de 30 dies que no es descarrega una còpia al núvol o USB.

## Tècnic, manteniment i qualitat

- [ ] **Suport `HEAD` al `Router`:** fer que les peticions `HEAD` sobre rutes `GET` responguin `200 OK` (útil per a *healthchecks* i `curl -I`).
- [ ] **Tests automatitzats:** suite de proves CLI en PHP dins Docker per verificar automàticament Models, API REST, CSRF, migracions i restauració de `.zip` abans de cada release.
- [ ] **Eina de neteja i diagnòstic a `/copies`:** mostrar l'espai ocupat per `books.db`, `uploads/` i `backups/`, i botó per netejar portades òrfenes si n'hi hagués.
- [ ] **Ordre de compilació de Tailwind documentat:** script curt per recompilar `public/assets/css/tailwind.css` via Docker sempre que s'afegeixin classes Tailwind noves a `app/Views/` o `public/assets/js/`.
- [ ] **Sincronitzar branca local `main` i *checklist* de release:** actualitzar la branca local `main` amb `origin/main` (`git checkout main && git pull --ff-only origin main && git checkout develop`) i recordar verificar la compilació de Tailwind i les migracions abans de cada nou tag.
- [ ] **Documentar migracions manuals fora de Docker:** recordar que com que `public/index.php` només executa `runMigrations()` si falta `books.db`, en provar una migració nova fora de Docker amb una BD existent cal llançar `php config/migrate.php` manualment.
- [ ] **Consistència d'error `413` a `UploadController::store()`:** afegir la comprovació de `CONTENT_LENGTH > 0` quan `$_FILES['cover']` arriba buit (igual que a `BackupController::restoreUpload()`) per retornar un missatge clar si se supera `post_max_size`.

## Visió a llarg termini (versió pública / comunitat)

- [ ] **Bloqueig opcional amb PIN/contrasenya per a LAN i Tailscale:** capa lleugera opcional abans del sistema complet d'usuaris (i guia opcional d'HTTPS via Tailscale Serve / *reverse proxy*).
- [ ] **Control de sessions i multiusuari (diferents persones):** registre, inici i tancament de sessió segurs (`password_hash`, cookies `HttpOnly`/`SameSite`, gestió de sessions actives), separació de llibres i cites per `user_id` perquè diverses persones puguin fer servir el mateix servidor amb el seu propi diari, i control de privacitat (privat vs perfil públic).
- [ ] **Comentaris i fòrum de lectura:** permetre que altres lectors comentin ressenyes, comparteixin impressions o debatin sobre un llibre (estil club de lectura / fòrum), amb eines bàsiques de moderació.
- [ ] **Enduriment per a desplegament públic a Internet:** HTTPS, tokens CSRF per sessió, *rate limiting* (antispam/força bruta), separació del panell de `/copies` només per a administradors i avaluació de PostgreSQL/MySQL si la comunitat creix.
