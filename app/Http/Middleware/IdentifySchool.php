<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\School;
use Symfony\Component\HttpFoundation\Response;

class IdentifySchool
{
    public function handle(Request $request, Closure $next): Response
    {
        // Get subdomain from host
        $host = $request->getHost();
        $subdomain = $this->extractSubdomain($host);

        // Find school by subdomain
        $school = School::where('subdomain', $subdomain)->first();

        if (!$school && $subdomain !== 'www' && $subdomain !== 'app') {
            return response()->json([
                'message' => 'School not found',
                'subdomain' => $subdomain
            ], 404);
        }

        // Set school in request
        if ($school) {
            $request->merge(['current_school' => $school]);
            app()->instance('current_school', $school);
        }

        return $next($request);
    }

    private function extractSubdomain(string $host): string
    {
        $parts = explode('.', $host);
        
        // Handle local development: subdomain.localhost
        if (count($parts) === 2 && $parts[1] === 'localhost') {
            return $parts[0];
        }
        
        // Handle production: subdomain.domain.com
        if (count($parts) >= 3) {
            return $parts[0];
        }

        return 'main';
    }
}