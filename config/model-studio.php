<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled
    |--------------------------------------------------------------------------
    | When null, the studio is available in every environment except
    | production. Set MODEL_STUDIO_ENABLED=true/false to force it.
    */
    'enabled' => env('MODEL_STUDIO_ENABLED'),

    /*
    |--------------------------------------------------------------------------
    | Route path & middleware
    |--------------------------------------------------------------------------
    */
    'path' => env('MODEL_STUDIO_PATH', 'model-studio'),

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Models location
    |--------------------------------------------------------------------------
    */
    'models_path' => null,      // defaults to app_path('Models')

    'models_namespace' => 'App\\Models',

    /*
    |--------------------------------------------------------------------------
    | Tables to ignore
    |--------------------------------------------------------------------------
    | Framework/bookkeeping tables that shouldn't get models.
    */
    'ignore_tables' => [
        'migrations',
        'failed_jobs',
        'jobs',
        'job_batches',
        'password_resets',
        'password_reset_tokens',
        'personal_access_tokens',
        'sessions',
        'cache',
        'cache_locks',
        // spatie/laravel-permission internals
        'model_has_permissions',
        'model_has_roles',
        'role_has_permissions',
    ],

];
