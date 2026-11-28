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

namespace App;

use Throwable;
use ErrorException;
use NGC\Core\Core;
use NGC\Core\IniFile;
use NGC\Extensions\Console;
use NGC\Extensions\AppStorage;
use NGC\Extensions\MediaFunctions;
use App\Tools\AdmFileConverter;
use App\Tools\CheckFileIntegrity;
use App\Tools\DirectoryFunctions;
use App\Tools\DirectoryNamesEditor;
use App\Tools\DirectorySorter;
use App\Tools\FileEditor;
use App\Tools\FileFunctions;
use App\Tools\FileNamesEditor;
use App\Tools\FileSorter;
use App\Tools\FtpTools;
use App\Tools\MediaSorter;
use App\Tools\MediaTools;
use App\Tools\MySQLTools;
use App\Tools\Settings;

final class Toolkit extends Core {

	public string $app_data;
	public bool $abort = false;
	public string $app_name = "NGC-TOOLKIT";
	public string $version = "3.0.0";
	public AppStorage $storage;
	public MediaFunctions $media;
	public IniFile $config_default;
	public IniFile $config_default_system;
	public bool $debug = false;
	public string $php_version;

	public function __construct(array $arguments, bool $debug, string $php_version){
		$this->debug = $debug;
		$this->php_version = $php_version;

		parent::__construct($arguments);
		$this->require_utilities();

		if($this->abort) return;

		$this->config_default = new IniFile();
		$this->config_default_system = new IniFile();

		$this->config_default->update([
			'ACTION_AFTER_DUPLICATE' => 'RENAME',
			'AVATAR_GENERATOR_VARIANTS' => '1.0 1.5 1.75 2.0 2.5',
			'BACKUP_COMPRESS_LEVEL' => 5,
			'BACKUP_COMPRESS_TYPE' => '7z',
			'BACKUP_COMPRESS_METHOD' => 'lzma2',
			'BACKUP_COMPRESS_DICTIONARY_SIZE' => '32M',
			'BACKUP_COMPRESS_WORD_SIZE' => 32,
			'BACKUP_COMPRESS_SOLID_BLOCK' => 'off',
			'BACKUP_COMPRESS_MAX_THREADS' => 1,
			'CHECK_FOR_UPDATES' => true,
			'CHECK_FOR_UPDATES_DAYS' => 7,
			'COMPRESS_LEVEL_GIF' => 100,
			'COMPRESS_LEVEL_JPEG' => 90,
			'COMPRESS_LEVEL_PNG' => 100,
			'COMPRESS_LEVEL_WEBP' => 90,
			'CSV_SEPARATOR' => ';',
			'EXTENSIONS_VIDEO_FOLLOW' => 'md5 sha256 crc32 whirlpool webp srt ass vtt',
			'IGNORE_VALIDATE_EXTENSIONS' => 'md5 sha256 crc32 whirlpool ngc-guard ngc-pat',
			'IGNORE_VALIDATE_FILES' => 'desktop.ini',
			'LOG_ERROR' => true,
			'LOG_EVENT' => true,
			'OPEN_LOG_EVENT' => true,
			'PART_SIZE' => 250,
			'PREFIX_PHOTO' => 'IMG',
			'PREFIX_VIDEO' => 'VID',
			'SUBTITLES_LANGUAGE' => 'PL',
			'THUMBNAIL_COLUMN' => 6,
			'THUMBNAIL_ROWS' => 5,
			'THUMBNAIL_WIDTH' => 3840,
			'WRITE_BUFFER_SIZE' => '64 KiB',
		]);

		switch($this->get_system_type()){
			case SYSTEM_TYPE_WINDOWS: {
				$this->app_data = $this->get_path($this->get_variable("%LOCALAPPDATA%")."/NGC-TOOLKIT");
				$this->config_default_system->update([
					'DATA_FOLDER' => "%LOCALAPPDATA%\\NGC-TOOLKIT\\Data",
					'LOG_FOLDER' => "%LOCALAPPDATA%\\NGC-TOOLKIT\\Logs",
					'VOLUME_INFO_SEARCH_FOLDERS' => null,
				]);
				break;
			}
			case SYSTEM_TYPE_LINUX: {
				$this->app_data = $this->get_path($this->get_variable("\$HOME")."/.config/NGC-TOOLKIT");
				$this->config_default_system->update([
					'DATA_FOLDER' => "\$HOME/.config/NGC-TOOLKIT/Data",
					'LOG_FOLDER' => "\$HOME/.local/share/NGC-TOOLKIT",
					'VOLUME_INFO_SEARCH_FOLDERS' => "/media;/mnt",
				]);
				break;
			}
			case SYSTEM_TYPE_MACOS: {
				$this->app_data = $this->get_path($this->get_variable("\$HOME")."/Library/Application Support/NGC-TOOLKIT");
				$this->config_default_system->update([
					'DATA_FOLDER' => "\$HOME/Library/Application Support/NGC-TOOLKIT/Data",
					'LOG_FOLDER' => "\$HOME/Library/Logs/NGC-TOOLKIT",
					'VOLUME_INFO_SEARCH_FOLDERS' => "/media;/mnt",
				]);
				break;
			}
		}
		if($this->get_system_type() == SYSTEM_TYPE_WINDOWS){
			\dl('php_imagick.dll');
		} else {
			$open_file_binary = null;
			$variants = ['xdg-open', 'nautilus', 'dolphin'];
			foreach($variants as $variant){
				if(\file_exists("/usr/bin/$variant")){
					$open_file_binary = $variant;
				}
			}
			$this->config_default_system->set('OPEN_FILE_BINARY', $open_file_binary);
		}

		$this->config_default->update($this->config_default_system->get_all());

		$this->logo = "\r\n$this->app_name v$this->version by Abyss Morgan\r\n";
		$changed = false;

		$path_config_toolkit = $this->get_path("$this->app_data/config.ini");
		$path_config_mysql = $this->get_path("$this->app_data/MySQL");
		$path_config_ftp = $this->get_path("$this->app_data/FTP");
		$path_resource_data = $this->get_path("$this->app_data/Resources");

		if(!\file_exists($this->app_data)){
			\mkdir($this->app_data);
		}
		if(!\file_exists($path_config_mysql)){
			\mkdir($path_config_mysql);
		}
		if(!\file_exists($path_config_ftp)){
			\mkdir($path_config_ftp);
		}
		if(!\file_exists($path_resource_data)){
			\mkdir($path_resource_data);
		}

		$this->set_resources_folder($path_resource_data);
		$resources_version = new IniFile($this->get_path("$path_resource_data/@version.ini"), true);
		$resources_files = [
			"FaceDetector.zz" => "1.0.0",
			"Hiragama.gz-ini" => "1.0.0",
			"Katakana.gz-ini" => "1.0.0",
			"LanguageReplacement.ini" => "1.0.0",
			"magic@$php_version.bin" => "1.0.0@$php_version",
			"MimeTypes.ini" => "1.0.0",
			"PinYin.gz-ini" => "1.0.0",
		];

		foreach($resources_files as $resources_file => $resource_version){
			$resource_name = \str_replace("@$php_version", "", $resources_file);
			if($resources_version->get($resource_name) !== $resource_version){
				$resource_path = $this->get_path("$path_resource_data/$resource_name");
				if(isset($GLOBALS['NGC_BINARY'])){
					\file_put_contents($resource_path, $GLOBALS['NGC_BINARY']->get_file("data/$resource_name"));
				} else {
					\file_put_contents($resource_path, \file_get_contents($this->get_path("includes/data/$resources_file")));
				}
				$resources_version->set($resource_name, $resource_version);
			}
		}
		if($resources_version->is_changed()){
			$resources_version->save();
		}

		$this->config = new IniFile($path_config_toolkit, true);
		$this->storage = new AppStorage($this);
		$this->media = new MediaFunctions($this);
		$this->media->set_file_info($this->get_resource("magic.bin"));

		foreach($this->config_default->get_all() as $key => $value){
			if(!$this->config->is_set($key)){
				$this->config->set($key, $value);
				$changed = true;
			}
		}

		foreach($this->config->all_except(['APP_NEXT_CHECK_FOR_UPDATE', 'APP_VERSION']) as $key => $value){
			if(!$this->config_default->is_set($key)){
				$this->config->unset($key);
				$changed = true;
			}
		}

		$check_for_updates = false;
		if($this->command == '--interactive'){
			if($this->version != $this->config->get('APP_VERSION')){
				$this->config->set('APP_VERSION', $this->version);
				$changed = true;
			}
			if($this->config->get('CHECK_FOR_UPDATES')){
				$now = \date("U");
				$next_check_update = $this->config->get('APP_NEXT_CHECK_FOR_UPDATE', $now - 3600);
				if($now >= $next_check_update){
					$this->config->set('APP_NEXT_CHECK_FOR_UPDATE', $now + 86400 * $this->config->get('CHECK_FOR_UPDATES_DAYS'));
					$changed = true;
					$check_for_updates = true;
				}
			}

			$program_files = $this->get_variable("%PROGRAMFILES%");
			$files = [
				$this->get_path("$program_files/NGC-UTILITIES/php/8.2"),
				$this->get_path("$program_files/NGC-UTILITIES/php/8.3"),
				$this->get_path("$program_files/NGC-UTILITIES/php/8.4"),
				//TODO delete php 8.5
			];

			$items = $this->get_folders($this->get_path("$program_files/NGC-UTILITIES/core"), false, false);
			foreach($items as $item){
				if(\pathinfo($item, PATHINFO_BASENAME) != $this->utilities_version){
					\array_push($files, $item);
				}
			}

			foreach($files as $file){
				if(!\file_exists($file)) continue;
				if(!$this->is_admin()){
					$this->echo();
					$this->echo("Please run once NGC-TOOLKIT as administrator for remove old NGC-UTILITIES files");
					$this->echo();
					$this->pause();
					$this->close(false);
					return;
				}
				$this->rrmdir($file, false);
				if(\str_contains($file, "php")){
					$this->delete($this->get_path(\pathinfo($file, PATHINFO_DIRNAME)."/".\pathinfo($file, PATHINFO_BASENAME).".ini"), false);
				}
			}
		}
		if($changed){
			$this->config->save();
		}
		$keys = [
			'LOG_FOLDER',
			'DATA_FOLDER',
		];
		foreach($keys as $key){
			$this->config->set($key, $this->get_variable($this->config->get($key)));
			if(!$this->is_valid_path($this->config->get($key))){
				$this->config->set($key, $this->get_variable($this->config_default->get($key)));
			}
		}

		$this->init_logs();

		\set_error_handler(function(int $severity, string $message, string $file, int $line) : bool {
			if(!(\error_reporting() & $severity)) return false;
			throw new ErrorException($message, 0, $severity, $file, $line);
		});

		\set_exception_handler(function(Throwable $e) : void {
			if(!\is_null($this->tool) && \method_exists($this->tool, 'exception_handler')){
				$this->tool->exception_handler($e);
			}
			if(!empty($this->command)) $data_table[] = ["Command:", $this->command];
			if(!empty($this->arguments)) $data_table[] = ["Arguments:", \implode("\x20", $this->arguments)];
			$data_table[] = ["Tool:", $this->tool_name ?? 'Unknown'];
			$data_table[] = ["Error:", $e->getMessage()];
			if($this->debug){
				$data_table[] = ["File:", $e->getFile()];
				$data_table[] = ["Line:", $e->getLine()];
			}
			$this->echo();
			$this->print_data_table($this->get_data_table($data_table));
			$this->echo("Trace:");
			if($this->debug){
				$this->echo($e->getTraceAsString());
			} else {
				$this->echo($this->format_trace($e));
			}
			$this->echo();
		});

		\ini_set('memory_limit', -1);

		$dev = \file_exists($this->get_path("$this->path/.git"));
		if($dev){
			if(\file_get_contents("$this->path/version") != $this->version){
				\file_put_contents("$this->path/version", $this->version);
			}
		}
		if($check_for_updates && !$dev){
			$this->tool = new Settings($this);
			$this->tool->tool_check_for_updates(false);
		}
	}

	public function execute() : void {
		$command = \mb_strtolower($this->command ?? '--interactive');
		switch($command){
			case '--make-backup': {
				if(empty($this->arguments[0] ?? '')){
					$this->print_help([
						"Usage: --make-backup <label> [dbname]",
					]);
				} else {
					$this->tool = new MySQLTools($this);
					$this->tool->tool_make_backup_cmd($this->arguments[0] ?? '', $this->arguments[1] ?? null);
				}
				break;
			}
			case '--interactive': {
				while(!$this->abort){
					$this->abort = $this->select_tool();
					\gc_collect_cycles();
				}
				$this->close(false);
				break;
			}
			case '--script': {
				$path = $this->arguments[0] ?? '';
				if(empty($path)){
					$this->print_help([
						"Usage: --script <path>",
					]);
				} elseif(!\file_exists($path)){
					$this->print_help([
						"File \"$path\" not exists",
					]);
				} else {
					$console = new Console($this);
					$console->execute($path);
					$this->close(false);
				}
				break;
			}
			default: {
				$this->echo("Unknown command: \"$this->command\"");
				break;
			}
		}
	}

	public function select_tool() : bool {
		$this->clear();
		$this->title("$this->app_name v$this->version");
		$this->tool = null;
		$this->tool_name = '';
		$options = [
			'Tools:',
			'F1 - File Functions',
			'F2 - File Sorter',
			'F3 - File Names Editor',
			'F4 - File Editor',
			'D1 - Directory Functions',
			'D2 - Directory Sorter',
			'D3 - Directory Names Editor',
			'M1 - Media Tools',
			'M2 - Media Sorter',
			'T1 - MySQL Tools',
			'T2 - FTP Tools',
			'O1 - Check File Integrity',
			'O2 - ADM File Converter',
			'H  - Help',
			'#  - Close program',
		];
		$this->print_help($options);

		$line = $this->get_input("Tool: ");
		$dynamic_action = explode(' ', $line);
		switch(\mb_strtoupper($dynamic_action[0])){
			case 'F1': {
				$this->tool = new FileFunctions($this);
				break;
			}
			case 'F2': {
				$this->tool = new FileSorter($this);
				break;
			}
			case 'F3': {
				$this->tool = new FileNamesEditor($this);
				break;
			}
			case 'F4': {
				$this->tool = new FileEditor($this);
				break;
			}
			case 'D1': {
				$this->tool = new DirectoryFunctions($this);
				break;
			}
			case 'D2': {
				$this->tool = new DirectorySorter($this);
				break;
			}
			case 'D3': {
				$this->tool = new DirectoryNamesEditor($this);
				break;
			}
			case 'M1': {
				$this->tool = new MediaTools($this);
				break;
			}
			case 'M2': {
				$this->tool = new MediaSorter($this);
				break;
			}
			case 'T1': {
				$this->tool = new MySQLTools($this);
				break;
			}
			case 'T2': {
				$this->tool = new FtpTools($this);
				break;
			}
			case 'O1': {
				$this->tool = new CheckFileIntegrity($this);
				break;
			}
			case 'O2': {
				$this->tool = new AdmFileConverter($this);
				break;
			}
			case 'H': {
				$this->tool = new Settings($this);
				break;
			}
			case '#': {
				$this->close();
				break;
			}
		}
		if(!$this->abort && !\is_null($this->tool)){
			$response = $this->select_action($dynamic_action[1] ?? null);
			\gc_collect_cycles();
			return $response;
		}
		return false;
	}

}

?>