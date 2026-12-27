<?php

namespace App\Support;

use Spatie\SslCertificate\SslCertificate;

class CertificateLookup
{
    public function find(string $hostname): SslCertificate
    {
        return SslCertificate::createForHostName($hostname);
    }
}
