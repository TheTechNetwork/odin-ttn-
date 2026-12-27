<?php

namespace App\Checkers;

use App\CertificateScan;
use App\Notifications\CertificateHasExpired;
use App\Notifications\CertificateIsExpiring;
use App\Notifications\CertificateIsInvalid;
use App\Notifications\CertificateIsWeak;
use App\Notifications\CertificateWillExpire;
use App\Support\CertificateLookup;
use App\Support\SslLabs;
use App\Website;
use Exception;

class Certificate
{
    public function __construct(private Website $website) {}

    public function run(): void
    {
        $this->notify($this->fetch());
    }

    private function fetch(): CertificateScan
    {
        $certificate = app(CertificateLookup::class)->find($this->website->certificate_hostname);

        $scan = new CertificateScan([
            'issuer' => $certificate->getIssuer(),
            'domain' => $certificate->getDomain(),
            'additional_domains' => $certificate->getAdditionalDomains(),
            'valid_from' => $certificate->validFromDate(),
            'valid_to' => $certificate->expirationDate(),
            'was_valid' => $certificate->isValid(),
            'did_expire' => $certificate->isExpired(),
            'grade' => 'N/A',
        ]);

        $this->website->certificates()->save($scan);

        if ($grade = $this->grade()) {
            $scan->update(['grade' => $grade]);
        }

        return $scan;
    }

    /**
     * The grade is a bonus: the certificate was checked, whether SSL Labs answers or not.
     */
    private function grade(): ?string
    {
        try {
            return app(SslLabs::class)->grade($this->website->certificate_hostname);
        } catch (Exception $exception) {
            logger()->warning($exception->getMessage());

            return null;
        }
    }

    private function notify(CertificateScan $scan): void
    {
        $notification = match (true) {
            ! $scan->was_valid => new CertificateIsInvalid($this->website, $scan),
            $scan->did_expire => new CertificateHasExpired($this->website, $scan),
            (int) now()->diffInHours($scan->valid_to, true) <= 24 => new CertificateIsExpiring($this->website, $scan),
            (int) now()->diffInDays($scan->valid_to, true) <= 7 => new CertificateWillExpire($this->website, $scan),
            in_array($scan->grade, ['C', 'D', 'E', 'F']) => new CertificateIsWeak($this->website, $scan),
            default => null,
        };

        if ($notification) {
            $this->website->user->notify($notification);
        }
    }
}
