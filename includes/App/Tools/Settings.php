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

namespace App\Tools;

use App\Toolkit;
use NGC\Core\Request;
use NGC\Core\IniFile;

final class Settings {

	private string $name = "Settings";
	private string $action;
	private Toolkit $core;

	public function __construct(Toolkit $core){
		$this->core = $core;
		$this->core->set_tool($this->name);
	}

	public function help() : void {
		$this->core->print_help([
			'Actions:',
			'0 - Show documentation',
			'1 - Open config folder',
			'2 - Open logs folder',
			'3 - Open data folder',
			'4 - Open program folder',
			'5 - Check for updates',
			'6 - Restore default settings',
		]);
	}

	public function action(string $action) : bool {
		$this->action = $action;
		switch($this->action){
			case '0': return $this->tool_show_documentation();
			case '1': return $this->tool_open_config_folder();
			case '2': return $this->tool_open_logs_folder();
			case '3': return $this->tool_open_data_folder();
			case '4': return $this->tool_open_program_folder();
			case '5': return $this->tool_check_for_updates();
			case '6': return $this->tool_restore_default_settings();
		}
		return false;
	}

	public function tool_show_documentation() : bool {
		$this->core->clear();
		$this->core->open_url("https://github.com/AbyssMorgan/NGC-TOOLKIT/wiki");
		return false;
	}

	public function tool_open_config_folder() : bool {
		$this->core->clear();
		$this->core->open_file($this->core->app_data, "");
		return false;
	}

	public function tool_open_logs_folder() : bool {
		$this->core->clear();
		$this->core->open_file($this->core->get_path($this->core->config->get('LOG_FOLDER')), "");
		return false;
	}

	public function tool_open_data_folder() : bool {
		$this->core->clear();
		$this->core->open_file($this->core->get_path($this->core->config->get('DATA_FOLDER')), "");
		return false;
	}

	public function tool_open_program_folder() : bool {
		$this->core->clear();
		$this->core->open_file($this->core->get_path("{$this->core->path}/.."), "");
		return false;
	}

	public function tool_check_for_updates(bool $response = true) : bool {
		$this->core->clear();
		$this->core->echo("Check for updates ...");
		$version = '';
		if($this->check_for_updates($version)){
			$this->core->echo("Update available v$version current v{$this->core->version}");
			if($this->core->get_confirm("Open download website now (Y/N): ")){
				$this->core->open_url("https://github.com/AbyssMorgan/NGC-TOOLKIT/releases/tag/v$version");
			}
		} elseif($response){
			$this->core->echo("No updates available");
			$this->core->pause();
		}
		return false;
	}

	public function tool_restore_default_settings() : bool {
		$this->core->clear();
		if($this->core->get_confirm("Restore default settings (Y/N): ")){
			$this->core->config->update($this->core->config_default->get_all(), true);
			$this->core->echo("Settings have been reset");
		} else {
			$this->core->echo("Settings reset has been cancelled");
		}
		$this->core->pause("Operation done, press any key to back to menu");
		return false;
	}

	public function check_for_updates(string &$version) : bool {
		$request = new Request(false);
		$request->set_http_version(CURL_HTTP_VERSION_2);
		$response = $request->get("https://raw.githubusercontent.com/AbyssMorgan/NGC-TOOLKIT/master/version");
		if($response['code'] == 200){
			$ver_current = \explode(".", $this->core->version);
			$ver_repo = \explode(".", $response['data']);
			$ver_current = \intval($ver_current[0]) * 10000 + \intval($ver_current[1]) * 100 + \intval($ver_current[2]);
			$ver_repo = \intval($ver_repo[0]) * 10000 + \intval($ver_repo[1]) * 100 + \intval($ver_repo[2]);
			$version = \strval($response['data']);
			return ($ver_repo > $ver_current);
		}
		$this->core->echo("Failed check for updates: {$response['code']}");
		return false;
	}

}

?>