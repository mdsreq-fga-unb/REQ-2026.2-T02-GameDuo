# Validação do MVP

Esta página registra a validação dos requisitos do MVP feita na [Iteração 9](../visao-produto/evidencias.md#iteracao-9): os 23 requisitos funcionais, os 11 não funcionais e as regras de negócio ligadas a eles, conferidos com o sistema rodando. Ela cumpre o [registro de testes da seção 9.6](../visao-produto/9.dordod.md#96-registro-de-testes) para os itens do MVP.

!!! abstract "Resumo"
    - **25/11/2026 — 1ª validação:** 135 casos de teste, 15 achados provados. Os achados e os riscos levantados na auditoria do código foram reunidos em um inventário único de correções.
    - **25 a 28/11/2026 — correções:** cada item corrigível foi corrigido com um teste automático que prova a correção.
    - **28/11/2026 — revalidação completa:** 153 casos de ponta a ponta, com **142 aprovados**, 6 com ressalva, 1 reprovado e 4 não testáveis.
    - O que ainda não está verde depende de **decisão do cliente** (por exemplo, os filtros de idioma e disponibilidade do RF09) ou é **configuração do ambiente de produção**.

## Como foi feita

- **Régua:** os critérios de aceitação do [catálogo de requisitos](../visao-produto/8.1requisitos-software.md), as [regras de negócio](../visao-produto/8.4regras-negocio.md) e o [DoR/DoD](../visao-produto/9.dordod.md). Quando um item tem registro de preparação na seção 9.4, ele foi usado ao pé da letra.
- **Execução caixa-preta**, com o sistema rodando localmente. As telas foram testadas no navegador (Playwright com Google Chrome), a API por HTTP e o banco por consultas somente de leitura. Os pagamentos usaram o Asaas em modo de testes (sandbox), com o aviso de pagamento (webhook) recebido por um túnel.
- **Prazos** como as 48 horas da RN29 e a carência de 30 dias da RN40 foram simulados adiantando datas no banco local de testes.
- **Concorrência:** contratações e saques simultâneos foram testados no PostgreSQL, e não só nos testes automáticos, que usam SQLite.
- **Critério do resultado:** o resultado de um requisito é o pior resultado entre os seus casos.
- **Privacidade das evidências:** as capturas usam contas de teste, e e-mails, CPF, chaves Pix e tokens aparecem mascarados.

Legenda: ✅ aprovado · ⚠️ com ressalva · ❌ reprovado · ⏭️ não testável.

## Resultado por requisito

A coluna **25/11** mostra a 1ª validação e a coluna **28/11** mostra a revalidação, que é o resultado vigente. A coluna **Achados** traz os números dos problemas encontrados em 25/11.

### Requisitos funcionais

| Requisito | Nome | 25/11 | 28/11 (vigente) | Casos | Achados |
| --- | --- | --- | --- | --- | --- |
| RF01 | Cadastrar usuários | ⚠️ Com ressalva | ⚠️ Com ressalva | 5 | 32, 42 |
| RF02 | Autenticar usuários | ⚠️ Com ressalva | ✅ Aprovado | 3 | 28 |
| RF03 | Recuperar senha | ✅ Aprovado | ✅ Aprovado | 6 |  |
| RF04 | Configurar perfil de prestação | ⚠️ Com ressalva | ✅ Aprovado | 6 | 44 |
| RF05 | Manter dados de recebimento | ⚠️ Com ressalva | ✅ Aprovado | 4 | 34 |
| RF07 | Consultar perfil de prestador | ✅ Aprovado | ✅ Aprovado | 4 |  |
| RF09 | Filtrar ofertas do catálogo | ❌ Reprovado | ❌ Reprovado | 4 | 36 |
| RF10 | Consultar detalhes de oferta | ❌ Reprovado | ✅ Aprovado | 2 | 33 |
| RF11 | Manter ofertas | ❌ Reprovado | ⚠️ Com ressalva | 8 | 37, 44 |
| RF13 | Encerrar oferta | ✅ Aprovado | ✅ Aprovado | 3 |  |
| RF14 | Configurar agenda semanal | ❌ Reprovado | ✅ Aprovado | 7 | 38 |
| RF15 | Consultar disponibilidade de atendimento | ✅ Aprovado | ✅ Aprovado | 4 |  |
| RF16 | Agendar serviço | ⚠️ Com ressalva | ✅ Aprovado | 8 | 40 |
| RF18 | Cancelar contratação | ✅ Aprovado | ✅ Aprovado | 7 |  |
| RF22 | Comprar combo de créditos | ⚠️ Com ressalva | ⚠️ Com ressalva | 7 |  |
| RF23 | Consultar carteira | ✅ Aprovado | ✅ Aprovado | 5 |  |
| RF25 | Reservar créditos | ✅ Aprovado | ✅ Aprovado | 3 |  |
| RF26 | Liberar valores retidos | ⚠️ Com ressalva | ✅ Aprovado | 3 |  |
| RF27 | Processar divisão de receita | ✅ Aprovado | ✅ Aprovado | 2 |  |
| RF28 | Processar saques | ⚠️ Com ressalva | ✅ Aprovado (ver limitação) | 9 |  |
| RF31 | Registrar resultado da sessão | ✅ Aprovado | ✅ Aprovado | 3 |  |
| RF44 | Consultar usuários | ❌ Reprovado | ⚠️ Com ressalva | 5 | 35, 41 |
| RF50 | Manter jogos do catálogo | ⚠️ Com ressalva | ⚠️ Com ressalva | 5 |  |

### Requisitos não funcionais

| Requisito | Nome | 25/11 | 28/11 (vigente) | Casos | Achados |
| --- | --- | --- | --- | --- | --- |
| RNF02 | Restrição de acesso | ✅ Aprovado | ✅ Aprovado | 26 |  |
| RNF03 | Auditabilidade administrativa e financeira | ❌ Reprovado | ✅ Aprovado | 1 | 39 |
| RNF06 | Tecnologias de implementação | ✅ Aprovado | ✅ Aprovado | 1 |  |
| RNF07 | Proteção de dados pessoais | ❌ Reprovado | ⚠️ Com ressalva | 11 | 33, 35, 41, 43, 45 |
| RNF09 | Consistência da agenda | ✅ Aprovado | ✅ Aprovado | 8 |  |
| RNF10 | Identificação do usuário logado | ✅ Aprovado | ✅ Aprovado | 3 |  |
| RNF11 | Prevenção de ações involuntárias | ✅ Aprovado | ✅ Aprovado | 3 |  |
| RNF13 | Integridade financeira | ❌ Reprovado | ✅ Aprovado | 19 |  |
| RNF14 | Proteção de credenciais e comunicação | ⚠️ Com ressalva | ✅ Aprovado | 9 | 28, 34 |
| RNF15 | Tolerância a falhas de integração | ✅ Aprovado | ✅ Aprovado | 7 |  |
| RNF16 | Responsividade de interface | ✅ Aprovado | ✅ Aprovado | 20 |  |

??? note "Regras de negócio do MVP (clique para abrir)"

    | RN | Regra (resumo) | Ligada a | 25/11 | 28/11 | Casos |
    | --- | --- | --- | --- | --- | --- |
    | RN01 | Uma conta pode atuar como consumidora e prestadora, sem segundo cadastro. | RF01, RF04, RNF10 | ⚠️ Com ressalva | ✅ Aprovado | P1, T-RN07 |
    | RN02 | Visitantes consultam o catálogo sem login; contratar exige autenticação. | RF02, RF07, RF09, RF10, RF16 | ✅ Aprovado | ✅ Aprovado | P3, B4, B5 |
    | RN03 | Cadastro exige nickname, e-mail e senha; nickname é a identificação pública. | RF01 | ❌ Reprovado | ✅ Aprovado | C1, S2 |
    | RN04 | Redefinição de senha por código ou link de uso único, que expira em 30 minutos. | RF03 | ✅ Aprovado | ✅ Aprovado | C6a, C6, C7, C8, C9 |
    | RN05 | Atuar como prestador exige perfil com apresentação, jogos, níveis, modalidades, formatos e idiomas. | RF04 | ⚠️ Com ressalva | ✅ Aprovado | P1a, P1, X-S4 |
    | RN06 | Prestador fornece dados de recebimento; saque por Pix exige chave Pix e CPF. | RF05 | ✅ Aprovado | ✅ Aprovado | P1a, P2a, P1 |
    | RN07 | Configurar perfil de prestação não impede contratar como consumidora. | RF04, RF16 | ⚠️ Com ressalva | ✅ Aprovado | X-RN07-contrata, T-RN07 |
    | RN08 | Ofertas desta entrega são das modalidades coaching e duo. | RF11 | ✅ Aprovado | ✅ Aprovado | B2, B2-B |
    | RN09 | Oferta identifica jogo, modalidade, descrição, duração, preço, disponibilidade, comunicação e condições. | RF10, RF11 | ❌ Reprovado | ⚠️ Com ressalva | B2, B2-B, O2, B5, O3 |
    | RN10 | Oferta integra o catálogo após sua publicação. | RF11 | ⚠️ Com ressalva | ⚠️ Com ressalva | B2, O3 |
    | RN11 | Encerramento retira a oferta do catálogo; contratações anteriores seguem válidas. | RF13, RF16 | ⚠️ Com ressalva | ⚠️ Com ressalva | B8, O5, C-RN12, C-RNF11 |
    | RN12 | Alteração de preço não modifica o valor de contratação já realizada. | RF11, RF16 | ✅ Aprovado | ✅ Aprovado | B3, C-RN12 |
    | RN13 | Nível de jogo é declarado pelo prestador; sem verificação por integração no MVP. | RF04, RF06 (fora do MVP), RF07 | ✅ Aprovado | ✅ Aprovado | T-RN13 |
    | RN14 | Manutenção dos jogos disponíveis no catálogo é atribuição administrativa. | RF50 | ⚠️ Com ressalva | ✅ Aprovado | B1, B1-API, O4 |
    | RN15 | Disponibilidade é uma agenda semanal de dias e intervalos, definida pelo prestador por serviço. | RF14 | ⚠️ Com ressalva | ✅ Aprovado | B6, B6-B, B6b, O8 |
    | RN16 | Consumidor só contrata horário compatível com a disponibilidade publicada. | RF15, RF16 | ✅ Aprovado | ✅ Aprovado | B7, C-RF16a, X-RF16-fora |
    | RN17 | Contratação é registrada automaticamente ao selecionar horário, sem aceite do prestador. | RF16 | ✅ Aprovado | ✅ Aprovado | C-RF16a |
    | RN18 | Contratação exige créditos disponíveis suficientes para cobrir o preço do serviço. | RF16, RF23, RF25 | ⚠️ Com ressalva | ✅ Aprovado | C-RF16a, C-RN18, X-RNF13-saldo, B34-saldo |
    | RN19 | Contratação reserva o valor do serviço, que fica indisponível para outros usos. | RF25 | ✅ Aprovado | ✅ Aprovado | C-RF25a |
    | RN20 | Prestador não tem contratações com horários sobrepostos, em nenhuma oferta. | RF14, RF15, RF16, RNF09 | ⚠️ Com ressalva | ✅ Aprovado | B6b, C-RN20, C-RNF09, X-RF14-reabre, B34-ofertas-diferentes, B34-mesmo-horario |
    | RN21 | Após contratar, as partes recebem forma de contato conforme a oferta. | RF10, RF16 | ✅ Aprovado | ✅ Aprovado | C-RN21 |
    | RN22 | Aquisição de créditos pelo consumidor ocorre por meio de combos. | RF22 | ✅ Aprovado | ⚠️ Com ressalva | C-RF22a |
    | RN23 | Créditos comprados ficam disponíveis somente após confirmação do pagamento. | RF22, RF23 | ✅ Aprovado | ✅ Aprovado | C-RF23a, C-RF22b |
    | RN24 | Saldos disponível, retido e pendente são distintos; retidos não servem a nova contratação. | RF23, RF25 | ✅ Aprovado | ✅ Aprovado | C-RF23a, C-RF25a, D-RN26 |
    | RN25 | Operação financeira não gera crédito, débito ou repasse duplicado. | RNF13 | ⚠️ Com ressalva | ✅ Aprovado | X-RF18-duplo, D-F5, X-webhook-repetido, B34-mesmo-horario, B34-saldo, T-RN25 |
    | RN26 | Valor recebido pelo prestador permanece como saldo na plataforma e pode ser sacado. | RF23, RF28 | ✅ Aprovado | ✅ Aprovado | D-RN26 |
    | RN27 | Cancelamento até o horário marcado, com devolução integral dos créditos reservados no MVP. | RF18, RF25, RF31 | ✅ Aprovado | ✅ Aprovado | C-RF18a, C-RF18b, C-RN27 |
    | RN28 | Participante informa o resultado: ocorreu, não ocorreu ou apresentou problemas. | RF31 | ✅ Aprovado | ✅ Aprovado | C-RF31a |
    | RN29 | Participantes têm 48 horas para confirmar a realização da sessão. | RF31 | ✅ Aprovado | ✅ Aprovado | C-RN29 |
    | RN30 | Sessão é concluída se ambos confirmam ou se o prazo termina sem registro de problema. | RF26, RF31 | ✅ Aprovado | ✅ Aprovado | C-RF31a, C-RN44a, C-RN29 |
    | RN31 | Participante pode detalhar o ocorrido e enviar evidências pelo canal de atendimento. | RF31 | ✅ Aprovado | ✅ Aprovado | C-RN44a |
    | RN32 | Conclusão permite liberar valores retidos, sem disponibilidade imediata para saque. | RF23, RF26 | ✅ Aprovado | ✅ Aprovado | C-RF27, D-RN40 |
    | RN33 | Divisão fixa no MVP: 70% para o prestador e 30% para a plataforma. | RF27 | ✅ Aprovado | ✅ Aprovado | C-RF27 |
    | RN35 | Saque do saldo disponível para a chave Pix cadastrada, com dados, mínimo e reserva. | RF05, RF28 | ⚠️ Com ressalva | ✅ Aprovado | S5, D-RN42, D-RF28a, D-RF28b |
    | RN36 | Área administrativa exige autorização administrativa, além da autenticação. | RF02, RF44, RF50, RNF02 | ✅ Aprovado | ✅ Aprovado | T-RN36 |
    | RN37 | Administração só consulta dados para os quais possui autorização. | RF44, RNF02 | ❌ Reprovado | ⚠️ Com ressalva | T-RN37 |
    | RN38 | Cliente responsável exerce inicialmente também a função de moderador. | nenhum | ⏭️ Não testável | ⏭️ Não testável | T-RN38 |
    | RN39 | Compra de combos pode ser paga por Pix ou cartão. | RF22 | ⚠️ Com ressalva | ✅ Aprovado | B43-a, B43-b, T-RN39 |
    | RN40 | Valores devidos ao prestador têm carência de 30 dias antes de virarem saque. | RF23, RF28 | ✅ Aprovado | ✅ Aprovado | C-RF27, D-RN40 |
    | RN41 | Valor solicitado para saque é reservado e deixa de compor o saldo disponível. | RF23, RF28, RNF13 | ⚠️ Com ressalva | ✅ Aprovado | D-RF28a, D-RF28b |
    | RN42 | Solicitação de saque deve respeitar valor mínimo (ainda não informado). | RF28 | ✅ Aprovado | ✅ Aprovado | D-RN42 |
    | RN44 | Problema registrado na sessão é analisado pela administração fora do sistema, via e-mail de SAC. | RF26, RF31 | ❌ Reprovado | ✅ Aprovado | C-RN44a, C-RN44b, T-RNF03 |

## O que ainda não está verde

| Requisito | Situação | Motivo |
| --- | --- | --- |
| RF09 | ❌ Reprovado | O catálogo filtra por modalidade, jogo e preço, mas ainda não por idioma e disponibilidade, que estão no alcance do MVP. Falta o cliente decidir se esses filtros entram agora. |
| RF01 | ⚠️ Com ressalva | O nickname pode ser corrigido, mas o e-mail da conta não. Aguarda decisão do cliente. |
| RF11 e RN10 | ⚠️ Com ressalva | Uma oferta sem nenhum horário na agenda aparece no catálogo, porque não existe uma etapa de rascunho. Aguarda decisão do cliente. |
| RF50 e RN11 | ⚠️ Com ressalva | Desativar um jogo não retira do catálogo as ofertas que já usam esse jogo. Aguarda decisão do cliente. |
| RF22 | ⚠️ Com ressalva | Com o sandbox do Asaas instável no Pix, a geração do QR Code falhou. A cobrança ficou guardada e o QR é buscado de novo quando o pedido é reaberto, mas não houve como repetir o caso de ponta a ponta. |
| RF44, RNF07 e RN37 | ⚠️ Com ressalva | O detalhe do usuário na área administrativa mostra o nome, que foi incluído no [inventário de dados pessoais](../visao-produto/8.1requisitos-software.md) como proposta, ainda a confirmar pela equipe. |
| RF28 | ✅ com limitação | O saque foi aprovado. O envio do Pix até a confirmação final do Asaas não pôde ser repetido no sandbox, porque ele ficou sem resposta no Pix. |

## Decisões a confirmar com o cliente

Até a decisão, o sistema usa o comportamento provisório indicado.

| Ponto | Requisitos | Comportamento hoje |
| --- | --- | --- |
| Filtros de idioma, disponibilidade e nível declarado no catálogo | RF09 | Filtros de modalidade, jogo e preço |
| Correção do e-mail da conta | RF01, RN03 | Só o nickname pode ser corrigido |
| Oferta sem agenda ou de jogo desativado no catálogo | RF11, RN10, RF50 | Aparece no catálogo |
| Início da contagem das 48 horas | RN29, RF26 | Conta a partir do término previsto da sessão |
| Início da carência de 30 dias | RN40, RF27, RF28 | Conta a partir da conclusão da sessão |
| Valor mínimo de saque | RN42, RF28 | R$ 20,00 |
| Tarifas do Asaas (Pix recebido e saque): quem paga | RF22, RF28, RN33 | Ficam com a plataforma |
| Estorno de Pix depois que as moedas foram creditadas | RF22, RNF15 | As moedas não são retiradas |
| Resultado registrado logo no início da sessão | RF31, RF26, RN28 | É aceito |
| Antecedência mínima para contratar | RF16, RF15 | Não há |
| Agendas de ofertas diferentes do mesmo prestador | RN20, RF14 | Podem se cruzar; só as contratações sobrepostas são bloqueadas |
| E-mail de SAC, que também será o remetente dos e-mails | RN31, RF03 | Endereço de exemplo |

## Antes de publicar em produção

Estes itens não são falhas do código: são ajustes do ambiente de produção, ou limitações aceitas no MVP.

**Configuração do ambiente de produção**

- Servidor com HTTPS, com a fila (`queue:work`) e o agendador (`schedule:run`) sempre ativos.
- Variáveis próprias da produção, sem reaproveitar as da equipe: modo de depuração desligado, chaves da aplicação e do JWT, senha do administrador e conta Asaas de produção. Com essa conta, o saque por API precisa estar habilitado.
- Manter a mesma chave da aplicação (`APP_KEY`) entre as implantações, porque é com ela que o CPF e a chave Pix ficam cifrados no banco.
- CORS restrito ao domínio do front, e o endereço da API configurado no front (`VITE_API_URL`).
- Fuso horário do servidor (America/Sao_Paulo) e conexão com o banco pelo *Session pooler*.

**Limitações documentadas no MVP**

- A decisão sobre sessões com problema (RN44) e a resolução de saques sem resposta do gateway são feitas por comando no servidor. Não há tela para isso.
- O percentual do prestador não fica gravado em cada contratação. Ele é fixo em 70% no MVP (RN33).
- Uma contratação de outra pessoa responde "não encontrada", em vez de "acesso negado".
- Sessões já abertas em outros dispositivos não são encerradas quando a senha é trocada.

## Evidências

Uma captura por jornada, todas da revalidação de 28/11 e feitas com contas de teste.

<div class="grid cards" markdown>

-   **RF01 — Cadastro e nickname no cabeçalho**

    ![Usuário logado com o nickname no cabeçalho](../assets/validacao/rf01-c1-2b-logado-nickname-no-cabecalho.jpg){ loading=lazy }

-   **RF03 — Senha redefinida pelo código enviado por e-mail**

    ![Tela de senha alterada com sucesso](../assets/validacao/rf03-c6b-5-senha-alterada.jpg){ loading=lazy }

-   **RF04 — Perfil de prestador ativado**

    ![Perfil de prestador ativado](../assets/validacao/rf04-p1-3-perfil-ativado.jpg){ loading=lazy }

-   **RF05 / RNF07 — Dados de recebimento sempre mascarados**

    ![Resposta da API com chave Pix e CPF mascarados](../assets/validacao/rf05-s5-get-recebimento-mascarado.jpg){ loading=lazy }

-   **RF09 — Filtros combinados no catálogo**

    ![Catálogo filtrado por coaching, jogo e preço](../assets/validacao/b4-7-filtro-combinado.jpg){ loading=lazy }

-   **RF14 — Agenda semanal salva**

    ![Agenda semanal da oferta salva](../assets/validacao/b6-1-agenda-oferta-a-salva.jpg){ loading=lazy }

-   **RF16 / RNF11 — Confirmação antes de contratar**

    ![Diálogo de confirmação da contratação](../assets/validacao/rf16-c-2-confirmar-contratacao.jpg){ loading=lazy }

-   **RF22 — Compra de moedas por Pix confirmada**

    ![Pagamento confirmado e moedas creditadas](../assets/validacao/rf22-c-7-pagamento-aprovado.jpg){ loading=lazy }

-   **RF23 / RF25 — Carteira com o valor retido na contratação**

    ![Carteira com saldo disponível e valor retido](../assets/validacao/rf25-c-4-carteira-retido.jpg){ loading=lazy }

-   **RF18 — Cancelamento devolve as moedas**

    ![Contratação cancelada com devolução das moedas](../assets/validacao/rf18-c-15-apos-cancelar.jpg){ loading=lazy }

-   **RF31 — Registro do resultado da sessão**

    ![Diálogo de registro do resultado da sessão](../assets/validacao/rf31-c-2-consumidor-ocorreu-b-modal.jpg){ loading=lazy }

-   **RF28 — Saque solicitado pelo prestador**

    ![Carteira do prestador após solicitar o saque](../assets/validacao/rf28-d-7-saque-solicitado.jpg){ loading=lazy }

-   **RF44 / RNF07 — Lista de usuários com e-mail mascarado**

    ![Lista de usuários na área administrativa](../assets/validacao/rf44-m2-lista-usuarios.jpg){ loading=lazy }

-   **RNF02 — Consumidor barrado na área administrativa**

    ![Tela de acesso negado](../assets/validacao/rnf02-m5-consumidor-tenta-admin.jpg){ loading=lazy }

-   **RNF09 — Dois pedidos simultâneos para o mesmo horário**

    ![Dois pedidos simultâneos: um é aceito e o outro recusado](../assets/validacao/rnf09-c-11-concorrencia.jpg){ loading=lazy }

-   **RNF16 — Catálogo em tela de celular (375 px)**

    ![Catálogo em 375 px de largura](../assets/validacao/rnf16-375-catalogo.jpg){ loading=lazy }

</div>
