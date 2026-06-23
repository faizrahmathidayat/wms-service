<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SwaggerBasicAuth
{
    public function handle(Request $request, Closure $next)
    {
        $user = config('l5-swagger.defaults.basic_auth.user');
        $pass = config('l5-swagger.defaults.basic_auth.password');

        if ($request->getUser() !== $user || $request->getPassword() !== $pass) {
            return response('Unauthorized', 401, [
                'WWW-Authenticate' => 'Basic realm="API Documentation"',
            ]);
        }

        return $next($request);
    }
}
