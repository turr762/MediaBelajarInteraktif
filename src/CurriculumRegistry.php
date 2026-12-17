<?php
declare(strict_types=1);

namespace MediaBelajar;

final class CurriculumRegistry
{
    private string $dataDir;

    public function __construct(?string $dataDir = null)
    {
        $this->dataDir = $dataDir ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
    }

    public function getTracks(): array
    {
        $tracksFile = $this->dataDir . DIRECTORY_SEPARATOR . 'tracks.php';
        if (!is_file($tracksFile)) {
            return [];
        }
        $tracks = require $tracksFile;
        return is_array($tracks) ? $tracks : [];
    }

    public function getTrackCurriculum(string $trackId): ?array
    {
        $safeTrackId = preg_replace('/[^a-z0-9_-]/', '', strtolower($trackId));
        if ($safeTrackId === '' || $safeTrackId !== $trackId) {
            return null;
        }

        $file = $this->dataDir . DIRECTORY_SEPARATOR . 'curriculum' . DIRECTORY_SEPARATOR . $safeTrackId . '.php';
        if (!is_file($file)) {
            return null;
        }

        $curriculum = require $file;
        return is_array($curriculum) ? $curriculum : null;
    }

    public function findLesson(string $trackId, string $lessonId): ?array
    {
        $curriculum = $this->getTrackCurriculum($trackId);
        if ($curriculum === null || empty($curriculum['parts'])) {
            return null;
        }

        foreach ($curriculum['parts'] as $part) {
            if (empty($part['lessons'])) {
                continue;
            }
            foreach ($part['lessons'] as $lesson) {
                if (($lesson['id'] ?? '') === $lessonId) {
                    return [
                        'part_id' => $part['id'] ?? '',
                        'part_title' => $part['title'] ?? '',
                        'lesson' => $lesson,
                    ];
                }
            }
        }

        return null;
    }
}
