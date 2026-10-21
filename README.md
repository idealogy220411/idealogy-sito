# sito_idealogy

Sito pubblico di Idealogy (idealogy.it).

## Struttura

| File | Cosa contiene |
|---|---|
| `index.html` | Home page |
| `contatti/index.html` | Pagina Contatti |
| `connettivita-fibra/index.html` | Servizio Connettività in fibra: tecnologie (FTTH, FTTC, FTTO, GBE) con tabella di confronto, sempre inclusi, profili, come si parte |
| `assistenza/index.html` | Pagina Assistenza: controlli veloci, download e guide, domande frequenti, richiesta di assistenza |
| `assets/sito.css` | Parti comuni a tutte le pagine: colori, testo, barra in alto, menù, menù a cassetto, modulo, pulsanti, piede |
| `assets/sito.js` | Comportamenti comuni: menù Servizi, menù a cassetto, modulo «Scrivi», invio dei moduli, tasto Esc |
| `invia.php` | Invio dei moduli per e-mail |
| `strumenti/aggiorna-menu.py` | Copia menù e piede della home in tutte le altre pagine |

Ogni pagina ha nel proprio `<style>` solo le sue parti. Il menù è scritto in ogni pagina e va tenuto **uguale ovunque**: si modifica solo nella home (`index.html`) e poi si lancia `python3 strumenti/aggiorna-menu.py`, che lo copia in tutte le pagine con i percorsi giusti e la voce attiva evidenziata (per le pagine dei servizi: «Servizi» e la voce nella tendina). Le voci senza una pagina nel sito (gli altri Servizi, Chi siamo, Privacy, Cookie) portano ancora alle pagine di www.idealogy.it.

Una pagina nuova è una cartella con un `index.html` (si parte da una copia di `contatti/index.html`); dopo averla creata e aggiunta al menù della home, si lancia lo strumento.

## Provarlo in locale

Nella cartella del sito: `php -S localhost:8000`, poi apri http://localhost:8000. Così funzionano anche i link tra le pagine e `invia.php` (per l'invio vero serve un server di posta).

## Invio dei moduli (`invia.php`)

- I moduli («Scrivi» della home, Contatti, Assistenza) mandano un'e-mail con `mail()` di PHP (PHP 7.4 o 8.x): le richieste con argomento «Assistenza tecnica» vanno ad **assistenza@idealogy.it** (con servizio e gravità nell'oggetto), tutte le altre a **info@idealogy.it**.
- In cima al file: `DESTINATARIO`, `DESTINATARIO_ASSISTENZA`, `MITTENTE` (deve essere un indirizzo del dominio, oggi `sito@idealogy.it`: **da creare o cambiare**) e `PARAMETRI_MAIL` (se l'hosting dà errore con `-f`, metti `''`).
- Controlli: nome, e-mail valida, messaggio e consenso privacy obbligatori; lunghezze massime; niente a capo nei campi su una riga; un campo nascosto ferma i programmi di spam.
- Non salva niente sul server: i dati vanno solo nell'e-mail.
- Dalla home, «Richiedi una demo» apre Contatti con l'argomento già scelto (`?demo=pbx` o `?demo=logos`).

## Home page

`index.html` è la home page, fatta dal design «Idealogy – Home Page»: https://claude.ai/code/artifact/ad13fb38-3a62-47dc-ac1d-52ceb8bf6f9b

- Grafica del sito: blu notte, giallo, Poppins da 300 a 800 (da Google Fonts), animazioni.
- Si apre direttamente nel browser, senza altri file.
- Anteprima pubblicata (privata, con tutte le pagine): https://claude.ai/artifact/VgBBtikNTuH4RBEyNbHyTw. Lì i moduli non mandano niente.
- Contiene: barra dei contatti, menù (con «Servizi» a tendina; sotto i 1.100 px menù a cassetto), tre scene che scorrono da sole ogni 8 secondi (fibra, centralino, IA), nastro dei servizi, numeri, servizi, per chi lavoriamo, profili, Idealogylogòs, verifica della copertura, chi siamo, piede.
- Le scene si fermano con il pulsante pausa o tenendo il mouse sopra. Con «Riduci movimento» attivo nel sistema le animazioni si fermano e le scene non scorrono.
- Esc chiude il modulo «Scrivi» e i menù aperti.
- Provata da 320 a 1920 px: le griglie passano da 4 (servizi: 3) a 2 a 1 colonna, così le righe sono sempre piene.

## Prima di pubblicare il sito

- Pagina Connettività in fibra: completare i segnaposto rossi `[DA INSERIRE]`: prezzi «da … €» delle tre velocità FTTH, prezzo FTTC e prezzi dei profili Basic, Professional e Premium. FTTO, GBE e il profilo «Su progetto» restano «su progetto».
- Pagina Assistenza: i testi di «Prima di chiamarci» e delle domande frequenti sono una **bozza da controllare**; link delle app, manuali dei telefoni e server della posta sono segnaposto rossi `[DA INSERIRE]`.
- Creare la casella `sito@idealogy.it` (o cambiare `MITTENTE` in `invia.php`) e fare una prova d'invio sul server.
- «Verifica gratis» apre https://www.idealogy.it/verifica-copertura/ con indirizzo e comune: quella pagina deve esistere.
- Link, numeri e dati aziendali (1000+ clienti, profili, contatti, P.IVA) sono quelli del design: da ricontrollare.
