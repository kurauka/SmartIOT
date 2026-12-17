<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/bootstrap.php';
method('GET'); rate_limit('status',120); $operator=user(true); $pdo=db();
$stale=$pdo->prepare("UPDATE devices SET status='offline' WHERE status='online' AND last_seen<NOW()-INTERVAL '90 seconds' AND (user_id=:uid OR user_id IS NULL) RETURNING device_id");
$stale->execute(['uid'=>$operator['id']]);
foreach($stale->fetchAll() as $row) activity($row['device_id'],'device_disconnected','Device heartbeat timed out after 90 seconds','warning');
$selectedId=trim((string)($_GET['device_id']??''));
$sql="SELECT d.device_id,d.device_name,d.device_type,d.status,d.last_seen,CASE WHEN d.last_seen>=NOW()-INTERVAL '90 seconds' THEN 1 ELSE 0 END AS is_online,s.led_state,s.wifi_rssi,s.ip_address::text AS ip_address,s.firmware_version,s.uptime,s.updated_at FROM devices d LEFT JOIN LATERAL(SELECT led_state,wifi_rssi,ip_address,firmware_version,uptime,updated_at FROM device_status WHERE device_id=d.device_id ORDER BY updated_at DESC,id DESC LIMIT 1)s ON TRUE WHERE d.user_id=:uid OR d.user_id IS NULL ORDER BY d.created_at";
$q=$pdo->prepare($sql); $q->execute(['uid'=>$operator['id']]); $devices=$q->fetchAll();
foreach($devices as &$device) $device['is_online']=in_array($device['is_online'],[true,1,'1','t','true'],true);
unset($device);
$selected=null;
foreach($devices as $device) { if($selectedId!==''&&$device['device_id']===$selectedId){$selected=$device;break;} if($selected===null)$selected=$device; }
if($selectedId!==''&&!$selected) json_out(['error'=>'Device not found'],404);
$metrics=['total_devices'=>count($devices),'online_devices'=>count(array_filter($devices,fn($d)=>$d['is_online'])),'offline_devices'=>count(array_filter($devices,fn($d)=>!$d['is_online'])),'total_commands'=>0];
$latestCommand=null; $logs=[];
if($selected){
 $q=$pdo->prepare('SELECT id,command,execution_status,created_at,acknowledged_at,result_message FROM commands WHERE device_id=:id ORDER BY id DESC LIMIT 1');$q->execute(['id'=>$selected['device_id']]);$latestCommand=$q->fetch()?:null;
 $q=$pdo->prepare('SELECT COUNT(*) FROM commands c JOIN devices d ON d.device_id=c.device_id WHERE d.user_id=:uid OR d.user_id IS NULL');$q->execute(['uid'=>$operator['id']]);$metrics['total_commands']=(int)$q->fetchColumn();
 $q=$pdo->prepare('SELECT activity_type,description,execution_status,created_at FROM activity_logs WHERE device_id=:id ORDER BY id DESC LIMIT 8');$q->execute(['id'=>$selected['device_id']]);$logs=$q->fetchAll();
}
if(($_GET['all']??'')==='1') json_out(['devices'=>$devices,'metrics'=>$metrics]);
json_out(['device'=>$selected,'status'=>$selected,'latest_command'=>$latestCommand,'recent_logs'=>$logs,'metrics'=>$metrics]);
