<?php

namespace Modules\Agreements\VirusScan;

/**
 * Local and CI scanner: rejects the EICAR test string, accepts everything else.
 */
final class FakeVirusScanner implements VirusScanner
{
    public const EICAR = 'X5O!P%@AP[4\\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';

    public function scan(string $contents, string $filename): VirusScanResult
    {
        if (str_contains($contents, self::EICAR)) {
            return VirusScanResult::infected('fake', 'EICAR test signature detected in '.$filename);
        }

        return VirusScanResult::clean('fake');
    }
}
