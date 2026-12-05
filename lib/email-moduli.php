<?php
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

function escape_email(string $testo): string
{
    return htmlspecialchars($testo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function modello_email(string $titolo, string $testo, string $dettagli, string $azione = '', string $recapito = ''): string
{
    $titolo = escape_email($titolo);
    $testo = escape_email($testo);
    $dettagli = '<div style="background:#F4F5F9;border-radius:12px;padding:16px;margin:18px 0">'
        . nl2br(escape_email($dettagli), false) . '</div>';
    $pulsante = $azione === '' ? '' : '<p style="margin:22px 0 0"><a style="display:inline-block;background:#F2C94C;color:#0B1130;border-radius:24px;padding:10px 18px;font-weight:bold;text-decoration:none" href="mailto:'
        . escape_email($recapito) . '">' . escape_email($azione) . '</a></p>';
    return <<<HTML
<!doctype html>
<html lang="it"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<body style="margin:0;background:#F4F5F9;color:#0E1430;font:16px/1.5 Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:18px 8px">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff;border:1px solid #E3E6F0;border-radius:16px">
<tr><td style="background:#0B1130;border-bottom:4px solid #F2C94C;padding:22px 24px"><img src="cid:idealogy-logo" alt="Idealogy" width="210" style="display:block;width:210px;max-width:100%;height:auto;color:#fff"></td></tr>
<tr><td style="padding:24px;overflow-wrap:anywhere">
<h1 style="font-size:28px;line-height:1.2;margin:8px 0 12px">$titolo</h1>
<p style="color:#4A5068;margin:0">$testo</p>
$dettagli
$pulsante
</td></tr>
<tr><td style="background:#EEF0F6;color:#4A5068;padding:16px 24px;font-size:14px"><strong>Idealogy</strong><br><a style="color:#2F5BE0" href="tel:+390575403643">0575 403643</a> · <a style="color:#2F5BE0" href="mailto:info@idealogy.it">info@idealogy.it</a></td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
}

function invia_email_modulo(string $destinatario, string $oggetto, string $html, string $testo, string $rispondiA = '', string $nomeRisposta = ''): bool
{
    $password = getenv('SMTP_PASSWORD');
    try {
        $mailer = new PHPMailer(true);
        $mailer->CharSet = 'UTF-8';
        if ($password !== false && $password !== '') {
            $mailer->isSMTP();
            $mailer->Host = getenv('SMTP_HOST') ?: 'mail.idealogy.it';
            $mailer->Port = (int) (getenv('SMTP_PORT') ?: '465');
            $mailer->SMTPSecure = $mailer->Port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->SMTPAuth = true;
            $mailer->Username = getenv('SMTP_USERNAME') ?: 'info@idealogy.it';
            $mailer->Password = $password;
            $mailer->Timeout = 12;
            $mailer->setFrom(getenv('SMTP_FROM') ?: $mailer->Username, 'Sito Idealogy');
        } else {
            $mailer->isMail();
            $mailer->setFrom(MITTENTE, 'Sito Idealogy');
            $mailer->UseSendmailOptions = PARAMETRI_MAIL !== '';
        }
        $mailer->addAddress($destinatario);
        if ($rispondiA !== '') {
            $mailer->addReplyTo($rispondiA, $nomeRisposta);
        }
        $mailer->addEmbeddedImage(__DIR__ . '/../assets/logo-email.png', 'idealogy-logo', 'idealogy.png', PHPMailer::ENCODING_BASE64, 'image/png');
        $mailer->isHTML();
        $mailer->Subject = $oggetto;
        $mailer->Body = $html;
        $mailer->AltBody = $testo;
        return $mailer->send();
    } catch (\Exception $e) {
        error_log('Idealogy: invio email modulo non riuscito.');
        return false;
    }
}
