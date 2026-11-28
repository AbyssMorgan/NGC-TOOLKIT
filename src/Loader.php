<?php

declare(strict_types=1);

namespace Source;

use Exception;

final class Loader {

	/**
	 * Loaded file includes map 
	 * @var array
	 */
	private array $includes;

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
	 * Constructor for the Loader class.
	 */
	public function __construct(){
		$this->includes = [];
	}

	/**
	 * Loads and decrypts the binary file content.
	 * @param string $raw The raw binary file content.
	 * @return bool True if the file was successfully loaded, false otherwise.
	 */
	public function load(string $raw) : bool {
		$header = \substr($raw, 0, self::FILE_HEADER_LENGTH);
		if($header != self::FILE_HEADER_DATA) return false;

		$int = \substr($raw, self::ADDRESS_ALLOCATION_OFFSET, 4);
		$offset = $this->merge_value(\ord($int[0]), \ord($int[1]), \ord($int[2]), \ord($int[3]));

		$int = \substr($raw, self::ADDRESS_ALLOCATION_LENGTH, 4);
		$length = $this->merge_value(\ord($int[0]), \ord($int[1]), \ord($int[2]), \ord($int[3]));

		$allocation = \json_decode($this->decrypt(\substr($raw, $offset, $length)), true);

		foreach($allocation as $key => $data){
			$this->includes[$key] = \substr($raw, $data[0], $data[1]);
		}

		return true;
	}

	/**
	 * Decrypts data using a two-stage decryption process
	 * (Camellia256 then AES256) and decompresses it.
	 * @param string $data The encrypted data to decrypt.
	 * @return string The decrypted and decompressed data.
	 * @throws Exception If decryption fails at any stage.
	 */
	public function decrypt(string $data) : string {
		if($data === '') return '';
		$result = \gzuncompress($data);
		if($result === false){
			throw new Exception("Failed decompress");
		}
		return $result;
	}

	/**
	 * Retrieves and decrypts a file from the loaded includes.
	 * @param string $name The name of the file to retrieve.
	 * @return string The decrypted file content.
	 */
	public function get_file(string $name) : string {
		return $this->decrypt($this->includes[$name] ?? '');
	}

	/**
	 * Retrieves and decrypts a PHP file, stripping PHP tags.
	 * @param string $name The name of the PHP file to retrieve (with or without .php extension).
	 * @return string The decrypted PHP content without opening/closing PHP tags.
	 */
	public function get_php(string $name) : string {
		if(!\str_ends_with($name, ".php")) $name .= '.php';
		$content = $this->decrypt($this->includes[$name] ?? '');
		return \str_replace([
			"\x3C\x3F\x70\x68\x70",
			"\x3F\x3E",
			"\x3C\x3F",
		], "", $content);
	}

	/**
	 * Merges four 8-bit integer values into a single 32-bit integer.
	 * @param int $int1 The most significant 8-bit integer.
	 * @param int $int2 The next 8-bit integer.
	 * @param int $int3 The next 8-bit integer.
	 * @param int $int4 The least significant 8-bit integer.
	 * @return int The resulting 32-bit integer.
	 */
	public function merge_value(int $int1, int $int2, int $int3, int $int4) : int {
		return (int)((($int1 & 0xFF) << 24) | (($int2 & 0xFF) << 16) | (($int3 & 0xFF) << 8) | ($int4 & 0xFF));
	}

}

?>