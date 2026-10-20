# sito_idealogy

Sito pubblico di Idealogy (idealogy.it).

## Struttura

| File | Cosa contiene |
|---|---|
| `index.html` | Home page |
| `contatti/index.html` | Pagina Contatti |
| `assets/sito.css` | Parti comuni a tutte le pagine: colori, testo, barra in alto, menù, menù a cassetto, modulo, pulsanti, piede |
| `assets/sito.js` | Comportamenti comuni: menù Servizi, menù a cassetto, modulo «Scrivi», invio dei moduli, tasto Esc |
| `invia.php` | Invio dei moduli di contatto per e-mail |

Ogni pagina ha nel proprio `<style>` solo le sue parti. Il menù è scritto in ogni pagina e va tenuto **uguale ovunque** (vedi `CLAUDE.md`). Le voci senza una pagina nel sito (Servizi, Chi siamo, Assistenza, Privacy, Cookie) portano ancora alle pagine di www.idealogy.it.

## Provarlo in locale

Nella cartella del sito: `php -S localhost:8000`, poi apri http://localhost:8000. Così funzionano anche i link tra le pagine e `invia.php` (per l'invio vero serve un server di posta).

## Invio dei moduli (`invia.php`)

- Il modulo «Scrivi» della home e quello della pagina Contatti mandano un'e-mail a **info@idealogy.it** con `mail()` di PHP (PHP 7.4 o 8.x).
- In cima al file: `DESTINATARIO`, `MITTENTE` (deve essere un indirizzo del dominio, oggi `sito@idealogy.it`: **da creare o cambiare**) e `PARAMETRI_MAIL` (se l'hosting dà errore con `-f`, metti `''`).
- Controlli: nome, e-mail valida, messaggio e consenso privacy obbligatori; lunghezze massime; niente a capo nei campi su una riga; un campo nascosto ferma i programmi di spam.
- Non salva niente sul server: i dati vanno solo nell'e-mail.
- Dalla home, «Richiedi una demo» apre Contatti con l'argomento già scelto (`?demo=pbx` o `?demo=logos`).

## Home page

`index.html` è la home page, fatta dal design «Idealogy – Home Page»: https://claude.ai/code/artifact/ad13fb38-3a62-47dc-ac1d-52ceb8bf6f9b

- Grafica del sito: blu notte, giallo, Poppins da 300 a 800 (da Google Fonts), animazioni.
- Si apre direttamente nel browser, senza altri file.
- Anteprima pubblicata (privata, con home e Contatti): https://claude.ai/artifact/VgBBtikNTuH4RBEyNbHyTw. Lì i moduli non mandano niente.
- Contiene: barra dei contatti, menù (con «Servizi» a tendina; sotto i 1.100 px menù a cassetto), tre scene che scorrono da sole ogni 8 secondi (fibra, centralino, IA), nastro dei servizi, numeri, servizi, per chi lavoriamo, profili, Idealogylogòs, verifica della copertura, chi siamo, piede.
- Le scene si fermano con il pulsante pausa o tenendo il mouse sopra. Con «Riduci movimento» attivo nel sistema le animazioni si fermano e le scene non scorrono.
- Esc chiude il modulo «Scrivi» e i menù aperti.
- Provata da 320 a 1920 px: le griglie passano da 4 (servizi: 3) a 2 a 1 colonna, così le righe sono sempre piene.

## Prima di pubblicare il sito

- Creare la casella `sito@idealogy.it` (o cambiare `MITTENTE` in `invia.php`) e fare una prova d'invio sul server.
- «Verifica gratis» apre https://www.idealogy.it/verifica-copertura/ con indirizzo e comune: quella pagina deve esistere.
- Link, numeri e dati aziendali (1000+ clienti, profili, contatti, P.IVA) sono quelli del design: da ricontrollare.
