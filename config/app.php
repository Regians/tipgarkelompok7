<?php
// Alamat dasar aplikasi, dihitung otomatis dari lokasi folder terhadap document root.
//  - XAMPP lokal (http://localhost/titipgarasi/)  -> BASE_URL = '/titipgarasi'
//  - Hosting (situs di akar domain)               -> BASE_URL = ''
// Dipakai untuk link & redirect PHP supaya tidak perlu menulis '/titipgarasi/' secara manual.
if (!defined('BASE_URL')) {
    $__docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $__appRoot = realpath(__DIR__ . '/..');
    $__base = '';
    if ($__docRoot !== false && $__appRoot !== false) {
        $__docRoot = rtrim(str_replace('\\', '/', $__docRoot), '/');
        $__appRoot = rtrim(str_replace('\\', '/', $__appRoot), '/');
        if (stripos($__appRoot, $__docRoot) === 0) {
            $__base = substr($__appRoot, strlen($__docRoot));
        }
    }
    define('BASE_URL', rtrim($__base, '/'));
    unset($__docRoot, $__appRoot, $__base);
}
