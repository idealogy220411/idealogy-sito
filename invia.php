<?php
/*
 * Invio dei moduli del sito («Scrivi» della home, pagine Contatti e Assistenza).
 * Riceve il modulo in POST e manda un'e-mail con mail() del server.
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
function riga(string $chiave, int $max): string
{
    $v = trim((string)($_POST[$chiave] ?? ''));
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '';
    return mb_substr($v, 0, $max);
}

function intestazione(string $testo): string
{
    return '=?UTF-8?B?' . base64_encode($testo) . '?=';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    rispondi(405, 'Il modulo si invia solo dalla pagina.');
}

// Campo nascosto: le persone non lo vedono, i programmi che mandano spam lo compilano. Si finge che sia andato tutto bene.
if (trim((string)($_POST['sito'] ?? '')) !== '') {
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
$messaggio = trim(str_replace("\r\n", "\n", (string)($_POST['messaggio'] ?? '')));
$messaggio = mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $messaggio) ?? '', 0, 5000);

if ($nome === '') {
    rispondi(422, 'Scrivi nome e cognome.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    rispondi(422, "Controlla l'indirizzo email.");
}
if ($messaggio === '') {
    rispondi(422, 'Scrivi il messaggio.');
}
if (empty($_POST['privacy'])) {
    rispondi(422, "Per inviare il messaggio serve il consenso all'informativa privacy.");
}
if (!in_array($argomento, ARGOMENTI, true)) {
    $argomento = 'Altro';
}
$servizio = in_array($servizio, SERVIZI, true) ? $servizio : '';
$urgenza = in_array($urgenza, URGENZE, true) ? $urgenza : '';
$assistenza = $argomento === 'Assistenza tecnica';

date_default_timezone_set('Europe/Rome');
$corpo = "Nuovo messaggio dal sito idealogy.it\n\n"
    . "Nome e cognome: $nome\n"
    . "Email: $email\n"
    . 'Telefono: ' . ($telefono !== '' ? $telefono : '-') . "\n"
    . 'Azienda: ' . ($azienda !== '' ? $azienda : '-') . "\n"
    . "Argomento: $argomento\n"
    . ($servizio !== '' ? "Servizio: $servizio\n" : '')
    . ($urgenza !== '' ? "Gravità: $urgenza\n" : '')
    . 'Pagina: ' . ($pagina !== '' ? $pagina : '-') . "\n"
    . 'Data: ' . date('d/m/Y H:i') . "\n\n"
    . "Messaggio:\n$messaggio\n\n"
    . "Consenso all'informativa privacy: sì\n";

$intestazioni = implode("\r\n", [
    'From: ' . intestazione('Sito Idealogy') . ' <' . MITTENTE . '>',
    'Reply-To: ' . intestazione($nome) . ' <' . $email . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
]);

$oggetto = $assistenza
    ? intestazione('Assistenza: ' . ($urgenza !== '' ? "$urgenza – " : '') . ($servizio !== '' ? "$servizio – " : '') . $nome)
    : intestazione("Sito: $argomento – $nome");
if (!mail($assistenza ? DESTINATARIO_ASSISTENZA : DESTINATARIO, $oggetto, $corpo, $intestazioni, PARAMETRI_MAIL)) {
    rispondi(500, 'Il messaggio non è partito per un problema del server.');
}
rispondi(200);
