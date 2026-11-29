<?php

namespace Modules\Agreements\VirusScan;

use Symfony\Component\Process\Process;

/**
 * Production scanner via the ClamAV CLI (`clamscan`) when installed on the host.
 */
final class ClamAvVirusScanner implements VirusScanner
{
    public function __construct(private readonly string $binary = 'clamscan') {}

    public function scan(string $contents, string $filename): VirusScanResult
    {
        $temp = tempnam(sys_get_temp_dir(), 'apes-clam-');
        if ($temp === false) {
            return VirusScanResult::unavailable('clamav', 'Could not create a temporary file for scanning.');
        }

        try {
            if (file_put_contents($temp, $contents) === false) {
                return VirusScanResult::unavailable('clamav', 'Could not write the upload for scanning.');
            }

            $process = new Process([$this->binary, '--no-summary', $temp]);
            $process->setTimeout(60);
            $process->run();

            // clamscan: 0 clean, 1 infected, 2 error
            if ($process->getExitCode() === 0) {
                return VirusScanResult::clean('clamav');
            }

            if ($process->getExitCode() === 1) {
                return VirusScanResult::infected('clamav', trim($process->getOutput().' '.$process->getErrorOutput()) ?: 'Infected');
            }

            return VirusScanResult::unavailable(
                'clamav',
                trim($process->getErrorOutput()) ?: 'ClamAV was unavailable or returned an error.',
            );
        } finally {
            @unlink($temp);
        }
    }
}
