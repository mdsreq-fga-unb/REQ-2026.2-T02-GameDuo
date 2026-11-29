# Atendimento às issues da Unidade 3

Esta página registra o que foi feito para cada apontamento da avaliação da Unidade 3 (issues #29 a #43, abertas em 25/11/2026) e o que ainda depende do cliente ou da equipe. Situação em 29/11/2026.

## Critérios

- **Atendida:** os pontos da issue foram tratados no site.
- **Atendida em parte:** o que dependia só da documentação foi feito; o restante depende de uma atividade que ainda não aconteceu (por exemplo, a demonstração a Ciro) e está registrado como pendência, sem antecipar o resultado.

## Resumo

| Issue | Tema | Situação | Pendência |
| --- | --- | --- | --- |
| #29 | Visão de Produto e Projeto | Atendida | — |
| #30 | Processo de ESW | Atendida em parte | Demonstração dos incrementos a Ciro |
| #31 | Processo de ER | Atendida em parte | Ouvir consumidores e prestadores |
| #32 | Rastreabilidade | Atendida | — |
| #33 | Requisitos funcionais | Atendida em parte | Confirmação de Ciro sobre as regras de saque e carência |
| #34 | Requisitos não funcionais | Atendida em parte | Backup e recuperação financeira com Ciro |
| #35 | Representação | Atendida em parte | Apresentar o fluxo atualizado a Ciro |
| #36 | Verificação e validação | Atendida em parte | Avaliação do incremento por Ciro |
| #37 | Organização e atualização | Atendida | — |
| #38 | DoR | Atendida em parte | Prontidão na data de entrada não pode ser comprovada |
| #39 | DoD | Atendida | Os itens seguem em andamento até a revisão e a integração do PR #44 |
| #40 | Backlog do Produto | Atendida | — |
| #41 | MVP | Atendida em parte | Submeter a Ciro as mudanças de 14/11 |
| #42 | Cronograma | Atendida | Capacidade estimada, a confirmar por cada integrante |
| #43 | Site do Projeto | Atendida | — |

## O que foi feito em cada issue

### #29 — Visão de Produto e Projeto

- A [página inicial](../index.md) separa a visão do produto do que o MVP entrega: o nível do prestador é declarado e não verificado, o pagamento roda em ambiente de testes (sandbox) e os problemas são analisados pela administração.
- A [solução proposta](../visao-produto/2.solucao-proposta.md#23-caracteristicas-de-produto-cp) avisa quais características ficam adiadas ou parciais, e os benefícios ao consumidor indicam o que vale só para o produto completo.
- A [Engenharia de Requisitos](../visao-produto/5.engenharia-requisitos.md) deixa de afirmar "múltiplas perspectivas de usuários" e diz de onde veio o entendimento de consumidores e prestadores.

### #30 — Processo de ESW

- As [evidências](../visao-produto/evidencias.md#resultado-iteracao-6) registram o resultado das Iterações 6, 7, 8 e 9: o que foi integrado, quando e por quem, o que ficou em andamento e como foi absorvido na iteração seguinte.
- A revisão interna das telas (Iteração 7) aparece separada da avaliação do cliente.
- **Pendente:** a demonstração dos incrementos a Ciro não aconteceu. Não há data, participantes nem avaliação para registrar; ela foi planejada para a Iteração 10.

### #31 — Processo de ER

- A ER ganhou a tabela de [resultados concretos das técnicas](../visao-produto/5.engenharia-requisitos.md#resultados-das-tecnicas), incluindo o que foi verificado no gateway e as limitações encontradas.
- O site mantém explícito que o entendimento dos dois perfis veio do idealizador e da análise competitiva.
- **Pendente:** consumidores e prestadores ainda não foram ouvidos. A página traz uma proposta de escuta assíncrona, sem poder de decisão.

### #32 — Rastreabilidade

- O [MVP](../visao-produto/10.3mvp.md) cita o RF06 como verificação de credenciais e o RF08 como indicadores de atendimento.
- A nova seção [8.3.6](../visao-produto/8.3rastreabilidade.md#836-cadeia-de-contratacao-e-pagamento) explica a cadeia RF14 → RF15 → RF16 + RF25 → RF31 → RF26 → RF27 → RF28 e avisa que um vínculo não prova que o objetivo foi alcançado.

### #33 — Requisitos funcionais

- RF16 e RF25 aparecem como uma só operação, sem dependência circular. A [8.3.6](../visao-produto/8.3rastreabilidade.md#836-cadeia-de-contratacao-e-pagamento) explica o que acontece se uma parte falhar.
- A execução da decisão da RN44 no MVP está na [RN56](../visao-produto/8.4regras-negocio.md#rn56): quem executa, como fica registrado e como se confere.
- O status dos RFs segue o DoD, e não o fim da iteração.
- **Pendente:** valor mínimo de saque, início das 48 horas e início da carência têm valores provisórios ([RN29](../visao-produto/8.4regras-negocio.md#rn29), [RN40](../visao-produto/8.4regras-negocio.md#rn40), [RN42](../visao-produto/8.4regras-negocio.md#rn42)) que ainda precisam da confirmação de Ciro.

### #34 — Requisitos não funcionais

- O [catálogo](../visao-produto/8.1requisitos-software.md) explica o significado de cada status. Os RNFs têm status próprio e não mais o status somado das iterações.
- O [registro de testes](../visao-produto/9.dordod.md#961-registro-dos-itens-do-mvp-revalidacao-de-28112026) mostra os cenários de cada RNF (incluindo RNF09, RNF11, RNF13 e RNF15) com o resultado na versão testada.
- A [prontidão dos RNFs](../visao-produto/9.dordod.md#prontidao-dos-requisitos-nao-funcionais-do-mvp) mostra os parâmetros pendentes de RNF02, RNF07 e RNF14.
- **Pendente:** as condições de backup e recuperação financeira precisam ser definidas com Ciro antes de tratar o ambiente como operacional.

### #35 — Representação

- As [evidências da validação do fluxo de pagamentos](../visao-produto/evidencias.md#validacao-pagamentos) identificam a versão avaliada por Ciro (24/09) e a versão publicada (01/10). Também conferem a coerência com o RF28 e as RN35, RN40, RN41 e RN42 e apontam as duas diferenças com o comportamento vigente.
- O fluxo foi redesenhado a partir do comportamento implementado, já com o mínimo provisório e com a disputa fora do sistema.
- **Pendente:** apresentar o fluxo atualizado a Ciro na demonstração da Iteração 10 e registrar as dúvidas e alterações.

### #36 — Verificação e validação

- O [registro de testes (9.6)](../visao-produto/9.dordod.md#961-registro-dos-itens-do-mvp-revalidacao-de-28112026) traz, para os 34 itens do MVP, cada critério com o cenário executado, o resultado, o problema encontrado, a data, a versão, o ambiente e o responsável.
- A página separa a verificação da equipe, a avaliação de Ciro e a aprovação do recorte.
- **Pendente:** a avaliação do incremento por Ciro ainda não aconteceu.

### #37 — Organização e atualização

- Os estados das iterações e dos requisitos foram atualizados.
- As páginas geradas mostram a data de referência ("Situação em 29/11/2026").
- A situação publicada na entrega de 17/11 foi preservada como [histórico no cronograma](../visao-produto/6.cronograma-entregas.md#historico-17-11), e o mesmo vale para a prontidão do MVP e as notas de planejamento.
- As mudanças de 14/11 continuam identificadas como propostas da equipe.

### #38 — DoR

- Os [23 RFs do MVP](../visao-produto/9.dordod.md#94-registros-de-preparacao-dos-itens) têm registro de DoR. Os 13 novos são retroativos e estão identificados como tal, e os dez anteriores mostram a data em que foram padronizados (16/11).
- RF23 e RF26 deixaram de estar "em refinamento", com a explicação do que foi decidido.
- Os RNFs ganharam uma tabela de prontidão.
- **Não é possível comprovar** a prontidão na data em que cada item entrou na iteração: os registros foram feitos depois. O site diz isso explicitamente.
- Responsável e revisor dos registros retroativos foram atribuídos pelos papéis da equipe (seção 7.1); a revisão acontece no PR #44.
- **Pendente:** conferir se as tasks no GitHub trazem os campos e os responsáveis exigidos pela DoR.

### #39 — DoD

- A nova seção [9.8](../visao-produto/9.dordod.md#98-registros-de-conclusao-dod) aplica o DoD a cada item: testes, critérios condicionais, revisão e integração, avaliação do cliente e status.
- O RF22 tem os resultados de confirmação repetida e de falha do gateway, e o RF11 e o RF50 mostram o comportamento com o jogo desativado.
- Todos os itens seguem **em andamento** até a revisão e a integração do PR #44.

### #40 — Backlog do Produto

- O [backlog](../visao-produto/10.1backlog-geral.md#ordem-da-jornada) mostra a ordem de execução da jornada.
- Para cada item, o backlog mostra o que já foi construído, o que falta ou bloqueia e os defeitos do inventário ligados a ele.
- As próximas prioridades seguem o fluxo demonstrável.

### #41 — MVP

- O [MVP](../visao-produto/10.3mvp.md#alcance-efetivo-do-incremento) mostra o que estava utilizável em 17/11 e em 28/11, o que dá para avaliar com o sandbox e o que depende de produção.
- O MVP também registra a evidência prevista para avaliar a hipótese de confiança, sem dá-la como validada.
- **Pendente:** submeter a Ciro a retirada do RF38 e as demais mudanças de 14/11.

### #42 — Cronograma

- O [cronograma](../visao-produto/6.cronograma-entregas.md#64-construcao) registra o resultado real da Iteração 8 e o trabalho restante, estimado pelo que falta e não pelos pontos originais.
- Também registra o fallback do gateway, que não foi acionado, e reserva tempo para correções depois da demonstração.
- A capacidade de cada integrante foi estimada (cerca de 60 horas até 10/12) e comparada com o trabalho restante estimado (51 horas). A estimativa está identificada como tal e deve ser confirmada por cada integrante; daqui em diante, as horas gastas passam a ser anotadas.

### #43 — Site do Projeto

- Os textos gerais foram conferidos (página inicial, solução proposta, ER, MVP e cronograma).
- O alcance das características no MVP ficou em um só lugar, na rastreabilidade.
- As páginas de estado mostram a data de atualização.
- O registro de testes e a página de validação usam a mesma fonte de dados.

## Regras de negócio declaradas

A pedido da equipe, as regras que o sistema já aplicava e que não estavam escritas foram declaradas na [seção 8.4](../visao-produto/8.4regras-negocio.md) (RN45 a RN56, mais parâmetros nas regras existentes). Nenhuma delas cria comportamento novo: cada uma vem do comportamento implementado e validado, e os valores provisórios aguardam a confirmação de Ciro.
