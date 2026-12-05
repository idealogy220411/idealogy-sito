<?php
/*
 * Invio dei moduli del sito («Scrivi» della home, pagine Contatti, Assistenza, Verifica copertura e Diventa partner).
 * Riceve il modulo in POST e invia una notifica interna e, se presente un indirizzo email, una conferma al cliente.
 * Risponde in JSON alla pagina (fetch); senza JavaScript mostra una pagina semplice con l'esito.
 * Funziona con PHP 7.4 e 8.x. Non salva niente: i dati vanno solo nell'e-mail.
 */

// Indirizzi che ricevono i messaggi: le richieste di assistenza vanno all'assistenza, il resto a info@.
const DESTINATARIO = 'info@idealogy.it';
const DESTINATARIO_ASSISTENZA = 'assistenza@idealogy.it';
// Mittente tecnico dell'e-mail: deve essere un indirizzo del dominio del sito, accettato dal server di posta.
const MITTENTE = 'sito@idealogy.it';
// Parametri per il programma di posta: molti hosting chiedono -f con il mittente; se l'invio dà errore, prova con ''.
const PARAMETRI_MAIL = '-f' . MITTENTE;

const ARGOMENTI = [
    'Informazioni commerciali',
    'Verifica di copertura',
    'Centralino Idealogy PBX',
    'Demo Idealogylogòs (IA)',
    'Assistenza tecnica',
    'Diventa partner',
    'Altro',
];
// Campi in più del modulo Assistenza: si accettano solo questi valori.
const SERVIZI = [
    'Connettività in fibra',
    'Telefonia VoIP',
    'Centralino in cloud',
    'Intelligenza artificiale',
    'Web, domini ed email',
    'Datacenter e cloud',
    'Non so',
];
const URGENZE = ['Non funziona niente', 'Funziona male', 'È una domanda'];
// Campi in più del modulo Verifica copertura.
const POSTAZIONI = ['Fino a 5', 'Da 6 a 15', 'Da 16 a 30', 'Più di 30', 'Non so'];
const LINEE = ['Nessuna linea', 'ADSL', 'Fibra FTTC', 'Fibra FTTH', 'Radio o FWA', 'Non so'];
// Campi in più del modulo Diventa partner.
const TIPI_PARTNER = ['Installatore o elettricista', 'System integrator o informatico', 'Agente o segnalatore', 'Operatore (wholesale)', 'Altro'];

function vuole_json(): bool
{
    return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function rispondi(int $codice, string $errore = ''): void
{
    http_response_code($codice);
    $ok = $errore === '';
    if (vuole_json()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'errore' => $errore], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    $titolo = $ok ? 'Messaggio inviato' : 'Messaggio non inviato';
    $testo = $ok ? 'Grazie! Ti ricontattiamo al più presto.' : $errore . ' Torna indietro e riprova, oppure chiama lo 0575 403643.';
    echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . $titolo . ' – Idealogy</title><link rel="stylesheet" href="assets/sito.css"></head><body>'
        . '<main class="sec"><h1 class="h-sec">' . $titolo . '</h1><p style="margin:16px 0 24px">' . htmlspecialchars($testo) . '</p>'
        . '<a class="btn btn-sun" href="contatti/">Torna alla pagina Contatti</a></main></body></html>';
    exit;
}

// Toglie a capo e caratteri di controllo dai campi su una riga (niente intestazioni e-mail aggiunte di nascosto).
// Valore di un campo come testo: un campo mandato come elenco (es. nome[]=…) vale vuoto.
function campo(string $chiave): string
{
    $v = $_POST[$chiave] ?? '';
    return is_string($v) ? $v : '';
}

function riga(string $chiave, int $max): string
{
    $v = trim(campo($chiave));
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '';
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    rispondi(405, 'Il modulo si invia solo dalla pagina.');
}

// I moduli si inviano solo dalle pagine di questo sito: si rifiuta chi arriva da un altro indirizzo.
$origine = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origine !== '' && $origine !== 'null' && parse_url($origine, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
    rispondi(403, 'Il modulo si invia solo dalle pagine del sito.');
}

// Campo nascosto: le persone non lo vedono, i programmi che mandano spam lo compilano. Si finge che sia andato tutto bene.
if (trim(campo('sito')) !== '') {
    rispondi(200);
}

$nome = riga('nome', 100);
$email = riga('email', 254);
$telefono = riga('telefono', 40);
$azienda = riga('azienda', 120);
$argomento = riga('argomento', 60);
$pagina = riga('pagina', 30);
$servizio = riga('servizio', 60);
$urgenza = riga('urgenza', 40);
$indirizzo = riga('indirizzo', 160);
$cap = riga('cap', 5);
$comune = riga('comune', 80);
$provincia = mb_strtoupper(riga('provincia', 2));
$postazioni = riga('postazioni', 30);
$linea = riga('linea', 30);
$operatore = riga('operatore', 60);
// Servizi di interesse (più scelte): si tengono solo quelli dell'elenco.
$interessi = is_array($_POST['servizi'] ?? null)
    ? array_values(array_intersect(SERVIZI, array_filter($_POST['servizi'], 'is_string')))
    : [];
$piva = riga('piva', 11);
$zona = riga('zona', 80);
$tipoPartner = riga('tipo_partner', 40);
$verifica = $pagina === 'verifica';
$partner = $pagina === 'partner';
$messaggio = trim(str_replace("\r\n", "\n", campo('messaggio')));
$messaggio = mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $messaggio) ?? '', 0, 5000);

if ($nome === '') {
    rispondi(422, 'Scrivi nome e cognome.');
}
if ($verifica) {
    // Verifica copertura: basta un recapito (email o telefono); il messaggio è facoltativo.
    if ($email === '' && $telefono === '') {
        rispondi(422, 'Scrivi almeno uno tra email e telefono.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        rispondi(422, "Controlla l'indirizzo email.");
    }
    if ($indirizzo === '' || $comune === '') {
        rispondi(422, "Scrivi l'indirizzo della sede e il comune.");
    }
} else {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        rispondi(422, "Controlla l'indirizzo email.");
    }
    // Diventa partner: serve l'azienda, il messaggio è facoltativo.
    if ($partner && $azienda === '') {
        rispondi(422, "Scrivi il nome dell'azienda.");
    }
    if (!$partner && $messaggio === '') {
        rispondi(422, 'Scrivi il messaggio.');
    }
}
if (empty($_POST['privacy'])) {
    rispondi(422, "Per inviare il messaggio serve il consenso all'informativa privacy.");
}
if (!in_array($argomento, ARGOMENTI, true)) {
    $argomento = 'Altro';
}
$servizio = in_array($servizio, SERVIZI, true) ? $servizio : '';
$postazioni = in_array($postazioni, POSTAZIONI, true) ? $postazioni : '';
$linea = in_array($linea, LINEE, true) ? $linea : '';
$cap = preg_match('/^[0-9]{5}$/', $cap) ? $cap : '';
$provincia = preg_match('/^[A-Z]{2}$/', $provincia) ? $provincia : '';
$piva = preg_match('/^[0-9]{11}$/', $piva) ? $piva : '';
$tipoPartner = in_array($tipoPartner, TIPI_PARTNER, true) ? $tipoPartner : '';
$urgenza = in_array($urgenza, URGENZE, true) ? $urgenza : '';
$assistenza = !$verifica && !$partner && $argomento === 'Assistenza tecnica';

date_default_timezone_set('Europe/Rome');
$corpo = "Nuovo messaggio dal sito idealogy.it\n\n"
    . "Nome e cognome: $nome\n"
    . 'Email: ' . ($email !== '' ? $email : '-') . "\n"
    . 'Telefono: ' . ($telefono !== '' ? $telefono : '-') . "\n"
    . 'Azienda: ' . ($azienda !== '' ? $azienda : '-') . "\n"
    . "Argomento: $argomento\n"
    . ($servizio !== '' ? "Servizio: $servizio\n" : '')
    . ($urgenza !== '' ? "Gravità: $urgenza\n" : '')
    . ($verifica
        ? "\nIndirizzo della sede: $indirizzo\n"
            . 'CAP, comune e provincia: ' . trim("$cap $comune" . ($provincia !== '' ? " ($provincia)" : '')) . "\n"
            . 'Persone che usano la rete: ' . ($postazioni !== '' ? $postazioni : '-') . "\n"
            . 'Linea attuale: ' . ($linea !== '' ? $linea : '-') . ($operatore !== '' ? " con $operatore" : '') . "\n"
            . 'Servizi di interesse: ' . ($interessi ? implode(', ', $interessi) : '-') . "\n\n"
        : '')
    . ($partner
        ? "\nTipo di partner: " . ($tipoPartner !== '' ? $tipoPartner : '-') . "\n"
            . 'Partita IVA: ' . ($piva !== '' ? $piva : '-') . "\n"
            . 'Zona: ' . ($zona !== '' ? $zona : '-') . "\n\n"
        : '')
    . 'Pagina: ' . ($pagina !== '' ? $pagina : '-') . "\n"
    . 'Data: ' . date('d/m/Y H:i') . "\n\n"
    . ($verifica ? 'Note:' : ($partner ? 'Attività:' : 'Messaggio:')) . "\n" . ($messaggio !== '' ? $messaggio : '-') . "\n\n"
    . "Consenso all'informativa privacy: sì\n";

require_once __DIR__ . '/lib/email-moduli.php';

$destinatario = $assistenza ? DESTINATARIO_ASSISTENZA : DESTINATARIO;
$oggetto = $verifica
    ? "Verifica copertura: $comune – $nome"
    : ($partner
    ? "Partner: $azienda – $nome"
    : ($assistenza
    ? 'Assistenza: ' . ($urgenza !== '' ? "$urgenza – " : '') . ($servizio !== '' ? "$servizio – " : '') . $nome
    : "Sito: $argomento – $nome"));
$titolo = $verifica ? 'Nuova richiesta di copertura' : 'Nuova richiesta dal sito';
$interno = modello_email($titolo, $oggetto, $corpo, $email !== '' ? 'Rispondi al cliente' : '', $email);
if (!invia_email_modulo($destinatario, $oggetto, $interno, $corpo, $email, $nome)) {
    rispondi(500, 'Il messaggio non è partito per un problema del server.');
}

if ($email !== '') {
    $risposta = $verifica
        ? 'Abbiamo ricevuto la tua richiesta. Verificheremo la copertura e ti contatteremo con le opzioni disponibili.'
        : 'Abbiamo ricevuto la tua richiesta. Il team Idealogy ti ricontatterà appena possibile.';
    $riepilogo = $verifica ? 'Richiesta: verifica di copertura' : 'Richiesta: ' . $argomento;
    $conferma = modello_email('Richiesta ricevuta', $risposta, $riepilogo, 'Contatta Idealogy', $destinatario);
    // An undelivered receipt does not invalidate a request already sent to Idealogy.
    invia_email_modulo($email, 'Idealogy – richiesta ricevuta', $conferma, "$risposta\n\n$riepilogo\n\n$destinatario", $destinatario, 'Idealogy');
}
rispondi(200);
