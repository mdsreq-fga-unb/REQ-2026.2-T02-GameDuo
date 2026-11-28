<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// RN05 / achado 44: conta de prestador antiga, sem o perfil, não publica oferta nem abre agenda.
// O front leva a pessoa para /perfil-prestador quando recebe 'completar_perfil'.
class GarantirPerfilCompleto
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->provedor?->perfilCompleto()) {
            return response()->json([
                'message' => 'Complete seu perfil de prestador (apresentação, jogos, modalidades, formatos e idiomas) antes de publicar ofertas ou abrir a agenda.',
                'completar_perfil' => true,
            ], 403);
        }

        return $next($request);
    }
}
