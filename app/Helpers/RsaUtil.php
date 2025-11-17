<?php

namespace App\Helpers;  // <-- Add namespace so PSR-4 works

class RsaUtil
{
    public $publicKey;
    public $privateKey;
    public $appKey;

    public function __construct()
    {
        $this->publicKey  = env('DOBA_PUBLIC_KEY');
        $this->privateKey = env('DOBA_PRIVATE_KEY');
        $this->appKey     = env('DOBA_APP_KEY');
    }

    public function getSign($appKey, $privateKey, $timestamp)
    {
        $contentForSign = "appKey={$appKey}&signType=rsa2&timestamp={$timestamp}";
        return $this->sign($contentForSign, $privateKey);
    }

    public function verifyRes($appKey, $sign, $timestamp)
    {
        $contentForSign = "appKey={$appKey}&signType=rsa2&timestamp={$timestamp}";
        return $this->verify($contentForSign, $sign, $this->publicKey);
    }

    public function getMillisecond()
    {
        list($s1, $s2) = explode(' ', microtime());
        return intval((float)sprintf('%.0f', (floatval($s1) + floatval($s2)) * 1000));
    }

    private function verify($content, $sign, $publicKey)
    {
        $publicKey = "-----BEGIN PUBLIC KEY-----\n" .
            wordwrap($publicKey, 64, "\n", true) .
            "\n-----END PUBLIC KEY-----";

        $key = openssl_get_publickey($publicKey);
        $ok = openssl_verify($content, base64_decode($sign), $key, 'SHA256');
        openssl_free_key($key);
        return $ok ? true : false;
    }

    private function sign($content, $privateKey)
    {
        $privateKey = "-----BEGIN RSA PRIVATE KEY-----\n" .
            wordwrap($privateKey, 64, "\n", true) .
            "\n-----END RSA PRIVATE KEY-----";

        $key = openssl_get_privatekey($privateKey);

        $private_key = openssl_pkey_get_private($key);
        if (!$private_key) {
            return 'The secret key is incorrect';
        }
        openssl_sign($content, $signature, $private_key, 'sha256');
        openssl_free_key($private_key);
        return base64_encode($signature);
    }
}
