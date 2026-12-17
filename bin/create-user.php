<?php
declare(strict_types=1);
require_once __DIR__.'/../app/config/database.php';
if($argc<3){fwrite(STDERR,"Usage: php bin/create-user.php \"Full Name\" email@example.com [password]\nIf password is omitted, you will be prompted securely.\n");exit(2);}
$name=trim($argv[1]);$email=filter_var($argv[2],FILTER_VALIDATE_EMAIL);$password=$argv[3]??'';
$readSecret = static function (string $prompt): string {
	fwrite(STDOUT, $prompt);
	$tty = function_exists('posix_isatty') && posix_isatty(STDIN);
	if ($tty) exec('stty -echo');
	try { $value = fgets(STDIN); }
	finally { if ($tty) exec('stty echo'); }
	fwrite(STDOUT, "\n");
	return trim((string)$value);
};
if($password===''){
	$password = $readSecret('Operator password (minimum 12 characters, hidden): ');
}
if($name===''||strlen($name)>120){fwrite(STDERR,"Name is required and must be 120 characters or fewer.\n");exit(2);}
if(!$email){fwrite(STDERR,"Enter a valid email address.\n");exit(2);}
if(strlen($password)<12){fwrite(STDERR,"Password must be at least 12 characters. Re-run the command and enter a longer password at the prompt.\n");exit(2);}
$q=db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(:name,:email,:hash) ON CONFLICT(email) DO UPDATE SET name=EXCLUDED.name,password_hash=EXCLUDED.password_hash RETURNING id');
$q->execute(['name'=>$name,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
$userId=(int)$q->fetchColumn();
$claim=db()->prepare("UPDATE devices SET user_id=:user_id WHERE device_id='ESP8266-001' AND user_id IS NULL");
$claim->execute(['user_id'=>$userId]);
echo "Operator account created or updated.\n";
