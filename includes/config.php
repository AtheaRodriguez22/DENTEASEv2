<?php

if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

function cfg(string $key, string $default = ''): string
{
    if (defined($key)) {                       
        return (string) constant($key);
    }
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : (string) $v;
}

$onVercel = getenv('VERCEL') !== false && getenv('VERCEL') !== '';

if (!defined('BASE_URL')) {
    define('BASE_URL', $onVercel ? '' : cfg('BASE_URL', '/DENTEASEv2'));
}


define('DB_HOST', cfg('DB_HOST'));              
define('DB_PORT', cfg('DB_PORT', '6543'));     
define('DB_NAME', cfg('DB_NAME', 'postgres'));
define('DB_USER', cfg('DB_USER'));            
define('DB_PASS', cfg('DB_PASS'));
define('DB_SSLMODE', cfg('DB_SSLMODE', 'require'));   


define('SUPABASE_URL', cfg('SUPABASE_URL'));                         
define('SUPABASE_SERVICE_KEY', cfg('SUPABASE_SERVICE_KEY'));       
define('SUPABASE_BUCKET', cfg('SUPABASE_BUCKET', 'dentease-uploads'));

date_default_timezone_set('Asia/Manila');   

if (!defined('RESET_DEMO_MODE')) {
    define('RESET_DEMO_MODE', strtolower(cfg('RESET_DEMO_MODE', 'true')) !== 'false');
}
if (cfg('SITE_URL') !== '' && !defined('SITE_URL')) {
    define('SITE_URL', cfg('SITE_URL'));  
}
