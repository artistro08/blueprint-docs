<?php

use Artistro08\BlueprintDocs\Http\Controllers\DocumentationController;
use Illuminate\Support\Facades\Route;

Route::get('blueprint-docs', [DocumentationController::class, 'index'])->name('blueprint-docs.index');
Route::get('blueprint-docs/{id}', [DocumentationController::class, 'show'])->name('blueprint-docs.show');

// Send the documentation collection's default listing (used by the entry
// editor's "save and go to listing" + breadcrumb) to our custom screen.
// Registered before Statamic's core collection routes, so it takes precedence.
Route::get('collections/documentation', fn () => redirect(cp_route('blueprint-docs.index')))
    ->name('blueprint-docs.collection-redirect');
