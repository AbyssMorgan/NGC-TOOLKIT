<?php

/**
 * NGC-TOOLKIT v3.0.0 - Component
 *
 * © 2026 Abyss Morgan
 *
 * This component is free to use in both non-commercial and commercial projects.
 * No attribution required, but appreciated.
 */

declare(strict_types=1);

error_reporting(E_ALL);

$php_version = '8.6';

if(isset($GLOBALS['NGC_BINARY'])){
	eval($GLOBALS['NGC_BINARY']->get_php("app.php"));
} else {
	require_once __DIR__."/app.php";
}
?>