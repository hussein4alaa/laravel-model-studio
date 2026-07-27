<?php

namespace G4T\ModelStudio\Analysis;

use Illuminate\Support\Str;

/**
 * Infers Eloquent relationships from the schema model produced by
 * g4t/schema-designer's migration inspector.
 *
 * - FK on this table                  -> belongsTo
 * - FK on another table pointing here -> hasMany (hasOne when the FK is unique)
 * - Pivot table (2 FKs, no payload)   -> belongsToMany on both sides
 * - {x}_id + {x}_type column pair     -> morphTo
 */
class RelationInferrer
{
    /** @var array<string, array> */
    protected array $tables;

    /** @param array<string, array> $tables schema tables keyed by name */
    public function __construct(array $tables)
    {
        $this->tables = $tables;
    }

    public function isPivot(string $table): bool
    {
        $def = $this->tables[$table] ?? null;

        if ($def === null || count($def['foreignKeys']) !== 2) {
            return false;
        }

        foreach ($def['foreignKeys'] as $fk) {
            if (count($fk['columns']) !== 1) {
                return false;
            }
        }

        $fkColumns = array_merge(...array_map(fn ($fk) => $fk['columns'], $def['foreignKeys']));
        $meta = ['id', 'uuid', 'created_at', 'updated_at', 'deleted_at'];

        foreach ($def['columns'] as $col) {
            if (! in_array($col['name'], $fkColumns, true) && ! in_array($col['name'], $meta, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{belongsTo: array, hasMany: array, hasOne: array, belongsToMany: array, morphTo: array}
     */
    public function relationsFor(string $table): array
    {
        $relations = ['belongsTo' => [], 'hasMany' => [], 'hasOne' => [], 'belongsToMany' => [], 'morphTo' => []];
        $def = $this->tables[$table] ?? null;

        if ($def === null) {
            return $relations;
        }

        $columnNames = array_column($def['columns'], 'name');
        $morphColumns = [];

        // morphTo: {x}_id + {x}_type pairs
        foreach ($columnNames as $name) {
            if (str_ends_with($name, '_type')) {
                $base = Str::beforeLast($name, '_type');
                if (in_array($base . '_id', $columnNames, true)) {
                    $relations['morphTo'][] = ['name' => Str::camel($base)];
                    $morphColumns[] = $base . '_id';
                    $morphColumns[] = $name;
                }
            }
        }

        // belongsTo: own FKs
        foreach ($def['foreignKeys'] as $fk) {
            if (count($fk['columns']) !== 1 || ! isset($this->tables[$fk['on']]) || in_array($fk['columns'][0], $morphColumns, true)) {
                continue;
            }

            $column = $fk['columns'][0];
            $ownerKey = $fk['references'][0] ?? 'id';
            $name = Str::camel(str_ends_with($column, '_id') ? Str::beforeLast($column, '_id') : $column);

            $relations['belongsTo'][] = [
                'name' => $name,
                'table' => $fk['on'],
                'foreignKey' => $column,
                'ownerKey' => $ownerKey,
            ];
        }

        // hasMany / hasOne / belongsToMany: FKs on other tables pointing here
        foreach ($this->tables as $otherName => $other) {
            if ($otherName === $table) {
                continue;
            }

            $otherIsPivot = $this->isPivot($otherName);

            foreach ($other['foreignKeys'] as $fk) {
                if (count($fk['columns']) !== 1 || $fk['on'] !== $table) {
                    continue;
                }

                if ($otherIsPivot) {
                    $counterpart = $this->pivotCounterpart($otherName, $table);
                    if ($counterpart !== null) {
                        $relations['belongsToMany'][] = [
                            'name' => Str::camel(Str::plural(Str::singular($counterpart['on']))),
                            'table' => $counterpart['on'],
                            'pivot' => $otherName,
                            'foreignPivotKey' => $fk['columns'][0],
                            'relatedPivotKey' => $counterpart['columns'][0],
                        ];
                    }

                    continue;
                }

                $unique = $this->columnIsUnique($other, $fk['columns'][0]);
                $selfReferential = $otherName === $table;

                $entry = [
                    'name' => $unique
                        ? Str::camel(Str::singular($otherName))
                        : Str::camel(Str::plural($otherName)),
                    'table' => $otherName,
                    'foreignKey' => $fk['columns'][0],
                ];

                if (! $selfReferential) {
                    $relations[$unique ? 'hasOne' : 'hasMany'][] = $entry;
                }
            }
        }

        // self-referential parent/children convenience
        foreach ($def['foreignKeys'] as $fk) {
            if ($fk['on'] === $table && ($fk['columns'][0] ?? '') === 'parent_id') {
                $relations['hasMany'][] = ['name' => 'children', 'table' => $table, 'foreignKey' => 'parent_id'];
            }
        }

        foreach ($relations as $type => $entries) {
            $relations[$type] = $this->dedupe($entries);
        }

        return $relations;
    }

    protected function pivotCounterpart(string $pivotTable, string $table): ?array
    {
        foreach ($this->tables[$pivotTable]['foreignKeys'] as $fk) {
            if ($fk['on'] !== $table && count($fk['columns']) === 1 && isset($this->tables[$fk['on']])) {
                return $fk;
            }
        }

        return null;
    }

    protected function columnIsUnique(array $tableDef, string $column): bool
    {
        foreach ($tableDef['indexes'] as $idx) {
            if ($idx['type'] === 'unique' && $idx['columns'] === [$column]) {
                return true;
            }
        }

        return false;
    }

    protected function dedupe(array $entries): array
    {
        $seen = [];
        $result = [];

        foreach ($entries as $entry) {
            if (isset($seen[$entry['name']])) {
                continue;
            }
            $seen[$entry['name']] = true;
            $result[] = $entry;
        }

        return $result;
    }
}
