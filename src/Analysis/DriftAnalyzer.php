<?php

namespace G4T\ModelStudio\Analysis;

use G4T\ModelStudio\Generation\ModelGenerator;
use Illuminate\Database\Eloquent\Model;

/**
 * Compares an existing model against the schema parsed from migrations and
 * reports what's missing: fillable entries, casts, and relation methods.
 */
class DriftAnalyzer
{
    public function __construct(
        protected ModelGenerator $generator,
        protected RelationInferrer $inferrer,
    ) {}

    /**
     * @return array{
     *     missingFillable: string[], staleFillable: string[],
     *     missingCasts: array<string, string>, missingRelations: array,
     *     unguarded: bool, clean: bool
     * }
     */
    public function analyze(array $tableDef, Model $model): array
    {
        $pk = $this->generator->primaryKey($tableDef);
        $columnNames = array_column($tableDef['columns'], 'name');

        // Models using the guarded-array style intentionally keep fillable empty.
        $unguarded = $model->getFillable() === [] && $model->getGuarded() !== ['*'];

        $missingFillable = $unguarded
            ? []
            : array_values(array_diff($this->generator->fillable($tableDef, $pk), $model->getFillable()));

        $staleFillable = array_values(array_diff($model->getFillable(), $columnNames));

        $expectedCasts = $this->generator->casts($tableDef, $pk);
        $actualCasts = $model->getCasts();
        $missingCasts = array_diff_key($expectedCasts, $actualCasts);

        $missingRelations = [];
        foreach ($this->inferrer->relationsFor($tableDef['name']) as $type => $entries) {
            foreach ($entries as $rel) {
                if (! method_exists($model, $rel['name'])) {
                    $missingRelations[] = array_merge($rel, [
                        'type' => $type,
                        'code' => $this->generator->relationSnippet($type, $rel),
                    ]);
                }
            }
        }

        return [
            'missingFillable' => $missingFillable,
            'staleFillable' => $staleFillable,
            'missingCasts' => $missingCasts,
            'missingRelations' => $missingRelations,
            'unguarded' => $unguarded,
            'clean' => $missingFillable === [] && $staleFillable === [] && $missingCasts === [] && $missingRelations === [],
        ];
    }
}
