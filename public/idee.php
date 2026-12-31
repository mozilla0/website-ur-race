<?php
// Nimmt eine Idee aus dem Formular entgegen und schickt sie per E-Mail weiter.
// Gespeichert wird hier nichts, auch keine IP-Adresse.
//
// Die Empfängeradresse steht in ideen-config.php AUSSERHALB des Webordners (neben httpdocs):
//   <?php return ['an' => 'name@beispiel.ch', 'von' => 'website@deine-domain.ch'];

declare(strict_types=1);
mb_internal_encoding('UTF-8');

const PRO_STUNDE = 40; // so viele Einsendungen nimmt die Seite höchstens an, Schutz vor Spam-Wellen

$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function antwort(int $code, string $text): never
{
    global $json;
    http_response_code($code);
    header('Cache-Control: no-store');
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $code === 200, 'text' => $text], JSON_UNESCAPED_UNICODE);
    } elseif ($code === 200) {
        header('Location: ideen/danke/', true, 303);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="de-CH"><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
            . '<title>Hat nicht geklappt</title><body style="font:1.1rem/1.5 system-ui;max-width:34rem;margin:4rem auto;padding:0 1rem">'
            . '<p>' . htmlspecialchars($text) . '</p><p>Mit «Zurück» im Browser kommst du wieder zu deinem Text.</p>';
    }
    exit;
}

function feld(string $name, int $max): string
{
    $wert = $_POST[$name] ?? '';
    if (!is_string($wert) || !mb_check_encoding($wert, 'UTF-8')) return '';
    // Steuerzeichen weg, Zeilenumbrüche bleiben
    $wert = preg_replace('/[^\P{C}\n]+/u', '', str_replace(["\r\n", "\r"], "\n", $wert)) ?? '';
    return trim(mb_substr($wert, 0, $max));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ideen/', true, 303);
    exit;
}

// Nur Einsendungen von der eigenen Website
$herkunft = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
$hier = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
if ($herkunft && strcasecmp($herkunft, $hier) !== 0) antwort(403, 'Das Formular geht nur auf der Website selbst.');

// Unsichtbares Feld: Menschen lassen es leer, Spam-Programme füllen es aus. Die sollen glauben, es habe geklappt.
if (feld('website', 200) !== '') antwort(200, 'Danke!');

$arten = ['idee' => 'Idee', 'fehler' => 'Fehler', 'lob' => 'Lob'];
$art = $arten[feld('art', 10)] ?? 'Idee';
$text = feld('text', 2000);
$name = str_replace("\n", ' ', feld('name', 40));
if (mb_strlen($text) < 5) antwort(422, 'Schreib noch ein bisschen mehr, damit wir deine Idee verstehen.');

$config = null;
foreach ([dirname(__DIR__), dirname(__DIR__, 2)] as $ordner) {
    $datei = $ordner . '/ideen-config.php';
    if (@is_file($datei)) { $config = include $datei; break; }
}
// Domains mit Umlaut (kehrenkönig.ch) in die technische Schreibweise bringen, sonst gilt die Adresse als ungültig
function adresse(string $a): string
{
    [$name, $domain] = explode('@', trim($a), 2) + ['', ''];
    if (preg_match('/[^\x00-\x7f]/', $domain) && function_exists('idn_to_ascii')) $domain = idn_to_ascii($domain) ?: $domain;
    return "$name@$domain";
}
$an = adresse(is_array($config) ? ($config['an'] ?? '') : '');
if (!filter_var($an, FILTER_VALIDATE_EMAIL)) {
    error_log('Kehrenkönig: ideen-config.php fehlt oder enthält keine gültige Adresse.');
    antwort(503, 'Der Ideen-Briefkasten ist noch nicht eingerichtet. Versuch es später nochmals.');
}
$von = $config['von'] ?? 'website@' . preg_replace('/^www\./', '', $hier);
$von = adresse($von);
if (!filter_var($von, FILTER_VALIDATE_EMAIL)) $von = $an;

// Höchstzahl pro Stunde für alle zusammen. Gezählt wird nur die Anzahl.
$zaehler = @fopen(sys_get_temp_dir() . '/kehrenkoenig-' . md5(__DIR__) . '.txt', 'c+');
if ($zaehler && flock($zaehler, LOCK_EX)) {
    [$stunde, $anzahl] = array_map('intval', explode(' ', stream_get_contents($zaehler) ?: '0 0') + [0, 0]);
    $jetzt = intdiv(time(), 3600);
    if ($stunde !== $jetzt) $anzahl = 0;
    if ($anzahl >= PRO_STUNDE) antwort(429, 'Gerade kommen sehr viele Ideen. Versuch es in einer Stunde nochmals.');
    ftruncate($zaehler, 0);
    rewind($zaehler);
    fwrite($zaehler, $jetzt . ' ' . ($anzahl + 1));
    fclose($zaehler);
}

$betreff = "Kehrenkönig: $art" . ($name !== '' ? " von $name" : '');
$mail = "$text\n\n--\nArt: $art\nName: " . ($name !== '' ? $name : 'keiner angegeben') . "\nGesendet über das Formular auf $hier\n";
$kopf = [
    'From' => 'Kehrenkönig Website <' . $von . '>',
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => 'base64',
];
$kopf['From'] = mb_encode_mimeheader('Kehrenkönig Website', 'UTF-8') . ' <' . $von . '>';

$ok = mail($an, mb_encode_mimeheader($betreff, 'UTF-8', 'B', "\r\n"), chunk_split(base64_encode($mail)), $kopf, '-f' . $von);
if (!$ok) {
    error_log('Kehrenkönig: mail() hat die Nachricht nicht angenommen.');
    antwort(502, 'Das Senden hat nicht geklappt. Dein Text ist noch da, versuch es später nochmals.');
}
antwort(200, 'Danke!');
