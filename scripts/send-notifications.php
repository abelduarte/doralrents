<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/inbox.php';
date_default_timezone_set('America/New_York');
$lock = fopen(owner_directory() . '/notifications.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) exit;
$db = inbox();
if (!$db->query('SELECT 1 FROM notifications WHERE due <= unixepoch() LIMIT 1')->fetchColumn()) exit;

// Reuse the brokerage's server-side mail configuration without copying credentials.
require '/var/www/duarterealtygroup/config.php';
send_notifications($db, static function (array $message) use ($sendgrid_api_key, $sendgrid_from_email) {
    if (!$sendgrid_api_key) throw new RuntimeException('Missing mail configuration');
    $mail = [
        'personalizations'=>[['to'=>[['email'=>'abelduarte92@gmail.com']]]],
        'from'=>['email'=>$sendgrid_from_email,'name'=>'Doral Rents'],
        'subject'=>$message['subject'],
        'content'=>[['type'=>'text/plain','value'=>$message['body']]],
        'tracking_settings'=>['click_tracking'=>['enable'=>false,'enable_text'=>false], 'open_tracking'=>['enable'=>false]],
    ];
    $ch = curl_init('https://api.sendgrid.com/v3/mail/send');
    curl_setopt_array($ch, [
        CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>12,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json', 'Authorization: Bearer ' . $sendgrid_api_key],
        CURLOPT_POSTFIELDS=>json_encode($mail, JSON_THROW_ON_ERROR),
    ]);
    curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($status !== 202) throw new RuntimeException("Mail API returned $status");
});
