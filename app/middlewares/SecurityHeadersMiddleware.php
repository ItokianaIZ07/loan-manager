<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;
use Tracy\Debugger;
use app\services\NavigationTrail;

class SecurityHeadersMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}
	
	public function before(array $params): void
	{
        // Génère un nonce aléatoire unique à chaque requête (32 caractères hexadécimaux)
        $nonce = bin2hex(random_bytes(16));

        // Stocke le nonce sur l'instance Flight pour y accéder dans les routes / vues
        $this->app->set('csp_nonce', $nonce);

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $this->app->response()
            ->header('Content-Security-Policy', $csp)
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('X-Frame-Options', 'DENY')
            ->header('Referrer-Policy', 'strict-origin-whe	n-cross-origin');

		NavigationTrail::record(
		$_SERVER['REQUEST_URI'] ?? '/',
		$_SERVER['REQUEST_METHOD'] ?? 'GET'
        );
		// $nonce = $this->app->get('csp_nonce');

		// // development mode to execute Tracy debug bar CSS
		// $tracyCssBypass = "'nonce-{$nonce}'";
		// if(Debugger::$showBar === true) {
		// 	$tracyCssBypass = ' \'unsafe-inline\'';
		// }

		// $csp = "default-src 'self'; script-src 'self' 'nonce-{$nonce}' 'strict-dynamic'; style-src 'self' {$tracyCssBypass}; img-src 'self' data:;";
		// $this->app->response()->header('X-Frame-Options', 'SAMEORIGIN');
		// $this->app->response()->header("Content-Security-Policy", $csp);
		// $this->app->response()->header('X-XSS-Protection', '1; mode=block');
		// $this->app->response()->header('X-Content-Type-Options', 'nosniff');
		// $this->app->response()->header('Referrer-Policy', 'no-referrer-when-downgrade');
		// $this->app->response()->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
		// $this->app->response()->header('Permissions-Policy', 'geolocation=()');
	}
}