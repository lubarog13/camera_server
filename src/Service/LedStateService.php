<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;

class LedStateService
{
    public function __construct(
        private readonly string $stateFile,
        private readonly string $servoStateFile,
        private readonly Filesystem $filesystem,
    ) {
    }

    public function getState(): bool|string
    {
        if (!$this->filesystem->exists($this->stateFile)) {
            return false;
        }

        $state = trim((string) file_get_contents($this->stateFile));
        if ($state === '') {
            return false;
        }

        return $state;
    }

    public function isOn(): bool
    {
        $state = $this->getState();

        return $state === 'true' || $state === true;
    }

    public function setState(string $state): string
    {
        $dir = \dirname($this->stateFile);
        if (!$this->filesystem->exists($dir)) {
            $this->filesystem->mkdir($dir);
        }

        file_put_contents($this->stateFile, $state);

        return $state;
    }

    public function getServoState(): bool|string
    {
        if (!$this->filesystem->exists($this->servoStateFile)) {
            return false;
        }

        $state = trim((string) file_get_contents($this->servoStateFile));
        if ($state === '') {
            return false;
        }

        return $state;
    }

    public function setServoState(string $state): string
    {
        $dir = \dirname($this->servoStateFile);
        if (!$this->filesystem->exists($dir)) {
            $this->filesystem->mkdir($dir);
        }

        file_put_contents($this->servoStateFile, $state);

        return $state;
    }
}
