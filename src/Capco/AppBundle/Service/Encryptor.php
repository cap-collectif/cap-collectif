<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\FileSystem\ConfigFileSystem;

class Encryptor
{
    public const CIPHERING = 'AES-256-CBC';
    public const TOKEN_CONFIG_FOLDER = '/jwt';
    private readonly string $privateKey;

    public function __construct(
        private readonly ConfigFileSystem $filesystem
    ) {
        $this->privateKey = $this->filesystem->get(key: self::TOKEN_CONFIG_FOLDER . '/private.pem')->getContent();
    }

    public function encryptData(string $data): string
    {
        $ivLen = openssl_cipher_iv_length(cipher_algo: self::CIPHERING);
        if (!$ivLen) {
            return '';
        }
        $iv = openssl_random_pseudo_bytes(length: $ivLen);
        if (!$iv) {
            return '';
        }
        $ciphertext_raw = openssl_encrypt(data: $data, cipher_algo: self::CIPHERING, passphrase: $this->privateKey, options: \OPENSSL_RAW_DATA, iv: $iv);
        if (!$ciphertext_raw) {
            return '';
        }
        $hmac = hash_hmac(algo: 'sha256', data: $ciphertext_raw, key: $this->privateKey, binary: true);
        if (!$hmac) {
            return '';
        }

        return base64_encode(string: $iv . $hmac . $ciphertext_raw);
    }

    public function decryptData(string $encodedData): string
    {
        $c = base64_decode(string: $encodedData);
        $ivLen = openssl_cipher_iv_length(cipher_algo: self::CIPHERING);
        if (!$ivLen) {
            return '';
        }
        $iv = substr(string: $c, offset: 0, length: $ivLen);
        $hmac = substr(string: $c, offset: $ivLen, length: $sha2len = 32);
        $ciphertext_raw = substr(string: $c, offset: $ivLen + $sha2len);

        $decryptedData = openssl_decrypt(data: $ciphertext_raw, cipher_algo: self::CIPHERING, passphrase: $this->privateKey, options: $options = \OPENSSL_RAW_DATA, iv: $iv);

        return $decryptedData ?: '';
    }
}
