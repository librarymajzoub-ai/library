<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookImportSessionService
{
    private const ROOT_DIRECTORY = 'book-imports';

    public function createFromUpload(UploadedFile $file): array
    {
        $token = (string) Str::uuid();
        $directory = $this->directory($token);

        Storage::disk('local')->makeDirectory($directory);
        Storage::disk('local')->putFileAs($directory, $file, 'source.pdf');

        $state = [
            'token' => $token,
            'source_type' => 'pdf',
            'status' => 'uploaded',
            'file_name' => $file->getClientOriginalName(),
            'rows' => [],
            'warnings' => [],
            'error' => null,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->save($token, $state);

        return $state;
    }

    public function createFromSpreadsheetUpload(UploadedFile $file, array $rows): array
    {
        $token = (string) Str::uuid();
        $directory = $this->directory($token);
        $extension = strtolower($file->getClientOriginalExtension() ?: 'xlsx');

        Storage::disk('local')->makeDirectory($directory);
        Storage::disk('local')->putFileAs($directory, $file, 'source.' . $extension);

        $state = [
            'token' => $token,
            'source_type' => 'spreadsheet',
            'status' => 'ready',
            'file_name' => $file->getClientOriginalName(),
            'rows' => $rows,
            'warnings' => [],
            'error' => null,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->save($token, $state);

        return $state;
    }

    public function get(string $token): ?array
    {
        $path = $this->statePath($token);

        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        $payload = json_decode((string) Storage::disk('local')->get($path), true);

        return is_array($payload) ? $payload : null;
    }

    public function save(string $token, array $state): array
    {
        $state['token'] = $token;
        $state['updated_at'] = now()->toIso8601String();

        Storage::disk('local')->put(
            $this->statePath($token),
            json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return $state;
    }

    public function updateStatus(string $token, string $status, array $extra = []): array
    {
        $state = $this->get($token);

        if (! is_array($state)) {
            abort(404);
        }

        $state['status'] = $status;

        foreach ($extra as $key => $value) {
            $state[$key] = $value;
        }

        return $this->save($token, $state);
    }

    public function stateAbsolutePath(string $token): string
    {
        return Storage::disk('local')->path($this->statePath($token));
    }

    public function sourcePdfAbsolutePath(string $token): string
    {
        return Storage::disk('local')->path($this->directory($token) . '/source.pdf');
    }

    public function desktopConfigAbsolutePath(): string
    {
        return Storage::disk('local')->path('book-import-desktop/config.json');
    }

    public function protocolLaunchUrl(string $token): string
    {
        $query = http_build_query([
            'input' => $this->sourcePdfAbsolutePath($token),
            'state' => $this->stateAbsolutePath($token),
            'config' => $this->desktopConfigAbsolutePath(),
            'session' => $token,
        ]);

        return 'library-book-import://open?' . $query;
    }

    private function directory(string $token): string
    {
        return self::ROOT_DIRECTORY . '/' . $token;
    }

    private function statePath(string $token): string
    {
        return $this->directory($token) . '/state.json';
    }
}
