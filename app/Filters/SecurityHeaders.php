<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Security headers on every answer of the site:
 * - HSTS: after one visit over HTTPS the browser never uses plain HTTP for the site again (a login cookie cannot
 *   leave unencrypted on a public Wi-Fi). Only sent over HTTPS, as the standard requires. No includeSubDomains:
 *   other subdomains are not checked to be HTTPS-only.
 * - the site cannot be shown inside another site's frame (clickjacking on the admin);
 * - the browser does not guess file types (an uploaded file is never run as a script);
 * - links to other sites get only the domain, not the full address (no ids or tokens in the Referer).
 */
class SecurityHeaders implements FilterInterface
{
    public const HSTS_MAX_AGE = 31536000; // one year

    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (method_exists($request, 'isSecure') && $request->isSecure()) {
            $response->setHeader('Strict-Transport-Security', 'max-age=' . self::HSTS_MAX_AGE);
        }
        $response->setHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->setHeader('X-Content-Type-Options', 'nosniff');
        $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        return $response;
    }
}
