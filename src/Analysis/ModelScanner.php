<?php

namespace G4T\ModelStudio\Analysis;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use Symfony\Component\Finder\SplFileInfo;
use Throwable;

/**
 * Discovers existing Eloquent models and maps them to their tables.
 */
class ModelScanner
{
    /** @var array<string, array{class: string, table: string, file: string}>|null keyed by table */
    protected ?array $cache = null;

    public function modelsPath(): string
    {
        return config('model-studio.models_path') ?: app_path('Models');
    }

    public function namespace(): string
    {
        return rtrim(config('model-studio.models_namespace', 'App\\Models'), '\\');
    }

    /**
     * @return array<string, array{class: string, table: string, file: string}> keyed by table name
     */
    public function byTable(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $map = [];
        $path = $this->modelsPath();

        if (! File::isDirectory($path)) {
            return $this->cache = [];
        }

        foreach (File::allFiles($path) as $file) {
            $class = $this->classFromFile($file, $path);

            if ($class === null || ! class_exists($class)) {
                continue;
            }

            try {
                $reflection = new ReflectionClass($class);

                if (! $reflection->isSubclassOf(Model::class) || $reflection->isAbstract()) {
                    continue;
                }

                /** @var Model $instance */
                $instance = $reflection->newInstance();
                $map[$instance->getTable()] = [
                    'class' => $class,
                    'table' => $instance->getTable(),
                    'file' => $file->getPathname(),
                ];
            } catch (Throwable) {
                continue;
            }
        }

        return $this->cache = $map;
    }

    public function forTable(string $table): ?array
    {
        return $this->byTable()[$table] ?? null;
    }

    public function instance(string $table): ?Model
    {
        $entry = $this->forTable($table);

        if ($entry === null) {
            return null;
        }

        try {
            return new $entry['class'];
        } catch (Throwable) {
            return null;
        }
    }

    protected function classFromFile(SplFileInfo $file, string $basePath): ?string
    {
        if ($file->getExtension() !== 'php') {
            return null;
        }

        $relative = trim(str_replace($basePath, '', $file->getPath()), DIRECTORY_SEPARATOR);
        $namespace = $this->namespace() . ($relative ? '\\' . str_replace(DIRECTORY_SEPARATOR, '\\', $relative) : '');

        return $namespace . '\\' . $file->getBasename('.php');
    }
}
