<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\JogoRequest;
use App\Models\CatalogoJogo;
use App\Models\Oferta;
use App\Models\Provedor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

// RF50: o admin cadastra, edita, ativa/desativa e exclui jogos (só os que nenhuma oferta usa).
class AdminJogoController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'jogos' => CatalogoJogo::orderBy('nome')->get()->map->resumo(),
        ]);
    }

    public function store(JogoRequest $request): JsonResponse
    {
        $dados = $request->validated();

        if (CatalogoJogo::comNome($dados['nome'])->exists()) {
            return $this->nomeRepetido();
        }

        try {
            $jogo = CatalogoJogo::create($dados);
        } catch (UniqueConstraintViolationException) {
            // dois cadastros iguais ao mesmo tempo passaram pela checagem acima
            return $this->nomeRepetido();
        }

        return response()->json([
            'message' => 'Jogo salvo com sucesso!',
            'jogo' => $jogo->resumo(),
        ], 201);
    }

    public function update(JogoRequest $request, int $id): JsonResponse
    {
        $jogo = CatalogoJogo::find($id);

        if (! $jogo) {
            return response()->json(['message' => 'Jogo não encontrado.'], 404);
        }

        $dados = $request->validated();

        if (CatalogoJogo::comNome($dados['nome'])->whereKeyNot($jogo->id)->exists()) {
            return $this->nomeRepetido();
        }

        try {
            // O4: ofertas e perfis guardam o nome do jogo; renomear leva o nome novo junto,
            // senão as ofertas ficam com o nome antigo e somem do filtro do catálogo.
            // A contratação guarda o nome do momento e não muda.
            DB::transaction(function () use ($jogo, $dados) {
                $antigo = $jogo->nome;
                $jogo->update($dados);

                if ($antigo !== $jogo->nome) {
                    Oferta::where('jogo', $antigo)->update(['jogo' => $jogo->nome]);
                    Provedor::whereNotNull('jogos')->get()->each(function (Provedor $provedor) use ($antigo, $jogo) {
                        $jogos = collect($provedor->jogos);
                        if ($jogos->contains('jogo', $antigo)) {
                            $provedor->update(['jogos' => $jogos->map(fn ($j) => ($j['jogo'] ?? null) === $antigo ? [...$j, 'jogo' => $jogo->nome] : $j)->all()]);
                        }
                    });
                }
            });
        } catch (UniqueConstraintViolationException) {
            return $this->nomeRepetido();
        }

        return response()->json([
            'message' => 'Jogo salvo com sucesso!',
            'jogo' => $jogo->resumo(),
        ]);
    }

    // Só exclui jogo que nenhuma oferta usa (ex.: cadastrado por engano).
    // Oferta.jogo guarda o nome do jogo, então apagar um jogo em uso deixaria ofertas órfãs.
    public function destroy(int $id): JsonResponse
    {
        $jogo = CatalogoJogo::find($id);

        if (! $jogo) {
            return response()->json(['message' => 'Jogo não encontrado.'], 404);
        }

        $ofertas = Oferta::where('jogo', $jogo->nome)->count();

        if ($ofertas > 0) {
            return response()->json([
                'message' => "Este jogo é usado em {$ofertas} oferta(s) e não pode ser excluído. Desative-o para tirá-lo do catálogo.",
            ], 409);
        }

        $jogo->delete();

        return response()->json([
            'message' => 'Jogo excluído com sucesso!',
        ]);
    }

    // mesmo formato dos erros de validação, para o front mostrar a mensagem no campo
    private function nomeRepetido(): JsonResponse
    {
        return response()->json([
            'message' => 'Já existe um jogo com esse nome.',
            'errors' => ['nome' => ['Já existe um jogo com esse nome.']],
        ], 409);
    }
}
