<?php

namespace Modules\Agreements\VirusScan;

final class VirusScanResult
{
    public const STATUS_CLEAN = 'clean';

    public const STATUS_INFECTED = 'infected';

    public const STATUS_UNAVAILABLE = 'unavailable';

    public function __construct(
        public readonly string $status,
        public readonly string $engine,
        public readonly string $detail,
    ) {}

    public static function clean(string $engine, string $detail = 'clean'): self
    {
        return new self(self::STATUS_CLEAN, $engine, $detail);
    }

    public static function infected(string $engine, string $detail): self
    {
        return new self(self::STATUS_INFECTED, $engine, $detail);
    }

    public static function unavailable(string $engine, string $detail): self
    {
        return new self(self::STATUS_UNAVAILABLE, $engine, $detail);
    }

    public function isClean(): bool
    {
        return $this->status === self::STATUS_CLEAN;
    }

    public function shouldReject(bool $scanRequired): bool
    {
        if ($this->status === self::STATUS_INFECTED) {
            return true;
        }

        return $this->status === self::STATUS_UNAVAILABLE && $scanRequired;
    }
}
