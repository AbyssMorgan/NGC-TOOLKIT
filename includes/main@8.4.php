<?php

/**
 * NGC-VOLUME-MANAGER - Component
 *
 * Copyright © 2026 Abyss Morgan, all right reserved.
 *
 * Distribution and sale by unauthorized persons prohibited.
 */

declare(strict_types=1);

error_reporting(E_ALL);

$php_version = '8.4';

if(isset($GLOBALS['NGC_BINARY'])){
	eval($GLOBALS['NGC_BINARY']->get_php("app.php"));
} else {
	require_once __DIR__."/app.php";
}
?>