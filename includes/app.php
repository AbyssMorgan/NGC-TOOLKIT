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

use App\Toolkit;

// // TODO New exception handler with app data
// set_exception_handler(function(Throwable $e) : void {
// 	$file = $e->getFile();
// 	$line_count = $e->getLine();
// 	$message = "\r\n";
// 	$message .= "File: $file\r\n";
// 	$message .= "Line: $line_count\r\n";
// 	$message .= "Error: ".$e->getMessage()."\r\n";
// 	$message .= "Trace: \r\n";
// 	$message .= $e->getTraceAsString()."\r\n\r\n";
// 	echo $message;
// 	echo "ABORT, PRESS ANY KEY TO EXIT\r\n";
// 	if(file_exists('.git')){
// 		file_put_contents('NGC-TOOLKIT-CRASH-'.date('Y-m-d His').'.txt', $message);
// 	}
// 	if(strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') system("PAUSE > nul");
// });

if(version_compare(PHP_VERSION, "{$php_version}.0", '<') || version_compare(PHP_VERSION, "{$php_version}.99", '>') || php_sapi_name() !== 'cli'){
	echo "Program must be run via PHP $php_version CLI";
	exit;
}

$has_errors = false;
$prefix = "php$php_version";
$extensions = get_loaded_extensions();
$required = [
	'readline',
	'fileinfo',
	'bcmath',
	'bz2',
	'curl',
	'gd',
	'intl',
	'mbstring',
	'sqlite3',
	'zip',
	// 'imagick',
];
foreach($required as $require){
	if(!in_array($require, $extensions)){
		echo "Program require $prefix-$require extension\r\n";
		$has_errors = true;
	}
}
if($has_errors) exit;

$includes = [
	'NGC/Core/StopLoopException.php',
	'NGC/Core/Logs.php',
	'NGC/Core/IniFile.php',
	'NGC/Core/Core.php',
	'NGC/Core/MySQL.php',
	'NGC/Core/Migration.php',
	'NGC/Core/Request.php',
	'NGC/Core/FtpService.php',
	'NGC/Core/BitFunctions.php',
	'NGC/Core/BitArray.php',
	'NGC/Core/JournalService.php',
	'NGC/Core/AppBuffer.php',
	'NGC/Core/BinaryFile.php',

	'NGC/Services/GuardPattern.php',
	'NGC/Services/GuardDriver.php',
	'NGC/Services/FaceDetector.php',
	'NGC/Services/DataBaseBackup.php',
	'NGC/Services/StringConverter.php',

	'NGC/Dictionaries/MediaDictionary.php',

	'NGC/Extensions/MediaFunctions.php',
	'NGC/Extensions/SubtitlesValidator.php',
	'NGC/Extensions/AppStorage.php',
	'NGC/Extensions/Console.php',

	'NGC/Libraries/FtpClient/FtpClient.php',
	'NGC/Libraries/FtpClient/FtpException.php',
	'NGC/Libraries/FtpClient/FtpWrapper.php',

	'App/Tools/AdmFileConverter.php',
	'App/Tools/CheckFileIntegrity.php',
	'App/Tools/DirectoryFunctions.php',
	'App/Tools/DirectoryNamesEditor.php',
	'App/Tools/DirectorySorter.php',
	'App/Tools/FileEditor.php',
	'App/Tools/FileFunctions.php',
	'App/Tools/FileNamesEditor.php',
	'App/Tools/FileSorter.php',
	'App/Tools/FtpTools.php',
	'App/Tools/MediaSorter.php',
	'App/Tools/MediaTools.php',
	'App/Tools/MySQLTools.php',
	'App/Tools/Settings.php',

	'App/Toolkit.php',
];

$debug = !isset($GLOBALS['NGC_BINARY']);

foreach($includes as $include){
	if(isset($GLOBALS['NGC_BINARY'])){
		eval($GLOBALS['NGC_BINARY']->get_php($include));
	} else {
		require_once __DIR__."/$include";
	}
}

$toolkit = new Toolkit($argv, $debug, $php_version);
if(!$toolkit->abort){
	$toolkit->execute();
}
?>