<?php

namespace G4T\ModelStudio\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureEnabled
{
    public function handle(Request $request, Closure $next)
    {
        $enabled = config('model-studio.enabled');

        if ($enabled === null) {
            $enabled = ! app()->environment('production');
        }

        abort_unless(
            filter_var($enabled, FILTER_VALIDATE_BOOL),
            403,
            'Model Studio is disabled. Set MODEL_STUDIO_ENABLED=true to enable it.'
        );

        return $next($request);
    }
}
