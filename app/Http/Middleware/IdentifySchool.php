<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifySchool
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
   public function handle(Request $request, Closure $next)
    {
        // Get subdomain
        $host = $request->getHost(); // e.g., school1.localhost
        $subdomain = explode('.', $host)[0];

        // Find school
        $school = School::where('subdomain', $subdomain)->first();

        if (!$school) {
            abort(404, 'School not found');
        }

        // Share school globally (for controllers, views)
        app()->instance('currentSchool', $school);

        return $next($request);
    }
}
