# Finalização do MVP

O que foi implementado em 23/11/2026 a partir do levantamento "GameDuo — O que falta no MVP" (`313ccfc`), e o que foi corrigido entre 25 e 28/11 depois da validação dos requisitos e das revisões de código e de segurança (branch `fix/finaliza-mvp`). As regras seguem o catálogo da branch `main` (`data/requisitos.yaml` e `8.4regras-negocio.md`).

**Situação em 28/11/2026:**
- Os 15 RFs que estavam pendentes (6 incompletos e 9 sem código) estão implementados, assim como a edição da conta prevista no RF01.
- Tudo foi validado de ponta a ponta e revalidado depois das correções: 146 casos, 138 aprovados.
- O que ainda depende de decisão do cliente ou de configuração de produção está em [Pendências](#pendencias).

## Requisitos funcionais

| RF | O que foi feito | Onde aparece |
| --- | --- | --- |
| RF01 Cadastrar usuários | Edição de nome, nickname e senha; trocar a senha pede a senha atual. O nickname é único sem diferenciar maiúsculas (índice no banco) e não pode imitar a equipe ("admin", "suporte"…). O e-mail não muda, porque é a chave da conta. | Minha conta |
| RF02 Login | Limite de tentativas por IP e e-mail. Conta inexistente gasta o mesmo tempo que senha errada. Sessão vencida avisa e pede novo login. | Entrar |
| RF03 Recuperar senha | Código de 6 dígitos por e-mail, guardado com hash, de uso único, válido por 30 min e bloqueado após 5 erros. A resposta não revela se a conta existe. O código fixo e a opção por telefone saíram. | Recuperar senha |
| RF04 Configurar perfil | Apresentação, jogos com nível declarado, modalidades, formatos e idiomas, na ativação e depois dela. Sem o perfil completo (RN05), o prestador não publica nem abre agenda, e as ofertas antigas dele ficam fora do catálogo. | Perfil de prestador |
| RF05 Dados de recebimento | Chave Pix com tipo validado (a chave CPF tem de ser do titular) e CPF do titular, os dois cifrados no banco. Trocar exige a senha e avisa o dono por e-mail. A tela e a API mostram só os dados mascarados. | Perfil de prestador |
| RF07 Perfil do prestador | Página pública com perfil e ofertas ativas, só com o nickname (nunca o nome real nem o e-mail), e aviso de que o nível é declarado. | Link na oferta |
| RF10 Detalhes da oferta | Contratação na própria página, com forma de comunicação, contato e condições (RN09; descrição e condições obrigatórias). | Página da oferta |
| RF13 Encerrar oferta | Com confirmação. Status `encerrada`: a oferta sai do catálogo e da lista e bloqueia contratações, sem afetar as já feitas. | Minhas ofertas |
| RF14 Agenda semanal | Intervalos por dia e por oferta, inclusive até 00:00. Recusa sobreposição e intervalo menor que a sessão, e a mensagem aponta o intervalo com problema. | Minhas ofertas → Agenda |
| RF15 Disponibilidade | Vagas dos próximos 14 dias, no horário de Brasília, sem as ocupadas em qualquer oferta do prestador. | Página da oferta |
| RF16 Agendar | Contratação automática, com troca de contatos só entre as partes (RN21). Recusa a própria oferta e o saldo insuficiente (a mensagem informa o preço e o saldo). | Página da oferta, Sessões |
| RF18 Cancelar | Até o horário marcado, por qualquer das partes, com confirmação e devolução integral. | Sessões |
| RF22 Comprar moedas | Pix e cartão pelo Asaas. A cobrança é gravada antes de ser criada no Asaas. O crédito só entra depois de conferir o pagamento na API do Asaas (status, valor e referência), nunca só pelo aviso do webhook. Se o QR do Pix falhar, a tela do pedido busca de novo. | Comprar moedas, Pagamento |
| RF23 Carteira | Saldo disponível, retido e pendente, com origem e previsão. O prestador vê também o disponível para saque, a carência, os saques e o extrato de recebimentos. | Carteira |
| RF25 Reservar créditos | A reserva é gravada na mesma transação da contratação. | Automático |
| RF26 Liberar valores | Após as duas confirmações ou 48 h sem problema registrado. A decisão da administração (RN44) fica registrada com o motivo nos lançamentos. | Automático |
| RF27 Dividir receita | 70/30 em centavos inteiros, uma única vez por sessão. | Automático |
| RF28 Processar saques | Valor reservado, transferência Pix pelo Asaas conferida na API, mínimo e carência. Pedido repetido em seguida é recusado. Falha devolve o valor uma única vez. Sem resposta do Asaas, o saque fica "em verificação" e não é estornado às cegas. | Carteira |
| RF31 Registrar resultado | Uma resposta por participante, com justificativa quando há problema, que suspende a liberação. | Sessões |
| RF44 Administração | Lista com e-mail mascarado; o detalhe abre por uma referência cifrada, sem o e-mail na URL; a busca escapa os curingas. | Painel do admin |
| RF50 Jogos | Renomear um jogo atualiza as ofertas e os perfis que o usam. | Painel do admin |

Também roda em segundo plano a **reconciliação**: cobranças a cada 10 min e saques a cada 15 min. Ela recupera avisos do Asaas que se perderam e manda alerta por e-mail à administração quando há dinheiro parado ou divergente.

## Requisitos não funcionais

| RNF | Situação | Observação |
| --- | --- | --- |
| RNF02 Controle de acesso | Atendido | Cada rota confere o dono ou o papel. Acesso a objetos de outro usuário testado com objetos reais (403/404, nada muda). |
| RNF03 Auditabilidade | Atendido | Lançamentos têm autor, data, operação, origem e, na decisão da administração, o motivo. |
| RNF06 Tecnologia | Atendido | React e Laravel. |
| RNF07 Dados pessoais | Atendido no código | CPF e chave Pix cifrados (migration cifra as chaves antigas). Avisos do Asaas guardados sem dados sensíveis. Erros de banco sem os valores da consulta. Rotas públicas sem nome real, e-mail, CPF ou Pix. Testes de privacidade provados por mutação: 8 de 8. O inventário de dados da `main` (8.2.1) ainda precisa ser atualizado. |
| RNF09 Agenda | Atendido | Travas por prestador e por consumidor. Testado no Postgres real: 8 pedidos simultâneos do mesmo horário resultam em 1. |
| RNF10 Usuário logado | Atendido | Nickname e perfil visíveis também no celular. |
| RNF11 Confirmação | Atendido | Cancelar, encerrar, registrar resultado e sacar. |
| RNF13 Integridade financeira | Atendido | Transações, travas e chave única por operação. 10 pedidos simultâneos com saldo para 7 resultam em exatamente 7, sem deadlock. |
| RNF14 Credenciais | Atendido no código | Limites de tentativas por rota, proxies confiáveis (`TRUSTED_PROXIES`), padrão "produção sem depuração". Em produção falta HTTPS. O token fica em `localStorage`, e trocar a senha não encerra as sessões abertas (limitação documentada). |
| RNF15 Falhas de integração | Atendido | Recusa do Asaas devolve o valor. Sem resposta, saque e cobrança ficam para conferência, e a reconciliação ou a administração resolvem sem decidir contra o Asaas. |
| RNF16 Responsividade | Atendido | Telas em 375, 768 e 1280 px, sem rolagem lateral, com alvos de toque de 24 px. |

## Decisões provisórias

Adotadas para não bloquear o desenvolvimento. Precisam da validação do PO com o Ciro.

| Regra | Valor adotado | Onde mudar |
| --- | --- | --- |
| RN42 Valor mínimo de saque | R$ 20,00 | `SAQUE_MINIMO` no `.env` |
| RN29 Início das 48 h | Término previsto da sessão | `Contratacao::prazoResultado` |
| RN40 Início da carência de 30 dias | Conclusão, pelas duas confirmações ou automática | `RecebimentoService::dividir` |

Outras escolhas:

- **Agendas de ofertas diferentes podem se cruzar.** O que a RN20 proíbe são contratações sobrepostas do mesmo prestador, e isso é garantido.
- **Os ganhos do prestador ficam em `MovimentoRecebimento`**, e não em `MovimentoMoeda`, porque usar ganhos para contratar (RN43) é de versão futura.
- **Uma oferta antiga sem contato cadastrado** não pode ser contratada (409) até o prestador editá-la. O e-mail da conta nunca é usado no lugar do contato.
- **A decisão da RN44 e a resolução de saques são feitas por comando**, porque a tela de ocorrências (RF38) está fora do MVP.

## Banco de dados

Todas as migrations só adicionam estruturas ou dados e podem rodar de novo sem efeito:

- **`2026_10_23_000000`:** cria `Usuario` e `Provedor` quando o banco está vazio. No Supabase, essas tabelas já existem e a migration não faz nada.
- **`2026_11_23_*`:**
  - `Provedor`: código público, perfil, tipo da chave e CPF.
  - `Oferta`: status, encerramento, comunicação, contato e condições.
  - `MovimentoMoeda`: contratação, autor e chave única.
  - Tabelas novas: `AgendaOferta`, `Contratacao`, `Saque`, `MovimentoRecebimento` e `CodigoRecuperacao`.
- **`2026_11_28_*`:**
  - `asaas_id` da cobrança passa a ser opcional;
  - limpeza de dados sensíveis dos avisos já gravados;
  - **cifra da chave Pix dos prestadores, com a `APP_KEY` atual**;
  - nickname único sem diferenciar maiúsculas. Se houver nicknames repetidos, a migration para com um aviso para resolver antes.

As migrations **ainda não foram aplicadas no Supabase**. Sem elas, a nova versão não funciona.

## Rotas novas ou alteradas

| Rota (prefixo `/api`) | Acesso | Uso |
| --- | --- | --- |
| `POST /senha/solicitar`, `/senha/validar`, `/senha/redefinir` | Público | RF03 |
| `GET /ofertas/{id}/vagas` | Público | RF15 |
| `GET /prestadores/{codigo}` | Público | RF07 |
| `PUT /me` | Logado | RF01 |
| `GET` e `POST /contratacoes` | Logado | RF16 |
| `POST /contratacoes/{id}/cancelar` e `/resultado` | Participante | RF18, RF31 |
| `GET /carteira` (ampliada, com extrato do prestador) | Logado | RF23 |
| `GET /checkout/{id}/pix` | Dono da cobrança | RF22 (busca o QR do Pix de novo) |
| `POST /prestador` (exige perfil e recebimento completos) | Logado | RF04, RF05 |
| `GET` e `PUT /prestador/perfil` | Prestador | RF04 |
| `GET` e `PUT /prestador/recebimento` (o `PUT` exige `senha_atual`) | Prestador | RF05 |
| `GET` e `PUT /ofertas/{id}/agenda` | Dono | RF14 |
| `POST` e `PUT /ofertas` (exigem comunicação, contato, descrição e condições) | Prestador com perfil completo | RF11, RN09 |
| `DELETE /ofertas/{id}` (encerra) | Dono | RF13 |
| `GET` e `POST /saques` | Prestador | RF28 |
| `GET /admin/usuarios/{ref}` (referência cifrada no lugar do e-mail) | Admin | RF44 |
| `POST /webhooks/asaas` (`PAYMENT_*` e `TRANSFER_*`, conferidos na API) | Asaas | RF22, RF28 |

## Como colocar em funcionamento

1. Faça backup do banco e rode `php artisan migrate` em `back/`, **com a mesma `APP_KEY` do servidor**. A migration da chave Pix cifra com ela.
2. Não troque a `APP_KEY` depois. Ela decifra o CPF e as chaves Pix, e toda a equipe que usa o mesmo banco precisa da mesma chave.
3. No `.env` (modelo em `.env.example`):
   - `MAIL_*`, `EMAIL_SAC`, `EMAIL_ALERTAS` e `SAQUE_MINIMO`;
   - `TRUSTED_PROXIES`, quando o back estiver atrás de proxy;
   - em produção, `APP_ENV=production` e `APP_DEBUG=false`.
   - Sem `MAIL_*`, o código de recuperação só aparece no log do servidor.
4. `php artisan db:seed` cria o admin de `ADMIN_EMAIL` e `ADMIN_PASSWORD` (12 caracteres ou mais em produção). Uma conta comum que já exista só é promovida com `ADMIN_PROMOVER=true`.
5. Mantenha `php artisan queue:work` e `php artisan schedule:work` sempre rodando. Crédito, saques, conclusão em 48 h e reconciliações dependem deles.
6. No painel do Asaas, inclua os eventos `PAYMENT_*` e `TRANSFER_*` no webhook e habilite as transferências por API.

Comandos da administração:

```bash
php artisan contratacoes:decidir 12 devolver --motivo="Prestador faltou" --admin=admin@exemplo.com
php artisan saques:resolver 5 falhou --motivo="Conferido no Asaas" --admin=admin@exemplo.com
php artisan cobrancas:creditar 8 --admin=admin@exemplo.com
```

`decidir` aceita `liberar` ou `devolver`; `resolver` aceita `pago` ou `falhou`. O `resolver` nunca decide contra o status do Asaas. Saque ainda em envio, ou sem status no Asaas, só com `--forcar`, depois de conferir no painel. As reconciliações (`cobrancas:reconciliar`, `saques:reconciliar`) e a conclusão em 48 h rodam pelo agendador.

## Verificação realizada

| Verificação | Resultado |
| --- | --- |
| Backend (`php artisan test`) | 200 testes aprovados (eram 73 na `devloper`) |
| Frontend (`npm test`) | 91 testes aprovados (eram 54) |
| Cobertura do front (`npm run test:coverage`) | 100% só nos 8 arquivos da área de moedas listados em `coverage.include`; o front inteiro tem cerca de 67% das linhas |
| Build e dependências | `npm run build` concluído; `composer audit` sem alertas |
| Migrations no Postgres | Aplicadas num banco vazio e numa cópia do banco local; as chaves Pix ficaram cifradas e legíveis pela aplicação |
| Validação dos requisitos (25/11) | 135 casos de ponta a ponta com prints: navegador, API, Postgres e Asaas sandbox real |
| Revalidação depois das correções (28/11) | 146 casos, num banco Postgres separado e no Asaas sandbox: 138 aprovados. As pendências são decisões do cliente e a instabilidade do sandbox. |
| Concorrência no Postgres | 8 contratações simultâneas do mesmo horário resultam em 1; 10 com saldo para 7 resultam em 7; sem deadlock |
| Revisões | `/code-review`, revisão independente e `/security-review`. Tudo o que foi apontado foi corrigido com teste. |

## Pendências

- [ ] Validar com o Ciro: RN42, RN29 e RN40, filtros de idioma e disponibilidade (RF09), troca de e-mail (RF01), oferta sem agenda ou de jogo desativado no catálogo, tarifas do Asaas e estorno de Pix depois do crédito.
- [ ] Aplicar as migrations no Supabase, com backup e a mesma `APP_KEY`.
- [ ] Produção: HTTPS, CORS restrito ao front, conta Asaas de produção, SMTP real e e-mail de SAC, senha forte do admin.
- [ ] Atualizar na branch `main` os status em `data/requisitos.yaml`, o inventário de dados pessoais (RNF07) e a remoção do telefone.
- [ ] Alinhar com a equipe o nome da branch `devloper`.
