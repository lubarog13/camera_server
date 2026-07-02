<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class PhotoService
{
    public function __construct(
        private readonly string $uploadDir,
        private readonly Filesystem $filesystem,
    ) {
    }

    public function ensureUploadDir(): void
    {
        if (!$this->filesystem->exists($this->uploadDir)) {
            $this->filesystem->mkdir($this->uploadDir, 0777);
        }
    }

    /**
     * @return list<array{name: string, url: string, date: int, date_formatted?: string}>
     */
    public function listPhotos(int $page = 1, int $limit = 10, bool $withFormattedDate = false): array
    {
        $this->ensureUploadDir();

        $files = $this->scanPhotoFiles();
        $photos = [];

        foreach ($files as $file) {
            $path = $this->uploadDir.'/'.$file;
            $mtime = filemtime($path);
            $photo = [
                'name' => $file,
                'url' => 'uploads/'.$file,
                'date' => $mtime,
            ];
            if ($withFormattedDate) {
                $photo['date_formatted'] = date('d.m.Y H:i:s', $mtime);
            }
            $photos[] = $photo;
        }

        usort($photos, fn (array $a, array $b): int => $b['date'] <=> $a['date']);

        $offset = ($page - 1) * $limit;

        return array_slice($photos, $offset, $limit);
    }

    public function countPhotos(): int
    {
        $this->ensureUploadDir();

        return count($this->scanPhotoFiles());
    }

    public function upload(UploadedFile $file): void
    {
        $this->ensureUploadDir();
        $this->deleteOlderThan(86400);
        // Change directory size limit to 500 MB (500 * 1024 * 1024 bytes)
        $this->checkDirSize(500 * 1024 * 1024);

        if (!@getimagesize($file->getPathname())) {
            throw new \InvalidArgumentException('File is not an image.');
        }

        $extension = strtolower($file->guessExtension() ?? $file->getClientOriginalExtension());
        $newFileName = time().'.'.$extension;
        $file->move($this->uploadDir, $newFileName);
    }

    public function deleteAllButNewest(int $count): void
    {
        $this->ensureUploadDir();

        $files = $this->scanPhotoFiles();
        usort($files, fn (string $a, string $b): int => filemtime($this->uploadDir.'/'.$b) <=> filemtime($this->uploadDir.'/'.$a));

        $toDelete = array_slice($files, 2);
        foreach ($toDelete as $file) {
            $this->filesystem->remove($this->uploadDir.'/'.$file);
        }
    }

    private function deleteOlderThan(int $seconds): void
    {
        $threshold = time() - $seconds;

        foreach ($this->scanPhotoFiles() as $file) {
            $path = $this->uploadDir.'/'.$file;
            if (filemtime($path) < $threshold) {
                $this->filesystem->remove($path);
            }
        }
    }


    private function checkDirSize(int $size): void
    {
        $dirSize = 0;
        $files = $this->scanPhotoFiles();
        foreach ($files as $file) {
            $dirSize += (int) filesize($this->uploadDir.'/'.$file);
        }
        usort($files, fn (string $a, string $b): int => filemtime($this->uploadDir.'/'.$b) <=> filemtime($this->uploadDir.'/'.$a));
        if ($dirSize > $size) {
            $this->deleteAllButNewest(10);
        }
    }

    /**
     * @return list<string>
     */
    private function scanPhotoFiles(): array
    {
        $entries = scandir($this->uploadDir);
        if ($entries === false) {
            return [];
        }

        return array_values(array_filter($entries, fn (string $file): bool => $file !== '.' && $file !== '..'));
    }
}
