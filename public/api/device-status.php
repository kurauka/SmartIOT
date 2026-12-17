<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/bootstrap.php';
method('POST'); rate_limit('device-status',120); $device=device_auth(); $input=body_json();
$state=strtoupper(trim((string)($input['led_state']??'')));
$rssi=filter_var($input['wifi_rssi']??null,FILTER_VALIDATE_INT);
$ip=trim((string)($input['ip_address']??'')); $firmware=trim((string)($input['firmware_version']??''));
$uptime=filter_var($input['uptime']??0,FILTER_VALIDATE_INT);
if(!in_array($state,['ON','OFF'],true)||$rssi===false||$rssi < -127||$rssi>0||!filter_var($ip,FILTER_VALIDATE_IP)||strlen($firmware)>40||$uptime===false||$uptime<0) json_out(['error'=>'Invalid status payload'],422);
$pdo=db();
try {
 $pdo->beginTransaction();
 $previous=$pdo->prepare('SELECT status,last_seen FROM devices WHERE device_id=:id FOR UPDATE');
 $previous->execute(['id'=>$device['device_id']]); $old=$previous->fetch();
 $wasOffline=!$old||$old['status']!=='online'||!$old['last_seen']||strtotime((string)$old['last_seen'])<time()-90;
 $q=$pdo->prepare('INSERT INTO device_status(device_id,led_state,wifi_rssi,ip_address,firmware_version,uptime) VALUES(:id,:state,:rssi,:ip,:firmware,:uptime)');
 $q->execute(['id'=>$device['device_id'],'state'=>$state,'rssi'=>$rssi,'ip'=>$ip,'firmware'=>$firmware,'uptime'=>$uptime]);
 $q=$pdo->prepare("UPDATE devices SET status='online',last_seen=NOW() WHERE device_id=:id"); $q->execute(['id'=>$device['device_id']]);
 if($wasOffline) activity($device['device_id'],'device_connected','Device connected and is reporting telemetry');
 activity($device['device_id'],'device_status',"Device reported LED {$state}, Wi-Fi {$rssi} dBm");
 $pdo->commit();
} catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); json_out(['error'=>'Unable to store device status'],500); }
json_out(['success'=>true,'confirmed_led_state'=>$state]);
