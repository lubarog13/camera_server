<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;

class LedStateService
{
    private const PRIORITIES = [
        'low' => 0,
        'normal' => 1,
        'high' => 2,
    ];

    public function __construct(
        private readonly string $stateFile,
        private readonly string $servoStateFile,
        private readonly string $temperatureFile,
        private readonly Filesystem $filesystem,
    ) {
    }

    public function getState(): bool|string
    {
        $data = $this->readStateFile();
        if ($data === null) {
            return false;
        }

        return $data['state'];
    }

    public function getPriority(): string
    {
        $data = $this->readStateFile();

        return $data['priority'] ?? 'low';
    }

    public function isOn(): bool
    {
        $state = $this->getState();

        return $state === 'true' || $state === true;
    }

    /**
     * @param string $priority low|normal|high|reset (reset всегда пишет и сбрасывает приоритет в low)
     */
    public function setState(string $state, string $priority = 'normal'): string
    {
        $forceWrite = $priority === 'reset';
        if ($forceWrite) {
            $priority = 'low';
        }

        if (!isset(self::PRIORITIES[$priority])) {
            $priority = 'normal';
        }

        if (!$forceWrite) {
            $current = $this->readStateFile();
            if ($current !== null) {
                $storedLevel = self::PRIORITIES[$current['priority']] ?? 0;
                $incomingLevel = self::PRIORITIES[$priority];
                if ($storedLevel > $incomingLevel) {
                    return $current['state'];
                }
            }
        }

        $dir = \dirname($this->stateFile);
        if (!$this->filesystem->exists($dir)) {
            $this->filesystem->mkdir($dir);
        }

        file_put_contents($this->stateFile, $state . ' ' . $priority);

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

    public function getTemperature(): string
    {
        if (!$this->filesystem->exists($this->temperatureFile)) {
            return '';
        }

        $state = trim((string) file_get_contents($this->temperatureFile));
        if ($state === '') {
            return '';
        }

        return $state;
    }

    public function setTemperature(string|float $temperature): string
    {
        $dir = \dirname($this->temperatureFile);
        if (!$this->filesystem->exists($dir)) {
            $this->filesystem->mkdir($dir);
        }

        file_put_contents($this->temperatureFile, (string) (float) $temperature);

        return (string) (float) $temperature;
    }

    /**
     * @return array{state: string, priority: string}|null
     */
    private function readStateFile(): ?array
    {
        if (!$this->filesystem->exists($this->stateFile)) {
            return null;
        }

        $raw = trim((string) file_get_contents($this->stateFile));
        if ($raw === '') {
            return null;
        }

        $parts = preg_split('/\s+/', $raw, 2);
        $state = $parts[0];
        $priority = $parts[1] ?? 'low';

        // поддержка старого формата с числовым приоритетом
        if (is_numeric($priority)) {
            $map = array_flip(self::PRIORITIES);
            $priority = $map[(int) $priority] ?? 'low';
        }

        if (!isset(self::PRIORITIES[$priority])) {
            $priority = 'low';
        }

        return [
            'state' => $state,
            'priority' => $priority,
        ];
    }
}
