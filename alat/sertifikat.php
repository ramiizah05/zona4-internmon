<?php

// Membuat sertifikat HTTPS buatan sendiri untuk mode Wi-Fi: php sertifikat.php FOLDER IP [IP...]
// Yang lama dipakai lagi selama alamatnya sama, supaya HP tidak memperingatkan ulang.

[$folder, $ip] = [$argv[1], array_slice($argv, 2)];
$berkas = "$folder/sertifikat.pem";
$lama = is_file($berkas) ? openssl_x509_parse(file_get_contents($berkas)) : false;
if ($lama && $lama['validTo_time_t'] > time() + 7 * 86400) {
    $tercakup = array_map(fn ($s) => trim(str_replace('IP Address:', '', $s)), explode(',', $lama['extensions']['subjectAltName'] ?? ''));
    if (! array_diff($ip, $tercakup)) {
        exit(0);
    }
}

if (! is_dir($folder)) {
    mkdir($folder, 0700, true);
}
$cnf = "$folder/openssl.cnf";
file_put_contents($cnf, "[req]\ndistinguished_name=dn\n[dn]\n[v3]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=serverAuth\nsubjectAltName=".implode(',', array_map(fn ($a) => "IP:$a", $ip))."\n");
$opsi = ['config' => $cnf, 'digest_alg' => 'sha256', 'x509_extensions' => 'v3', 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];

$kunci = openssl_pkey_new($opsi);
$csr = $kunci ? openssl_csr_new(['commonName' => 'Zona4 Internmon (demo)'], $kunci, $opsi) : false;
$sertifikat = $csr ? openssl_csr_sign($csr, null, $kunci, 365, $opsi, random_int(1, PHP_INT_MAX)) : false;
if (! $sertifikat || ! openssl_x509_export($sertifikat, $pem) || ! openssl_pkey_export($kunci, $pemKunci, null, $opsi)) {
    fwrite(STDERR, 'Sertifikat gagal dibuat: '.openssl_error_string()."\n");
    exit(1);
}
file_put_contents("$folder/kunci.pem", $pemKunci);
file_put_contents($berkas, $pem);
