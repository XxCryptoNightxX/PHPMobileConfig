<?php
// In-memory synthetic XML only. No real profiles, certificates, signing or network.
error_reporting(E_ALL & ~E_DEPRECATED); // Legacy dynamic properties are outside this fix.
abstract class config {}
class HELPER { public static function get_uuid() { return '00000000-0000-4000-8000-000000000000'; } }
require_once __DIR__ . '/../classes/class.profile.php';

$checks = 0;
function check($ok, $message) {
    global $checks;
    $checks++;
    if (!$ok) throw new RuntimeException($message);
}
function parseXml($xml) {
    $document = new DOMDocument();
    check($document->loadXML($xml, LIBXML_NONET), 'synthetic XML must parse');
    return $document;
}
foreach (array('', 'plain', '<>&"\'', 'literal &amp; &#13; &unknown;', "line\r\nline\tend", 'Été 日本語 😀') as $raw) {
    $document = parseXml('<value>' . ProfileXmlText::encode($raw) . '</value>');
    check($document->documentElement->textContent === $raw, 'raw text must round-trip exactly');
}
foreach (array("\x00", "\x01", "\x0B", "\x0C", "\x1F", "\xC3", "\xED\xA0\x80", "\xEF\xBF\xBE", "\xEF\xBF\xBF") as $bad) {
    try { ProfileXmlText::encode($bad); check(false, 'invalid XML/UTF-8 must be rejected'); }
    catch (InvalidArgumentException $expected) { check(true, 'invalid value rejected'); }
}

$reflection = new ReflectionClass('profile');
$subject = $reflection->newInstanceWithoutConstructor();
$raw = "Synthetic <&> \"' &amp;\r\nÉté 😀";
$outgoing = $raw . ' outgoing';
function field($subject, $name, $value) {
    $property = new ReflectionProperty('profile', $name);
    $property->setValue($subject, $value);
}
field($subject, 'user', (object) array('username' => $raw, 'password' => $raw, 'email' => $raw, 'name' => $raw));
field($subject, 'profile', (object) array('name' => $raw, 'identifier' => 'synthetic<&amp;', 'desc' => $raw));
field($subject, 'organization', (object) array('fullName' => $raw, 'identifier' => $raw));
field($subject, 'aliases', array());
field($subject, 'wifis', array((object) array('ssid' => $raw, 'key' => $raw, 'encryption' => 'WPA')));
$account = (object) array('desc' => $raw, 'host' => $raw, 'password' => $raw, 'user' => $raw, 'port' => 443, 'useSSL' => true);
field($subject, 'caldavs', array(clone $account));
field($subject, 'carddavs', array(clone $account));
$mail = (object) array('desc' => $raw, 'name' => $raw, 'email' => $raw,
    'incoming' => (object) array('host' => $raw, 'user' => $raw, 'password' => $raw, 'port' => 993, 'useSSL' => true),
    'outgoing' => (object) array('host' => $raw, 'user' => $raw, 'password' => $outgoing, 'port' => 465, 'useSSL' => true));
field($subject, 'mails', array($mail));
$xml = $subject->get_xml();
$document = parseXml($xml);
$xpath = new DOMXPath($document);
foreach (array('SSID_STR', 'Password', 'CalDAVAccountDescription', 'CalDAVHostName', 'CalDAVPassword', 'CalDAVUsername',
    'CardDAVAccountDescription', 'CardDAVHostName', 'CardDAVPassword', 'CardDAVUsername', 'EmailAccountDescription',
    'EmailAccountName', 'EmailAddress', 'IncomingMailServerHostName', 'IncomingMailServerUsername', 'IncomingPassword',
    'OutgoingMailServerHostName', 'OutgoingMailServerUsername', 'PayloadOrganization') as $key) {
    $nodes = $xpath->query('//key[.="' . $key . '"]/following-sibling::*[1]');
    check($nodes->length > 0, 'expected synthetic key exists: ' . $key);
    foreach ($nodes as $node) check($node->textContent === $raw, 'payload value round-trip: ' . $key);
}
$nodes = $xpath->query('//key[.="OutgoingPassword"]/following-sibling::*[1]');
check($nodes->item(0)->textContent === $outgoing, 'distinct outgoing password round-trips');
check($mail->outgoing->password === $outgoing, 'serialization must not replace raw credentials with XML');
check($subject->get_xml() === $xml, 'repeat serialization must preserve values');
$mail->outgoing->password = $raw;
$same = parseXml($subject->get_xml());
check((new DOMXPath($same))->query('//key[.="OutgoingPasswordSameAsIncomingPassword"]/following-sibling::true')->length === 1, 'same-password flag remains typed');
check($mail->outgoing->password === $raw, 'same-password serialization does not mutate credentials');
$caldav = (new ReflectionProperty('profile', 'caldavs'))->getValue($subject)[0];
$carddav = (new ReflectionProperty('profile', 'carddavs'))->getValue($subject)[0];
$ports = array($caldav, $carddav, $mail->incoming, $mail->outgoing);
foreach (array(1, 443, 65535, '000443', '65535') as $valid) {
    check(ProfileXmlText::port($valid) === (int) $valid, 'valid decimal ports normalize without overflow');
}
$caldav->port = '00443'; $carddav->port = '08443';
$mail->incoming->port = '00993'; $mail->outgoing->port = '00465';
$normalized = parseXml($subject->get_xml());
$portPath = new DOMXPath($normalized);
foreach (array('CalDAVPort' => '443', 'CardDAVPort' => '8443', 'IncomingMailServerPortNumber' => '993', 'OutgoingMailServerPortNumber' => '465') as $key => $expected) {
    $nodes = $portPath->query('//key[.="' . $key . '"]/following-sibling::*[1]');
    check($nodes->length === 1 && $nodes->item(0)->nodeName === 'integer' && $nodes->item(0)->textContent === $expected, 'port must be a canonical typed integer: ' . $key);
}
check($mail->incoming->port === '00993', 'serializing ports does not mutate raw config');
foreach ($ports as $accountPort) {
    $previous = $accountPort->port;
    foreach (array('<key>Injected</key><string>hostile</string>', 0, -1, 65536, PHP_INT_MAX, '999999999999999999999999999', '', '0', '65536', true, false, null, 443.0, '443.5', '1e3', '+443', ' 443') as $invalid) {
        $accountPort->port = $invalid;
        try { $subject->get_xml(); check(false, 'invalid port must be rejected before returning XML'); }
        catch (InvalidArgumentException $expected) { check(strpos($expected->getMessage(), 'hostile') === false, 'invalid port rejected without echoing values'); }
    }
    $accountPort->port = $previous;
}
echo "XML round-trip checks passed: $checks\n";
