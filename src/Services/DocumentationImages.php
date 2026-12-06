<?php

namespace Syntadox\Docs\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentationImages
{
    public function diskName(): string
    {
        return (string) config('syntadox.images.disk', 'public');
    }

    public function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    public function rootPath(): string
    {
        return trim((string) config('syntadox.images.path', 'syntadox'), '/');
    }

    public function usesDiskUrls(): bool
    {
        return (string) config('syntadox.images.delivery', 'route') === 'disk';
    }

    public function url(string $path): string
    {
        $path = $this->normalizePath($path);

        if ($this->usesDiskUrls()) {
            return $this->disk()->url($path);
        }

        return $this->routeUrl($path);
    }

    /**
     * @return list<string>
     */
    public function fileUrls(string $path): array
    {
        $path = $this->normalizePath($path);
        $urls = [$this->url($path)];

        if ($path === '') {
            return $urls;
        }

        $diskUrl = $this->disk()->url($path);
        $urls[] = $diskUrl;

        $diskPath = parse_url($diskUrl, PHP_URL_PATH);

        if (is_string($diskPath) && $diskPath !== '') {
            $urls[] = $diskPath;
        }

        $routeUrl = $this->routeUrl($path);
        $urls[] = $routeUrl;
        $urls[] = url($routeUrl);

        return array_values(array_unique(array_filter($urls)));
    }

    public function contentContainsFile(string $content, string $path): bool
    {
        foreach ($this->fileUrls($path) as $url) {
            if (str_contains($content, $url)) {
                return true;
            }
        }

        return false;
    }

    public function replaceFileUrl(string $content, string $fromPath, string $toPath): string
    {
        $toUrl = $this->url($toPath);

        foreach ($this->fileUrls($fromPath) as $fromUrl) {
            $content = str_replace($fromUrl, $toUrl, $content);
        }

        return $content;
    }

    public function rewriteLegacyUrls(string $content): string
    {
        if ($content === '' || $this->usesDiskUrls()) {
            return $content;
        }

        $root = $this->rootPath();
        $toPrefix = rtrim($this->url($root), '/').'/';
        $fromPrefixes = [];

        foreach ($this->fileUrls($root) as $fromUrl) {
            $fromPrefix = rtrim($fromUrl, '/').'/';

            if ($fromPrefix === $toPrefix) {
                continue;
            }

            $fromPrefixes[] = $fromPrefix;
        }

        usort(
            $fromPrefixes,
            fn (string $a, string $b): int => strlen($b) <=> strlen($a)
        );

        foreach (array_unique($fromPrefixes) as $fromPrefix) {
            $content = str_replace($fromPrefix, $toPrefix, $content);
        }

        return $content;
    }

    public function response(string $path): StreamedResponse
    {
        abort_unless(config('syntadox.images.enabled', true), 404);

        $path = $this->normalizePath($path);

        abort_unless($this->isServablePath($path), 404);
        abort_unless($this->disk()->exists($path), 404);

        $headers = [
            'Cache-Control' => $this->isEphemeralPath($path)
                ? 'no-store, no-cache, must-revalidate, max-age=0'
                : 'public, max-age=31536000, immutable',
        ];

        return $this->disk()->response($path, basename($path), $headers);
    }

    public function isServablePath(string $path): bool
    {
        $path = $this->normalizePath($path);

        if ($path === '' || ! $this->isManagedPath($path)) {
            return false;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $allowed = array_map(
            'strtolower',
            array_filter((array) config(
                'syntadox.images.allowed_extensions',
                ['jpg', 'jpeg', 'png', 'webp', 'gif']
            ))
        );

        return $extension !== '' && in_array($extension, $allowed, true);
    }

    public function isManagedPath(string $path): bool
    {
        $path = $this->normalizePath($path);
        $root = $this->rootPath();

        return $path === $root || str_starts_with($path.'/', $root.'/');
    }

    public function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', rawurldecode($path));
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                return '';
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    public function deleteDirectoryAndPrune(string $path, string $stopPath): void
    {
        $path = $this->normalizePath($path);
        $this->disk()->deleteDirectory($path);
        $this->removeEmptyDirectories($path, $stopPath);
    }

    public function removeEmptyDirectories(string $startPath, string $stopPath): void
    {
        $startPath = $this->normalizePath($startPath);
        $stopPath = $this->normalizePath($stopPath);

        $this->deleteEmptyDescendants($startPath);

        $current = $startPath;

        while (
            $current !== ''
            && $current !== $stopPath
            && str_starts_with($current.'/', $stopPath.'/')
        ) {
            if (! $this->directoryIsEmpty($current)) {
                break;
            }

            $this->disk()->deleteDirectory($current);
            $current = $this->parentDirectory($current);
        }
    }

    public function directoryIsEmpty(string $path): bool
    {
        $path = $this->normalizePath($path);

        if (! $this->locationExists($path)) {
            return true;
        }

        return $this->disk()->files($path) === []
            && $this->disk()->directories($path) === [];
    }

    /**
     * @return list<string>
     */
    public function files(string $path): array
    {
        $path = $this->normalizePath($path);

        if (! $this->locationExists($path)) {
            return [];
        }

        return $this->disk()->files($path);
    }

    /**
     * @return list<string>
     */
    public function directories(string $path): array
    {
        $path = $this->normalizePath($path);

        if (! $this->locationExists($path)) {
            return [];
        }

        return $this->disk()->directories($path);
    }

    public function parentDirectory(string $path): string
    {
        $path = $this->normalizePath($path);

        if (! str_contains($path, '/')) {
            return '';
        }

        return Str::beforeLast($path, '/');
    }

    private function locationExists(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        $disk = $this->disk();

        return $disk->exists($path) || $disk->directoryExists($path);
    }

    private function deleteEmptyDescendants(string $path): void
    {
        $path = $this->normalizePath($path);

        if (! $this->locationExists($path)) {
            return;
        }

        foreach ($this->directories($path) as $child) {
            $this->deleteEmptyDescendants($child);

            if ($this->directoryIsEmpty($child)) {
                $this->disk()->deleteDirectory($child);
            }
        }
    }

    private function isEphemeralPath(string $path): bool
    {
        $root = $this->rootPath();

        return str_starts_with($path, $root.'/_tmp/')
            || str_starts_with($path, $root.'/_drafts/');
    }

    private function routeUrl(string $path): string
    {
        $placeholder = '__syntadox_image__';
        $encoded = collect(explode('/', $path))
            ->filter()
            ->map(fn (string $segment): string => rawurlencode($segment))
            ->implode('/');

        return str_replace(
            $placeholder,
            $encoded,
            route('syntadox.images.show', ['path' => $placeholder], false)
        );
    }
}
