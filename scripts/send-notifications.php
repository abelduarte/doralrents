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

// Keep mail settings outside the web root and independent of site deployments.
$config = '/etc/doralrents-mail.php';
$settings = is_readable($config) ? require $config : [];
send_notifications($db, static function (array $message) use ($settings) {
    if (empty($settings['key']) || !filter_var($settings['from'] ?? '', FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Missing mail configuration in /etc/doralrents-mail.php');
    }
    $mail = [
        'personalizations'=>[['to'=>[['email'=>'abelduarte92@gmail.com']]]],
        'from'=>['email'=>$settings['from'],'name'=>'Doral Rents'],
        'subject'=>$message['subject'],
        'content'=>[['type'=>'text/plain','value'=>$message['body']]],
        'tracking_settings'=>['click_tracking'=>['enable'=>false,'enable_text'=>false], 'open_tracking'=>['enable'=>false]],
    ];
    $ch = curl_init('https://api.sendgrid.com/v3/mail/send');
    curl_setopt_array($ch, [
        CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>12,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json', 'Authorization: Bearer ' . $settings['key']],
        CURLOPT_POSTFIELDS=>json_encode($mail, JSON_THROW_ON_ERROR),
    ]);
    curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($status !== 202) throw new RuntimeException("Mail API returned $status");
});
