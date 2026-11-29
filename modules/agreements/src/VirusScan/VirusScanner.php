<?php

namespace Modules\Agreements\VirusScan;

interface VirusScanner
{
    /**
     * Scan file contents before they are kept on the private disk.
     */
    public function scan(string $contents, string $filename): VirusScanResult;
}
