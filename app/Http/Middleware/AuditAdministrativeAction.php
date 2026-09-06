<?php

namespace App\Http\Middleware;

use App\Domain\Audit\Services\AuditLogger;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuditAdministrativeAction
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true) || $response->getStatusCode() >= 400) {
            return $response;
        }

        $name = (string) $request->route()?->getName();
        if ($name === '' || str_starts_with($name, 'admin.participants.')) {
            return $response;
        }
        $subject = collect($request->route()?->parameters() ?? [])->first(fn ($value) => $value instanceof Model);
        $this->audit->record($request->user(), $name, $subject, $request->except(['_token', '_method', 'password', 'password_confirmation', 'file']));

        return $response;
    }
}
