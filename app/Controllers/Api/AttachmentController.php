<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Attachment;
use App\Models\Task;

final class AttachmentController extends Controller
{
    public function store(string $taskId): void
    {
        $this->requireCsrf();

        $userId = (int) Auth::id();
        if (! Task::find($userId, (int) $taskId)) {
            $this->json(['message' => 'Task not found.'], 404);
            return;
        }

        if (! empty($_FILES['image']['tmp_name'])) {
            $file = $_FILES['image'];
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ! is_uploaded_file($file['tmp_name'])) {
                $this->json(['message' => 'Image upload failed. Try another file.'], 422);
                return;
            }

            $maxBytes = 5 * 1024 * 1024;
            if ((int) ($file['size'] ?? 0) > $maxBytes) {
                $this->json(['message' => 'Image must be 5 MB or smaller.'], 422);
                return;
            }

            $mime = mime_content_type($file['tmp_name']) ?: '';
            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
            ];
            if (! isset($allowedTypes[$mime])) {
                $this->json(['message' => 'Only JPG, PNG, GIF, or WebP images are allowed.'], 422);
                return;
            }

            $safeName = bin2hex(random_bytes(12)) . '.' . $allowedTypes[$mime];
            $dir = BASE_PATH . '/public/uploads/' . $userId;
            if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
                $this->json(['message' => 'Upload directory could not be prepared.'], 500);
                return;
            }

            if (! is_writable($dir)) {
                @chmod($dir, 0775);
            }
            if (! is_writable($dir)) {
                $this->json(['message' => 'Upload directory is not writable.'], 500);
                return;
            }

            $target = $dir . '/' . $safeName;
            if (! move_uploaded_file($file['tmp_name'], $target)) {
                $this->json(['message' => 'Image could not be saved.'], 500);
                return;
            }

            $attachment = Attachment::create($userId, (int) $taskId, [
                'type' => 'image',
                'path' => '/uploads/' . $userId . '/' . $safeName,
                'original_name' => $file['name'],
                'mime_type' => $mime,
            ]);

            $this->json(['attachment' => $attachment], 201);
            return;
        }

        $url = trim((string) ($_POST['url'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($url !== '' && ! filter_var($url, FILTER_VALIDATE_URL)) {
            $this->json(['message' => 'Enter a valid attachment URL.'], 422);
            return;
        }

        if ($url === '' && $note === '') {
            $this->json(['message' => 'Add an image, link, or note.'], 422);
            return;
        }

        $attachment = Attachment::create($userId, (int) $taskId, [
            'type' => $url !== '' ? 'link' : 'note',
            'url' => $url !== '' ? $url : null,
            'note' => $note !== '' ? $note : null,
        ]);

        $this->json(['attachment' => $attachment], 201);
    }

    public function destroy(string $id): void
    {
        $this->requireCsrf();
        $deleted = Attachment::delete((int) Auth::id(), (int) $id);
        $this->json(['deleted' => $deleted], $deleted ? 200 : 404);
    }
}
