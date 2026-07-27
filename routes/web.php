<?php

use G4T\ModelStudio\Http\Controllers\ModelStudioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ModelStudioController::class, 'index'])->name('model-studio.index');

Route::get('/api/state', [ModelStudioController::class, 'state'])->name('model-studio.state');
Route::post('/api/models', [ModelStudioController::class, 'generate'])->name('model-studio.generate');
Route::post('/api/models/all', [ModelStudioController::class, 'generateAll'])->name('model-studio.generate-all');
