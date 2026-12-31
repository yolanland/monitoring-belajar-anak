<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * CorsFilter — Production-ready CORS Filter for Vercel Frontend <-> CodeIgniter 4 Backend
 */
class CorsFilter implements FilterInterface
{
    /**
     * List of strictly allowed origins (production Vercel and local development)
     */
    protected array $allowedOrigins = [
        'https://monitoring-anak-cyan.vercel.app',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:3000',
        'http://localhost:8080',
        'http://localhost',
        'http://127.0.0.1',
    ];

    /**
     * Determines whether the given origin is permitted
     */
    protected function getMatchedOrigin(string $origin): ?string
    {
        $origin = trim($origin);
        if ($origin === '') {
            return null;
        }

        // Check explicit list
        foreach ($this->allowedOrigins as $allowed) {
            if (strcasecmp($origin, $allowed) === 0) {
                return $origin;
            }
        }

        // Allow preview deployments on Vercel: https://*.vercel.app
        if (preg_match('#^https://[a-zA-Z0-9-]+\.vercel\.app$#i', $origin)) {
            return $origin;
        }

        return null;
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        $originHeader = $request->getHeaderLine('Origin');
        $matchedOrigin = $this->getMatchedOrigin($originHeader);

        // Preflight OPTIONS handling
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response = service('response');
            $response->setStatusCode(200);

            if ($matchedOrigin !== null) {
                $response->setHeader('Access-Control-Allow-Origin', $matchedOrigin);
                $response->setHeader('Access-Control-Allow-Credentials', 'true');
                $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
                $response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin');
                $response->setHeader('Access-Control-Max-Age', '7200');
            }

            return $response;
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $originHeader = $request->getHeaderLine('Origin');
        $matchedOrigin = $this->getMatchedOrigin($originHeader);

        if ($matchedOrigin !== null) {
            $response->setHeader('Access-Control-Allow-Origin', $matchedOrigin);
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
            $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            $response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin');
            $response->setHeader('Access-Control-Max-Age', '7200');
        }

        return $response;
    }
}
