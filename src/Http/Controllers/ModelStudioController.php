<?php

namespace G4T\ModelStudio\Http\Controllers;

use G4T\ModelStudio\Analysis\DriftAnalyzer;
use G4T\ModelStudio\Analysis\ModelScanner;
use G4T\ModelStudio\Analysis\RelationInferrer;
use G4T\ModelStudio\Generation\ModelGenerator;
use G4T\SchemaDesigner\Inspection\MigrationInspector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;

class ModelStudioController extends Controller
{
    public function index()
    {
        return view('model-studio::studio');
    }

    public function state(MigrationInspector $inspector, ModelScanner $scanner): JsonResponse
    {
        [$tables, $warnings] = $this->schema($inspector);
        $inferrer = new RelationInferrer($tables);
        $generator = new ModelGenerator($scanner, $inferrer);
        $drift = new DriftAnalyzer($generator, $inferrer);

        $entries = [];
        foreach ($tables as $name => $def) {
            $existing = $scanner->forTable($name);
            $entry = [
                'table' => $name,
                'class' => $existing['class'] ?? null,
                'suggestedClass' => $scanner->namespace() . '\\' . $generator->className($name),
                'isPivot' => $inferrer->isPivot($name),
                'columns' => count($def['columns']),
                'drift' => null,
            ];

            if ($existing === null) {
                $entry['status'] = $entry['isPivot'] ? 'pivot' : 'missing';
            } else {
                $model = $scanner->instance($name);
                $report = $model ? $drift->analyze($def, $model) : null;
                $entry['drift'] = $report;
                $entry['status'] = ($report === null || $report['clean']) ? 'synced' : 'drift';
            }

            $entries[] = $entry;
        }

        return response()->json([
            'tables' => $entries,
            'warnings' => $warnings,
            'modelsPath' => $scanner->modelsPath(),
            'namespace' => $scanner->namespace(),
        ]);
    }

    public function generate(Request $request, MigrationInspector $inspector, ModelScanner $scanner): JsonResponse
    {
        $validated = $request->validate([
            'table' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z_][a-zA-Z0-9_]*$/'],
            'write' => ['boolean'],
        ]);

        [$tables] = $this->schema($inspector);

        if (! isset($tables[$validated['table']])) {
            return response()->json(['message' => "Table '{$validated['table']}' was not found in the migrations."], 422);
        }

        $generator = new ModelGenerator($scanner, new RelationInferrer($tables));
        $result = $generator->generate($tables[$validated['table']]);

        if (! $request->boolean('write')) {
            return response()->json(['preview' => true] + $result);
        }

        $existing = $scanner->forTable($validated['table']);
        if ($existing !== null) {
            return response()->json(['message' => "A model for '{$validated['table']}' already exists ({$existing['class']}). Model Studio never overwrites hand-written models."], 422);
        }

        $path = $scanner->modelsPath();
        File::ensureDirectoryExists($path);
        $file = $path . DIRECTORY_SEPARATOR . $result['filename'];

        if (File::exists($file)) {
            return response()->json(['message' => "{$result['filename']} already exists."], 422);
        }

        File::put($file, $result['code']);

        return response()->json(['written' => true, 'file' => $result['filename']] + $result);
    }

    public function generateAll(Request $request, MigrationInspector $inspector, ModelScanner $scanner): JsonResponse
    {
        $request->validate(['includePivots' => ['boolean']]);

        [$tables] = $this->schema($inspector);
        $inferrer = new RelationInferrer($tables);
        $generator = new ModelGenerator($scanner, $inferrer);

        $written = [];
        $skipped = 0;

        foreach ($tables as $name => $def) {
            if ($scanner->forTable($name) !== null) {
                continue;
            }

            if ($inferrer->isPivot($name) && ! $request->boolean('includePivots')) {
                $skipped++;

                continue;
            }

            $result = $generator->generate($def);
            $path = $scanner->modelsPath();
            File::ensureDirectoryExists($path);
            $file = $path . DIRECTORY_SEPARATOR . $result['filename'];

            if (File::exists($file)) {
                $skipped++;

                continue;
            }

            File::put($file, $result['code']);
            $written[] = $result['filename'];
        }

        return response()->json(['written' => $written, 'skipped' => $skipped]);
    }

    /** @return array{0: array<string, array>, 1: array} [tables minus ignored, warnings] */
    protected function schema(MigrationInspector $inspector): array
    {
        $result = $inspector->inspect();
        $ignored = config('model-studio.ignore_tables', []);

        return [array_diff_key($result['tables'], array_flip($ignored)), $result['warnings']];
    }
}
