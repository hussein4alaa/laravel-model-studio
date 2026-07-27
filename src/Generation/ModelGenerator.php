<?php

namespace G4T\ModelStudio\Generation;

use G4T\ModelStudio\Analysis\ModelScanner;
use G4T\ModelStudio\Analysis\RelationInferrer;
use Illuminate\Support\Str;

/**
 * Renders a complete Eloquent model class from a schema table definition.
 */
class ModelGenerator
{
    protected const META_COLUMNS = ['created_at', 'updated_at', 'deleted_at', 'remember_token'];

    public function __construct(
        protected ModelScanner $scanner,
        protected RelationInferrer $inferrer,
    ) {}

    public function className(string $table): string
    {
        $existing = $this->scanner->forTable($table);

        if ($existing !== null) {
            return class_basename($existing['class']);
        }

        $name = Str::studly(Str::singular($table));
        $fqcn = $this->scanner->namespace() . '\\' . $name;

        // The guessed name may already belong to a model of a different table.
        if (class_exists($fqcn)) {
            $name .= 'Model';
        }

        return $name;
    }

    /**
     * @param  array  $tableDef  schema table definition (from the migration inspector)
     * @return array{class: string, code: string, filename: string}
     */
    public function generate(array $tableDef): array
    {
        $table = $tableDef['name'];
        $class = $this->className($table);
        $relations = $this->inferrer->relationsFor($table);
        $columns = collect($tableDef['columns']);

        $pk = $this->primaryKey($tableDef);
        $softDeletes = $columns->contains(fn ($col) => $col['name'] === 'deleted_at');
        $hasTimestamps = $columns->contains(fn ($col) => $col['name'] === 'created_at')
            && $columns->contains(fn ($col) => $col['name'] === 'updated_at');
        $uuidKey = $pk !== null && in_array($this->columnType($tableDef, $pk), ['uuid', 'ulid', 'string', 'char'], true);

        $imports = ['Illuminate\Database\Eloquent\Factories\HasFactory', 'Illuminate\Database\Eloquent\Model'];
        $traits = ['HasFactory'];

        if ($softDeletes) {
            $imports[] = 'Illuminate\Database\Eloquent\SoftDeletes';
            $traits[] = 'SoftDeletes';
        }

        $body = [];

        // --- properties -------------------------------------------------------
        if ($table !== Str::snake(Str::pluralStudly($class))) {
            $body[] = "    protected \$table = '{$table}';";
        }

        if ($pk !== null && $pk !== 'id') {
            $body[] = "    protected \$primaryKey = '{$pk}';";
        }

        if ($uuidKey) {
            $body[] = '    public $incrementing = false;';
            $body[] = "    protected \$keyType = 'string';";
        }

        if (! $hasTimestamps) {
            $body[] = '    public $timestamps = false;';
        }

        $fillable = $this->fillable($tableDef, $pk);
        if ($fillable !== []) {
            $lines = implode("\n", array_map(fn ($col) => "        '{$col}',", $fillable));
            $body[] = "    protected \$fillable = [\n{$lines}\n    ];";
        }

        $casts = $this->casts($tableDef, $pk);
        if ($casts !== []) {
            $lines = implode("\n", array_map(fn ($cast, $col) => "        '{$col}' => '{$cast}',", $casts, array_keys($casts)));
            $body[] = "    protected \$casts = [\n{$lines}\n    ];";
        }

        // --- relations --------------------------------------------------------
        foreach ($this->relationMethods($relations, $imports) as $method) {
            $body[] = $method;
        }

        sort($imports);
        $imports = array_unique($imports);

        $importLines = implode("\n", array_map(fn ($import) => "use {$import};", $imports));
        $traitLine = '    use ' . implode(', ', $traits) . ';';
        $bodyCode = implode("\n\n", array_merge([$traitLine], $body));
        $namespace = $this->scanner->namespace();

        $code = <<<PHP
<?php

namespace {$namespace};

{$importLines}

class {$class} extends Model
{
{$bodyCode}
}

PHP;

        return [
            'class' => $namespace . '\\' . $class,
            'code' => $code,
            'filename' => $class . '.php',
        ];
    }

    /** @return string[] relation method code blocks */
    protected function relationMethods(array $relations, array &$imports): array
    {
        $methods = [];

        foreach ($relations as $type => $entries) {
            foreach ($entries as $rel) {
                [$returnType, $call, $args] = $this->relationCall($type, $rel);
                $imports[] = 'Illuminate\Database\Eloquent\Relations\\' . $returnType;
                $methods[] = $this->method($rel['name'], $returnType, $call, $args);
            }
        }

        return $methods;
    }

    /**
     * A standalone, paste-ready relation method (FQCN return type, no import needed).
     */
    public function relationSnippet(string $type, array $rel): string
    {
        [$returnType, $call, $args] = $this->relationCall($type, $rel);

        return $this->method($rel['name'], '\Illuminate\Database\Eloquent\Relations\\' . $returnType, $call, $args);
    }

    /** @return array{0: string, 1: string, 2: array} [returnType, call, args] */
    protected function relationCall(string $type, array $rel): array
    {
        switch ($type) {
            case 'belongsTo':
                $args = [$this->relatedClass($rel['table']) . '::class'];
                if ($rel['foreignKey'] !== Str::snake($rel['name']) . '_' . $rel['ownerKey']) {
                    $args[] = "'{$rel['foreignKey']}'";
                    $args[] = "'{$rel['ownerKey']}'";
                }

                return ['BelongsTo', 'belongsTo', $args];

            case 'hasOne':
                return ['HasOne', 'hasOne', [$this->relatedClass($rel['table']) . '::class', "'{$rel['foreignKey']}'"]];

            case 'hasMany':
                return ['HasMany', 'hasMany', [$this->relatedClass($rel['table']) . '::class', "'{$rel['foreignKey']}'"]];

            case 'belongsToMany':
                return ['BelongsToMany', 'belongsToMany', [
                    $this->relatedClass($rel['table']) . '::class',
                    "'{$rel['pivot']}'",
                    "'{$rel['foreignPivotKey']}'",
                    "'{$rel['relatedPivotKey']}'",
                ]];

            default:
                return ['MorphTo', 'morphTo', []];
        }
    }

    protected function method(string $name, string $returnType, string $relation, array $args): string
    {
        $argList = implode(', ', $args);

        return <<<PHP
    public function {$name}(): {$returnType}
    {
        return \$this->{$relation}({$argList});
    }
PHP;
    }

    public function relatedClass(string $table): string
    {
        $existing = $this->scanner->forTable($table);

        return $existing !== null
            ? class_basename($existing['class'])
            : Str::studly(Str::singular($table));
    }

    public function primaryKey(array $tableDef): ?string
    {
        foreach ($tableDef['columns'] as $col) {
            if (! empty($col['autoIncrement'])) {
                return $col['name'];
            }
        }

        foreach ($tableDef['indexes'] as $idx) {
            if ($idx['type'] === 'primary' && count($idx['columns']) === 1) {
                return $idx['columns'][0];
            }
        }

        return in_array('id', array_column($tableDef['columns'], 'name'), true) ? 'id' : null;
    }

    /** @return string[] */
    public function fillable(array $tableDef, ?string $pk): array
    {
        return collect($tableDef['columns'])
            ->reject(fn ($col) => $col['name'] === $pk || in_array($col['name'], self::META_COLUMNS, true))
            ->pluck('name')
            ->values()
            ->all();
    }

    /** @return array<string, string> column => cast */
    public function casts(array $tableDef, ?string $pk): array
    {
        $casts = [];

        foreach ($tableDef['columns'] as $col) {
            if ($col['name'] === $pk || in_array($col['name'], self::META_COLUMNS, true)) {
                continue;
            }

            $cast = match ($col['type']) {
                'boolean' => 'boolean',
                'json', 'jsonb' => 'array',
                'date' => 'date',
                'dateTime', 'dateTimeTz', 'timestamp', 'timestampTz' => 'datetime',
                'decimal' => 'decimal:' . (int) ($col['places'] ?? 2),
                'float', 'double' => 'float',
                default => null,
            };

            if ($cast !== null) {
                $casts[$col['name']] = $cast;
            }
        }

        return $casts;
    }

    protected function columnType(array $tableDef, string $column): ?string
    {
        foreach ($tableDef['columns'] as $col) {
            if ($col['name'] === $column) {
                return $col['type'];
            }
        }

        return null;
    }
}
