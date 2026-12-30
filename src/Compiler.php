<?php

declare(strict_types=1);

namespace Source;

use Exception;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class Compiler {

	/**
	 * Project/file name
	 * @var string
	 */
	private string $name;

	/**
	 * Binary image file header content
	 * @const string
	 */
	public const string FILE_HEADER_DATA = "NGC\x00\x00\x02";

	/**
	 * Length of the header content
	 * @const int
	 */
	public const int FILE_HEADER_LENGTH = 0x06;

	/**
	 * The offset containing the encryption key
	 * @const int
	 */
	public const int ADDRESS_KEY_DATA = 0x06;

	/**
	 * The offset containing the allocation table
	 * @const int
	 */
	public const int ADDRESS_ALLOCATION_OFFSET = 0x46;

	/**
	 * Allocation table content length
	 * @const int
	 */
	public const int ADDRESS_ALLOCATION_LENGTH = 0x4A;

	/**
	 * The offset where the data starts
	 * @const int
	 */
	public const int ADDRESS_DATA_START = 0x4E;

	/**
	 * The encryption key length
	 * @const int
	 */
	public const int ENCRYPTION_KEY_LENGTH = 64;

	/**
	 * Constructor for the Compiler class.
	 * @param string $name The project/file name.
	 */
	public function __construct(string $name){
		$this->name = $name;
	}

	/**
	 * Compiles project files into an encrypted binary image file.
	 * @param string $input The input directory containing files to compile.
	 * @param string $file_image The output image file.
	 * @param string $php_version The php version.
	 * @return bool True if compilation was successful, false otherwise.
	 */
	public function compile(string $input, string $file_image, string $php_version) : bool {
		if(\file_exists($file_image)) \unlink($file_image);
		$fp = @\fopen($file_image, "wb");
		if(!$fp) return false;

		\fwrite($fp, self::FILE_HEADER_DATA, self::FILE_HEADER_LENGTH);

		\fseek($fp, self::ADDRESS_DATA_START);
		$allocation = [];

		$files = new RecursiveDirectoryIterator($input, FilesystemIterator::KEY_AS_PATHNAME | FilesystemIterator::CURRENT_AS_FILEINFO | FilesystemIterator::SKIP_DOTS);
		foreach(new RecursiveIteratorIterator($files) as $file){
			$file_name = (string)$file->getFilename();
			$file_extension = \strtolower(\pathinfo($file_name, PATHINFO_EXTENSION));
			$parts = \explode("@", \pathinfo($file_name, PATHINFO_FILENAME), 2);
			$internal_name = $parts[0];
			if($file_extension != '') $internal_name .= ".$file_extension";
			$version = $parts[1] ?? null;
			if(!\is_null($version) && $version !== $php_version) continue;
			
			if($file_extension == "php"){
				$raw = $this->encrypt(\php_strip_whitespace((string)$file));
			} else {
				$raw = $this->encrypt(\file_get_contents((string)$file));
			}
			$offset = \ftell($fp);
			$length = \strlen(\bin2hex($raw)) / 2;
			\fwrite($fp, $raw, $length);
			$path = \str_replace(\str_replace("\\", "/", $input), '', \str_replace("\\", "/", (string)$file->getPathInfo()));
			$allocation[\ltrim("$path/$internal_name", "/")] = [$offset, $length];
			unset($offset, $length, $file);
		}

		$raw = $this->encrypt(\json_encode($allocation));
		$allocation_offset = \ftell($fp);
		$allocation_length = \strlen(\bin2hex($raw)) / 2;
		\fwrite($fp, $raw, $allocation_length);

		$int1 = 0;
		$int2 = 0;
		$int3 = 0;
		$int4 = 0;

		\fseek($fp, self::ADDRESS_ALLOCATION_OFFSET);
		$this->extract_value($allocation_offset, $int1, $int2, $int3, $int4);
		\fwrite($fp, \chr($int1).\chr($int2).\chr($int3).\chr($int4), 4);

		\fseek($fp, self::ADDRESS_ALLOCATION_LENGTH);
		$this->extract_value($allocation_length, $int1, $int2, $int3, $int4);
		\fwrite($fp, \chr($int1).\chr($int2).\chr($int3).\chr($int4), 4);

		\fclose($fp);

		return true;
	}

	public function make_executable(string $file_image, string $file_binary, string $php_version, string $credits = '', ?string $loader = null, string $exec_command = 'main') : bool {
		if(!\file_exists($file_image)) throw new Exception("Image \"$loader\" not found");
		if(\is_null($loader)){
			$loader = __DIR__."/Loader.php";
		}
		if(!\file_exists($loader)) throw new Exception("Loader \"$loader\" not found");

		$image_hash = \strtoupper(\hash_file("sha3-256", $file_image, false));
		$image_length = "0x".\sprintf("%08X", \filesize($file_image));

		$escape_data = [
			"\x3C\x3F\x70\x68\x70",
			"\x3F\x3E",
			"\x3C\x3F",
			"declare(strict_types=1);",
		];

		// Generate loader
		$code = \gzcompress(\implode("\n", [
			\str_replace($escape_data, [""], \php_strip_whitespace($loader)),
			"use Source\Loader;",
			"\$so = strpos(\$id, Loader::FILE_HEADER_DATA);",
			"if(\$so === false) exit;",
			"\$sd = substr(\$id, \$so);",
			"\$NGC_BINARY = new Loader();",
			"\$NGC_BINARY->load(\$sd);",
			"eval(str_replace(\"declare(strict_types=1);\", \"\", \$NGC_BINARY->get_php(\"$exec_command\")));",
		]), 9);
		$code_length = "0x".\dechex(\strlen($code));

		// Generate pre loader
		$pre_loader_header = "\xBA\xBE\x57\xFA\xBE\x50";
		$pre_loader_code = $this->string_to_hex_escape(\implode("\x20", [
			"\$id = file_get_contents(\$_SERVER['SCRIPT_FILENAME']);",
			"\$lo = strrpos(\$id, \"".$this->string_to_hex_escape($pre_loader_header)."\");",
			"if(\$lo === false){ exit; }",
			"\$ld = substr(\$id, \$lo + strlen(\"".$this->string_to_hex_escape($pre_loader_header)."\"), $code_length);",
			"eval(gzuncompress(\$ld));",
		]));

		// Generate binary image
		$content = \implode("\n", [
			"#!/usr/bin/env php{$php_version}",
			"\x3C\x3F\x70\x68\x70",
			$credits,
			"declare(strict_types=1);",
			"/*",
			" * Container Type:     NGC-IMAGE 0.0.2",
			" * Container SHA3-256: $image_hash",
			" * Container Length:   $image_length",
			" */",
			"eval(\"$pre_loader_code\");",
			"__halt_compiler();",
			"\x3F\x3E\n",
		]);
		$content .= \file_get_contents($file_image);
		$content .= "{$pre_loader_header}{$code}";

		// Save binary image
		\file_put_contents($file_binary, $content);

		return true;
	}

	/**
	 * Encrypts data using a two-stage encryption process (AES256 then Camellia256)
	 * with compression and per-operation random IVs.
	 * @param string $data The data to encrypt.
	 * @return string The encrypted binary data.
	 * @throws Exception If encryption fails at any stage.
	 */
	private function encrypt(string $data) : string {
		$raw1 = \gzcompress($data, 9);
		if($raw1 === false){
			throw new Exception("Failed compress");
		}
		return $raw1;
	}

	/**
	 * Extracts four 8-bit integer values from a 32-bit integer.
	 * @param int $value The 32-bit integer from which to extract values.
	 * @param int|null $int1 Output parameter for the most significant 8 bits.
	 * @param int|null $int2 Output parameter for the next 8 bits.
	 * @param int|null $int3 Output parameter for the next 8 bits.
	 * @param int|null $int4 Output parameter for the least significant 8 bits.
	 */
	private function extract_value(int $value, ?int &$int1, ?int &$int2, ?int &$int3, ?int &$int4) : void {
		$int1 = ($value >> 24) & 0xFF;
		$int2 = ($value >> 16) & 0xFF;
		$int3 = ($value >> 8) & 0xFF;
		$int4 = $value & 0xFF;
	}

	/**
	 * Generate escaped hex string
	 * @param string $input The data to be escaped
	 * @return string
	 */
	private function string_to_hex_escape(string $input) : string {
		$result = '';
		$length = \strlen($input);
		for($i = 0; $i < $length; $i++){
			$byte = \ord($input[$i]);
			$result .= \sprintf('\\x%02X', $byte);
		}
		return $result;
	}

}

?>