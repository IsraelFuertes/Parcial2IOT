<?php
require __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\Facades\MQTT;

$broker = 'broker.emqx.io';

$mqtt = MQTT::connection([
    'host' => $broker,
    'port' => 1883,
    'client_id' => 'php_reader',
]);

$valor = "";
$estado = "";

$mqtt->subscribe('sensor/air', function ($topic, $message) use (&$valor) {
    $valor = $message;
});

$mqtt->subscribe('sensor/estado', function ($topic, $message) use (&$estado) {
    $estado = $message;
});

$mqtt->loop(true, true);

echo json_encode([
    "valor" => $valor,
    "estado" => $estado
]);
