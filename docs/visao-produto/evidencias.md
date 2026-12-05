# Evidências

Registro das evidências do GameDuo, marketplace de coaching e duo remunerado desenvolvido pela equipe GoHorse na disciplina de Requisitos de Software da UnB/FCTE, turma T02, semestre 2026.2. A organização acompanha as iterações do OpenUP e as validações quinzenais com Ciro Vargas, cliente, idealizador e único tomador de decisão.

As decisões abaixo representam o momento de cada reunião: esta página preserva a versão discutida e o que foi decidido, sem reproduzir a especificação atual. Para a informação vigente, consultar:

| Assunto | Fonte vigente |
| --- | --- |
| Descrição e critérios dos requisitos | [Catálogo de requisitos (8.1–8.2)](8.1requisitos-software.md) |
| Recorte do MVP, iteração e status de cada requisito | [Backlog geral (10.1)](10.1backlog-geral.md) |
| Prazos, percentuais e regras de conclusão e disputa | [Regras de negócio (8.4)](8.4regras-negocio.md) |
| Participantes e responsabilidade pelas validações | [Interação entre Equipe e Cliente (7.3)](7.interacao-equipe.md#73-processos-de-validacao) |

Quando um ponto em aberto de uma reunião foi resolvido depois, o encaminhamento é indicado ao lado dele.

## Índice

| Iteração | Fase | Período | Reuniões e evidências |
| --- | --- | --- | --- |
| [1](#iteracao-1) | Iniciação | 11/08/2026 a 31/08/2026 | Escolha do projeto |
| [2](#iteracao-2) | Iniciação | 01/09/2026 a 08/09/2026 | [Reunião 1 — Características de Produto](#reuniao-1) |
| [3](#iteracao-3) | Elaboração | 09/09/2026 a 22/09/2026 | [Reunião 2 — Fluxograma completo](#reuniao-2); [Validação dos requisitos com o monitor](#validacao-monitor) |
| [4](#iteracao-4) | Elaboração | 23/09/2026 a 06/10/2026 | [Escolha das APIs](#escolha-apis); [Validação do fluxo de pagamentos](#validacao-pagamentos); [Reunião 3 — MoSCoW](#reuniao-3); [Reunião 4 — Matriz 4x4 e MVP da equipe](#reuniao-4) |
| [5](#iteracao-5) | Elaboração | 07/10/2026 a 13/10/2026 | [Reunião 5 — Validação do MVP](#reuniao-5) |
| [6](#iteracao-6) | Construção | 14/10/2026 a 27/10/2026 | Executada — modelagem do banco e diagrama de telas; RF14 e RF16 em andamento |
| [7](#iteracao-7) | Construção | 28/10/2026 a 10/11/2026 | Executada — validação das telas pela equipe e reunião com Ciro; RF13, RF15, RF18 e RF25 em andamento |
| [8](#iteracao-8) | Construção | 11/11/2026 a 17/11/2026 | Executada — decisão sobre os usuários finais; os seis RFs em débito foram concluídos e validados na Iteração 9 |
| [9](#iteracao-9) | Construção | 18/11/2026 a 01/12/2026 | Executada — [validação do MVP](#validacao-mvp) (25/11 e 28/11); [reunião de entrega com Ciro](#reuniao-entrega) (30/11) |
| [10](#iteracao-10) | Transição | 02/12/2026 a 10/12/2026 | Em andamento — homologação, correções pós-demonstração e aceite formal |

!!! note "Fontes e limites do registro"
    Os PDFs das reuniões 1, 2 e 3 foram lidos integralmente: 17, 34 e 24 páginas, respectivamente. São transcrições automáticas, sujeitas a erros. Falas ambíguas não foram convertidas em decisões definitivas. A presença foi identificada pelas falas registradas, sem pressupor a participação de toda a equipe. Os períodos das iterações seguem o cronograma informado para esta página.

## Iteração 1 — Iniciação {#iteracao-1}

**Período:** 11/08/2026 a 31/08/2026.

**Atividade registrada:** escolha do GameDuo como projeto da equipe. Não foi fornecida ata específica dessa escolha; não há reunião individualizada a detalhar nesta iteração.

## Iteração 2 — Iniciação {#iteracao-2}

**Período:** 01/09/2026 a 08/09/2026.

### Reunião 1 — Cliente: validação das Características de Produto {#reuniao-1}

**Data:** 03/09/2026, às 19h16 (UTC−03:00; o PDF registra 22h16 UTC).  
**Participantes identificados:** Ciro Vargas, Pedro Araujo Lucena e Ricardo Lucas.  
**Objetivo:** revisar as Características de Produto, esclarecer o funcionamento dos pagamentos e alinhar a comunicação com o cliente.

!!! abstract "Resumo"
    Foram discutidos pagamentos com divisão de receita, dados bancários dos prestadores, disponibilidade de saldo e solicitação de saque. A revisão incluiu avaliações, administração, acompanhamento das sessões e venda de guias e tutoriais. Integrações com plataformas de jogos foram sugeridas para apoiar a apresentação de credenciais. Ao final, Pedro e Ricardo organizaram ajustes na documentação após a saída do cliente.

!!! success "Decisões"
    - Incluir guias e tutoriais pagos e detalhar a administração, inclusive o cadastro dos jogos disponíveis.
    - Prever cadastro bancário, solicitação de saque e apresentação dos serviços prestados, ganhos e disponibilidade do saldo para o prestador.
    - Manter a escolha do gateway aberta à equipe; Ciro se dispôs a enviar documentação de referência sobre split. O exemplo de 30% para a plataforma e 70% para o prestador não define uma taxa imutável.
    - Caso haja armazenamento de cartão para compras futuras, utilizar o gateway para essa finalidade.
    - Adotar reuniões a cada 15 dias e comunicação pontual por WhatsApp ou Discord. Ciro informou disponibilidade entre 13h e 14h e após 18h.
    - Manter liberdade de escolha tecnológica. Ciro ofereceu apoio técnico caso a equipe adotasse PHP e React; a conversa interna posterior indicou preferência por essas tecnologias.

!!! warning "Pontos em aberto"
    - Selecionar o gateway e estudar split, prazos de disponibilidade, saque e integração. *Encaminhamento: Asaas escolhido na [Iteração 4](#escolha-apis); divisão e carência vigentes em [RN33](8.4regras-negocio.md#rn33) e [RN40](8.4regras-negocio.md#rn40).*
    - Investigar a viabilidade das APIs de jogos e das informações de perfil sugeridas. *Encaminhamento: APIs escolhidas na [Iteração 4](#escolha-apis); a verificação de credenciais ficou fora do MVP ([RN13](8.4regras-negocio.md#rn13)).*
    - Refinar as Características de Produto e validar a estratégia tecnológica com a equipe.
    - Torneios e desafios pagos foram ideias de evolução; a equipe indicou dificuldade de incluí-los no MVP, sem assumir compromisso de entrega.
    - A gravação começa durante a discussão de split. A parte anterior da conversa não pode ser reconstituída integralmente a partir deste PDF.

#### Vídeo

<iframe src="https://drive.google.com/file/d/1UH1ve2UZha2U-qVzk6gPEqmpTeKA1GZD/preview" title="Reunião 1 — Validação das Características de Produto" width="100%" style="aspect-ratio: 16 / 9; border: 0;" allow="autoplay; fullscreen" allowfullscreen loading="lazy"></iframe>

[Abrir no Google Drive](https://drive.google.com/file/d/1UH1ve2UZha2U-qVzk6gPEqmpTeKA1GZD/view)

#### Artefatos

[Transcrição da Reunião 1 — Overview (PDF)](../Evidencias/Reuniao%2001%20-%20Evidencias%20-%20Overview.pdf). Evidências: pagamentos, pp. 1–2; características e integrações, pp. 3–6; tecnologias e comunicação, pp. 6–8; encaminhamentos internos, pp. 9–17.

## Iteração 3 — Elaboração {#iteracao-3}

**Período:** 09/09/2026 a 22/09/2026.

### Reunião 2 — Cliente: validação do fluxograma completo {#reuniao-2}

**Data:** 17/09/2026, às 19h18 (UTC−03:00).  
**Participantes identificados:** Ciro Vargas, Pedro Araujo Lucena, Ricardo Lucas e Leonardo Paiva, que ingressou durante a reunião e contribuiu com sugestões técnicas.  
**Objetivo:** validar o fluxograma completo que fundamentou o levantamento dos requisitos, identificando ajustes nas jornadas de consumidores, prestadores e administração.

!!! abstract "Resumo"
    A equipe percorreu cadastro, autenticação, catálogo, oferta de serviços, agenda, pagamentos, avaliação e moderação. O fluxograma representava a visão completa do produto, da qual ainda seria extraído o MVP. Ciro esclareceu o uso de uma conta única para consumir e prestar serviços, a reserva de horários e as regras de movimentação de saldo. Leonardo contribuiu com alternativas de antecipação financeira, referências para benchmarking e sugestões de privacidade nas avaliações.

!!! success "Decisões"
    - Manter o fluxo de cadastro e login apresentado. Uma mesma conta poderá contratar e prestar serviços, inclusive reutilizar o saldo recebido dentro da plataforma.
    - Substituir a negociação inicial de horários pela seleção de uma agenda semanal configurada pelo prestador. Recusa e reagendamento foram discutidos; a confirmação automática foi esclarecida posteriormente na Reunião 3.
    - Tornar o selo de verificação opcional e específico por jogo. A discussão encaminhou a ausência de restrições a prestadores sem selo e a possibilidade de filtrar por verificação.
    - Creditar a carteira após a confirmação do pagamento. Manter o valor na conta do consumidor até a prestação e prever liberação após 48 horas sem disputa, ou antes mediante confirmação do serviço. A disponibilidade para saque depende do gateway. *Regra vigente: [RN29](8.4regras-negocio.md#rn29)–[RN30](8.4regras-negocio.md#rn30).*
    - Parametrizar comissões pelo painel administrativo, com valor padrão e ajustes por modalidade e perfil. Preservar preço e comissão das contratações já realizadas. *No MVP a divisão é fixa ([RN33](8.4regras-negocio.md#rn33)); a parametrização ficou para versões futuras ([RN34](8.4regras-negocio.md#rn34)).*
    - Unificar a confirmação da sessão e a avaliação na interação com o usuário, permitindo informar que a sessão não ocorreu e justificar o motivo.
    - Permitir denúncias a qualquer momento e análise manual de disputas, com decisões financeiras e sanções registradas pela moderação.
    - Prever Ciro como administrador e moderador inicial e permissões para futuros funcionários.
    - Incorporar à visão do produto a possibilidade de o consumidor publicar uma solicitação de duo para prestadores disponíveis.
    - Encaminhar o fluxograma ajustado para validação assíncrona por WhatsApp.

!!! warning "Pontos em aberto"
    - Escolha do gateway, prazo de repasse e política de antecipação, incluindo quem absorveria suas taxas. *Encaminhamento: gateway escolhido na [Iteração 4](#escolha-apis); a política de antecipação continua sem definição.*
    - Política e percentual de penalidade por cancelamento: 50% foi questionado, 10% foi mencionado como alternativa e ficou acordada a parametrização administrativa, com pesquisa comparativa a realizar. *No MVP o cancelamento devolve integralmente os créditos ([RN27](8.4regras-negocio.md#rn27)); a configuração de penalidades ficou fora do recorte.*
    - Forma de comunicação durante o serviço e risco de contratações posteriores fora da plataforma. Não houve compromisso de construir comunicação própria.
    - A recomputação diária da reputação foi recomendada por Leonardo; Ciro discutiu alternativas de cálculo e publicação após avaliações de ambas as partes. A transcrição não contém um aceite inequívoco de uma periodicidade única.

#### Vídeo

<iframe src="https://drive.google.com/file/d/19kv2NZ-MmCV9_V8NVWMS4t6Ms5MJOU2k/preview" title="Reunião 2 — Validação do fluxograma completo" width="100%" style="aspect-ratio: 16 / 9; border: 0;" allow="autoplay; fullscreen" allowfullscreen loading="lazy"></iframe>

[Abrir no Google Drive](https://drive.google.com/file/d/19kv2NZ-MmCV9_V8NVWMS4t6Ms5MJOU2k/view)

[Notas da reunião](https://docs.google.com/document/d/1DdExtkVQYN1dsL89_5yhMa0H33b32Jh61hItbdcQEKg/edit?usp=drivesdk)

#### Artefatos

**Fluxograma completo — Figma**

[Figma no contexto do MVP](10.1backlog-geral.md#1013-fluxograma-completo)

[Abrir no Figma](https://embed.figma.com/board/VFyXnt4X2cWQW8LYxHXFft/Sem-t%C3%ADtulo?node-id=0-1&p=f&embed-host=share)

[Transcrição da Reunião 2 — Fluxograma (PDF)](../Evidencias/Reuniao%2002%20-%20Evidencias%20-Fluxograma.pdf). Evidências: cadastro e agenda, pp. 1–6; pagamentos e cancelamento, pp. 7–17; moderação e conta única, pp. 18–25; comissões, avaliação e encaminhamentos, pp. 26–34.

### Validação dos requisitos com o monitor {#validacao-monitor}

**Data:** 19/09/2026.  
**Participantes:** equipe GoHorse e André (monitor da disciplina).  
**Objetivo:** revisar os requisitos funcionais e não funcionais com o monitor antes de sua publicação no GitPages.

!!! abstract "Resumo"
    A equipe apresentou ao monitor os requisitos levantados a partir do fluxograma validado na Reunião 2, para verificar a declaração e a classificação dos requisitos antes da publicação da seção de Requisitos de Software.

#### Vídeo

<iframe src="https://www.youtube.com/embed/p0EIO0XwIdA" title="Validação dos requisitos com o monitor" width="100%" style="aspect-ratio: 16 / 9; border: 0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>

[Abrir no YouTube](https://youtu.be/p0EIO0XwIdA)

## Iteração 4 — Elaboração {#iteracao-4}

**Período:** 23/09/2026 a 06/10/2026.

### Escolha das APIs {#escolha-apis}

**Objetivo:** definir os serviços externos de pagamento e de consulta de dados dos jogos.

!!! success "Decisões"
    - **Pagamentos:** Asaas.
    - **League of Legends:** Riot API.
    - **Counter-Strike 2:** Leetify, que utiliza o identificador Steam ID64.

!!! warning "Pontos em aberto"
    Data, participantes e registro da discussão não foram anexados. As APIs de jogos apoiam a verificação de credenciais, que está fora do MVP ([RN13](8.4regras-negocio.md#rn13)).

### Validação assíncrona do fluxo de pagamentos {#validacao-pagamentos}

**Data:** 24/09/2026.  
**Participantes identificados:** Ciro Vargas e Guilherme Brandão, pelo WhatsApp.  
**Objetivo:** validar com o cliente o fluxo proposto para o módulo de pagamentos.

!!! abstract "Resumo"
    Guilherme apresentou o documento do fluxo de pagamentos para orientar a implementação do backend. Ciro analisou a proposta e apontou a ausência da rota para solicitar saque para conta bancária.

!!! success "Decisões"
    Ciro solicitou a inclusão da rota/endpoint de solicitação de saque, observando que o fluxo apresentado contemplava apenas o cadastro do Pix. Sobre o restante do fluxo, respondeu: “O resto, tá ok”.

!!! info "Encaminhamento"
    O pedido foi incorporado ao escopo como saque para a chave Pix cadastrada ([RF28](8.1requisitos-software.md#rf28), [RN35](8.4regras-negocio.md#rn35)). O documento do fluxo foi atualizado em 01/10/2026 com a solicitação de saque (PDF abaixo).

!!! info "Versões do fluxo de pagamentos (conferido em 29/11/2026)"
    | Versão | O que se sabe | Avaliada por Ciro? |
    | --- | --- | --- |
    | 24/09/2026, 3 páginas | Enviada por Guilherme no WhatsApp; Ciro pediu a rota de saque e concordou com o resto (print acima). | Sim, com o pedido de saque |
    | 01/10/2026, 4 páginas | É o PDF publicado abaixo. Inclui o pedido de saque, a validação do valor mínimo e a carência de 30 dias. | Versão atualizada após o retorno de Ciro |

    **Coerência com o comportamento vigente:** a versão de 01/10 está de acordo com o [RF28](8.1requisitos-software.md#rf28), a [RN35](8.4regras-negocio.md#rn35), a [RN40](8.4regras-negocio.md#rn40) e a [RN41](8.4regras-negocio.md#rn41) (saque do saldo disponível para a chave Pix, carência de 30 dias e reserva do valor pedido). Há duas diferenças:

    - o fluxo não informa o valor mínimo de saque; no MVP, ele é R$ 20,00 ([RN42](8.4regras-negocio.md#rn42));
    - o fluxo envia a disputa para uma fila de moderação no sistema, que foi retirada do recorte em 14/11 (RF38); no MVP, a disputa é tratada fora do sistema ([RN44](8.4regras-negocio.md#rn44), [RN56](8.4regras-negocio.md#rn56)).

    **Versão atualizada (29/11/2026):** o diagrama abaixo redesenha o fluxo a partir do comportamento implementado e validado, já com o mínimo de R$ 20,00 (RN42) e com a disputa fora do sistema. O fluxo foi demonstrado a Ciro no sistema, na [reunião de entrega](#reuniao-entrega).

```mermaid
flowchart TD
    A[Consumidor escolhe um combo] --> B[Cobrança criada no Asaas<br>Pix ou cartão, vence em 1 dia]
    B --> C{Asaas confirma o pagamento?}
    C -- não / vencida --> C1[Sem créditos<br>pagamento tardio: administração confere]
    C -- sim --> D[Créditos disponíveis na carteira]
    D --> E[Contratação de um horário<br>reserva o valor na mesma operação]
    E --> F{Antes do horário}
    F -- cancelamento --> F1[Devolução integral ao consumidor]
    F -- sessão acontece --> G[Participantes registram o resultado<br>prazo de 48 h]
    G -- os dois: ocorreu<br>ou prazo sem problema --> H[Liberação: 70% prestador, 30% plataforma]
    G -- não ocorreu / problema --> G1[Valor segue retido<br>relato ao e-mail de SAC]
    G1 --> G2[Administração decide fora do sistema<br>e executa por comando com motivo]
    G2 -- devolver --> F1
    G2 -- liberar --> H
    H --> I[Carência de 30 dias]
    I --> J[Saldo disponível para saque]
    J --> K[Prestador pede o saque<br>mínimo R$ 20,00]
    K --> L[Valor reservado e Pix enviado pelo Asaas]
    L -- confirmado --> M[Saque pago]
    L -- falhou --> J
```

#### Artefatos

[Abrir PDF do fluxo de pagamentos](../pdfs/Game-Duo%20Fluxo%20de%20Pagamentos-%20Aprovado%20Pelo%20Ciro.pdf){ .md-button .md-button--primary target="_blank" rel="noopener" }

**Feedback de Ciro sobre pagamentos — WhatsApp, 24/09/2026**

![Conversa de WhatsApp de 24 de setembro de 2026 em que Ciro solicita uma rota para saque para conta bancária, aponta que existe apenas cadastro do Pix e concorda com o restante do fluxo de pagamentos](../assets/evidencias/feedback-ciro-pagamentos.png)

[Abrir print do feedback em tamanho original](../assets/evidencias/feedback-ciro-pagamentos.png).

### Reunião 3 — Cliente: priorização MoSCoW {#reuniao-3}

**Data:** 01/10/2026, às 20h05 (UTC−03:00).  
**Participantes identificados:** Ciro Vargas, Pedro Araujo Lucena, Guilherme Brandão e Ricardo Lucas.  
**Objetivo:** priorizar os requisitos pelo método MoSCoW e orientar a proposta de MVP compatível com a capacidade técnica e o prazo da equipe.

!!! abstract "Resumo"
    A equipe apresentou os requisitos para classificação pelo cliente e explicitou a intenção de entregar uma prova de conceito enxuta, passível de continuidade após a disciplina. Foram discutidas simplificações das ofertas, contratação automática e exclusão inicial de conteúdos gravados. Guilherme alinhou com Ciro o uso de sandbox para pagamentos e o esclarecimento assíncrono de dúvidas. A priorização seria combinada com a análise técnica da equipe antes da validação do MVP.

!!! success "Decisões"
    - Concentrar a proposta inicial no atendimento ao vivo. Ciro observou que coaching e duo compartilham o fluxo; não houve escolha inequívoca de apenas uma dessas duas modalidades.
    - Simplificar o gerenciamento de ofertas: manter a possibilidade de encerramento, evitando exigir uma operação independente de pausa.
    - Registrar automaticamente a contratação no horário selecionado. Se não puder atender, o prestador poderá cancelar, sem aceite prévio obrigatório.
    - Manter PHP no backend e React no frontend como tecnologias da prova de conceito.
    - Iniciar a integração de pagamentos em uma conta de sandbox da equipe, conforme a proposta apresentada por Guilherme e aceita por Ciro.
    - Preparar o MVP e agendar sua validação para a quarta-feira seguinte, às 19h30, correspondente a 07/10/2026. Esse agendamento não comprova a data de realização da Reunião 5.
    - Encaminhar dúvidas sobre pagamentos ao grupo para feedback assíncrono de Ciro, inclusive sobre solicitação de saque e disponibilidade do saldo.

!!! warning "Pontos em aberto"
    - Concluir a avaliação do esforço técnico, incluindo alinhamento com Rodrigo, e submeter o recorte do MVP ao cliente. *Encaminhamento: concluído nas [Reuniões 4](#reuniao-4) e [5](#reuniao-5).*
    - Confirmar o comportamento da integração quanto à consulta ou notificação de disponibilidade para saque.
    - Recuperar as classificações que ficaram truncadas ou ausentes na transcrição, listadas abaixo.

#### Vídeo

<iframe src="https://drive.google.com/file/d/1tDEYiYfPSyq3JMdf5Jp-2bvorxCM3hRC/preview" title="Reunião 3 — Priorização MoSCoW" width="100%" style="aspect-ratio: 16 / 9; border: 0;" allow="autoplay; fullscreen" allowfullscreen loading="lazy"></iframe>

[Abrir no Google Drive](https://drive.google.com/file/d/1tDEYiYfPSyq3JMdf5Jp-2bvorxCM3hRC/view)

#### Artefatos

[Registro e transcrição da Reunião 3 — MoSCoW (PDF)](../Evidencias/Reuniao%20-%2003%20-%20%20Evidencias%20-Moscow.pdf).

##### Resultado MoSCoW recuperável do PDF

O PDF contém um resumo automático e a transcrição, sem uma tabela final preenchida. As tabelas abaixo reconstituem apenas as classificações recuperáveis **tal como ditas na reunião**, com a localização na transcrição. Os códigos foram associados pelo nome à seção 8. Esta é a versão histórica: a classificação MoSCoW vigente de cada requisito está na [priorização (10.2)](10.2priorizacao.md#1023-avaliacao-consolidada), e a seleção do MVP, no [backlog geral (10.1)](10.1backlog-geral.md).

| Classificação | Requisitos funcionais identificados | Localização na transcrição |
| --- | --- | --- |
| Must have | RF01 — Cadastrar usuários; RF02 — Autenticar usuários; RF04 — Configurar perfil de prestação; RF05 — Manter dados de recebimento | pp. 6–7; 00:01:08–00:03:40 |
| Must have | RF07 — Consultar perfil de prestador; RF10 — Consultar detalhes de oferta; RF11 — Manter ofertas | pp. 7–9; 00:03:40–00:05:57 |
| Must have | RF13 — Encerrar oferta; RF14 — Configurar agenda semanal; RF16 — Agendar serviço | pp. 10–11; 00:08:16–00:09:45 |
| Must have | RF50 — Manter jogos do catálogo | p. 15; trecho anterior a 00:18:20 |
| Should have | RF36 — Registrar denúncia; RF40 — Executar decisão financeira; RF41 — Aplicar sanção a usuário | pp. 13–14; 00:13:41–00:15:06 |
| Should have | RF44 — Consultar usuários; RF46 — Acompanhar movimentações financeiras | pp. 14–15; 00:15:06–00:18:20 |
| Could have | RF08 — Calcular indicadores de atendimento; RF09 — Filtrar ofertas do catálogo | p. 7; 00:03:40 |
| Could have | RF31 — Registrar resultado da sessão; RF43 — Notificar participantes; RF47 — Configurar comissões | pp. 13–15; 00:12:19–00:18:20 |
| Won't have | RF06 — Verificar credencial de jogo; RF17 — Reagendar serviço | pp. 7 e 11; 00:02:27–00:03:40 e 00:09:45 |
| Won't have | RF19 — Publicar solicitação de serviço; fluxo associado a RF20 — Oferecer atendimento a solicitações de serviço e RF21 — Selecionar prestador para solicitações | pp. 11–12; 00:09:45–00:10:55; exclusão do fluxo secundário, com respostas parcialmente truncadas |
| Won't have | RF29 — Comprar conteúdo; RF30 — Acessar conteúdo adquirido; RF33 — Avaliar conteúdo | pp. 12–13; 00:12:19–00:13:41; exclusão explícita de guias e tutoriais do recorte |
| Won't have | RF48 — Configurar penalidades de cancelamento; RF51 — Atualizar informações institucionais | p. 15; 00:16:23–00:18:20 |

| Classificação | Requisitos não funcionais identificados | Localização na transcrição |
| --- | --- | --- |
| Must have | RNF02 — Restrição de acesso | p. 16; 00:19:50 |
| Should have | RNF07 — Proteção de dados pessoais; RNF08 — Clareza das mensagens de validação; RNF09 — Consistência da agenda | p. 17; 00:21:23 |
| Should have | RNF12 — Consistência visual entre telas; RNF15 — Tolerância a falhas de integração | p. 18; 00:22:48 |
| Won't have | RNF04 — Configurabilidade de taxas | p. 16; 00:19:50 |

!!! warning "Classificações não recuperadas com segurança"
    - **RF03:** o resumo automático o chama de essencial, mas a transcrição contém “Should have” na transição para o requisito seguinte. A prioridade precisa ser conferida na gravação.
    - **RF12:** houve proposta de unificação com encerramento; não é possível atribuir uma prioridade independente com segurança.
    - **RF15, RF18, RF22–RF28, RF32, RF34–RF35, RF37–RF39, RF42, RF45 e RF49:** respostas ausentes, truncadas ou sem associação inequívoca a cada item.
    - **RF25:** o resumo automático registra Won't have, mas a transcrição contém uma explicação e resposta posterior truncada que pode indicar revisão. O quadro da equipe inclui RF25; não se deve retroagir essa seleção como classificação de Ciro.
    - **RF52–RF54 atuais:** não aparecem como itens independentes com esses nomes. No final da lista apresentada foram discutidos cupons e promoções, relatórios analíticos e suporte via chat. Relatórios e chat foram encaminhados para exclusão inicial; a resposta sobre cupons não ficou registrada com clareza. Não há base para transferir essas classificações aos RF52–RF54 atuais.
    - **RNF01, RNF03, RNF05, RNF06, RNF10, RNF11, RNF13, RNF14 e RNF16:** não há categoria inequívoca por item na transcrição. A escolha tecnológica de RNF06 foi confirmada, mas isso não permite inventar sua categoria MoSCoW. Para RNF14 consta apenas “M.”, insuficiente para distinguir uma classificação de uma interjeição.
    - O interlocutor anuncia 15 RNFs, mas a leitura inclui também responsividade, correspondente ao RNF16 atual.

### Reunião 4 — Equipe: matriz 4x4 e MVP da equipe {#reuniao-4}

**Data:** 05/10/2026.  
**Participantes:** equipe GoHorse.  
**Objetivo:** combinar a priorização do cliente com a análise de esforço técnico na matriz 4x4 e definir a proposta de MVP da equipe.

!!! abstract "Resumo"
    A equipe posicionou os requisitos na matriz 4x4 e registrou o resultado no quadro “MVP Definido”, reproduzido abaixo: 24 RFs e nove RNFs selecionados, com RNF15 indicado parcialmente, e os 16 RNFs classificados em quatro grupos — obrigatórios ao MVP, associados a RFs do MVP, evolutivos e não aplicáveis ao MVP.

!!! success "Decisões"
    - Adotar o conjunto de RFs e RNFs do quadro como proposta de MVP da equipe, a ser submetida a Ciro.
    - Classificar os RNFs nos quatro grupos acima, conforme sua necessidade no recorte.

    A proposta foi aprovada por Ciro sem alterações na [Reunião 5](#reuniao-5). A relação vigente dos itens, com códigos, nomes, grupos dos RNFs e iterações, está no [backlog geral](10.1backlog-geral.md); o alcance parcial de RNF11 e RNF15 está na [seção 10.3](10.3mvp.md#1032-requisitos-nao-funcionais-e-alcance-no-mvp).

!!! warning "Pontos em aberto"
    - As justificativas individuais de inclusão e exclusão não foram registradas — por exemplo, a ausência de RF24, classificado como Must Have. *Encaminhamento: as justificativas das escolhas que contrariam a prioridade (RF24, RF09 e RF31) foram registradas na [seção 10.3](10.3mvp.md).*

#### Vídeos

**Vídeo 1**

<iframe src="https://www.youtube.com/embed/fQHvUyyZa-I" title="Reunião 4 — Matriz 4x4 e MVP da equipe — Vídeo 1" width="100%" style="aspect-ratio: 16 / 9; border: 0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>

[Abrir no YouTube](https://youtu.be/fQHvUyyZa-I)

**Vídeo 2**

<iframe src="https://www.youtube.com/embed/5EjwR8RfziE" title="Reunião 4 — Matriz 4x4 e MVP da equipe — Vídeo 2" width="100%" style="aspect-ratio: 16 / 9; border: 0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>

[Abrir no YouTube](https://youtu.be/5EjwR8RfziE)

#### Artefatos

!!! note "Documento de esforço técnico"
    [Abrir o documento de esforço técnico da equipe no Google Docs](https://docs.google.com/document/d/1Hxlh8ZO2rxC6jZqPk88HC0XBVaTiWfxHmDVx5BruZbI/edit).

**Matriz 4x4 — Figma**

<iframe src="https://embed.figma.com/board/ossWEDtUAnf3qn1bXPwJLl/Matriz-4x4--?node-id=0-1&amp;embed-host=share" title="Matriz 4x4 de priorização do MVP do GameDuo" width="100%" height="500" style="border: 0;" allowfullscreen loading="lazy"></iframe>

[Abrir no Figma](https://embed.figma.com/board/ossWEDtUAnf3qn1bXPwJLl/Matriz-4x4--?node-id=0-1&embed-host=share)

**Quadro “MVP Definido”**

![Quadro MVP Definido da equipe GoHorse, com 24 requisitos funcionais selecionados, nove requisitos não funcionais selecionados e quatro grupos de classificação dos RNFs](../assets/evidencias/mvp-definido.jpg)

[Abrir imagem do MVP em tamanho original](../assets/evidencias/mvp-definido.jpg).

O rótulo “MVP Definido” sobrepõe o código do primeiro cartão do quadro; o nome “Cadastrar usuários” está legível e foi associado a RF01.

## Iteração 5 — Elaboração {#iteracao-5}

**Período:** 07/10/2026 a 13/10/2026.

### Reunião 5 — Cliente: validação do MVP {#reuniao-5}

**Data:** 07/10/2026.  
**Participantes:** Ciro Vargas, Pedro Araujo Lucena e Ricardo Lucas.  
**Objetivo:** submeter o MVP definido pela equipe à validação de Ciro Vargas.

!!! abstract "Resumo"
    A reunião abriu com a discussão contextual, explicando ao Ciro qual a situação atual do projeto, que a equipe escolheu os RFs e os RNFs para o MVP, e começou a mostragem.

!!! success "Decisões"
    
    Não houve nenhuma discordância sobre qual requisito deveria ou não deveria parar no MVP, os requisitos selecionados pela equipe foram aprovados pelo Ciro e o projeto poderá andar para frente.

#### Vídeo

Sem link de vídeo

!!! info "Decisão sobre a validação com usuários"
    A validação do protótipo com um consumidor e um prestador, prevista até 13/10/2026 nas Lições Aprendidas da Unidade 1, não foi possível por falta de conciliação de agenda com usuários em potencial. A decisão foi remover os usuários como stakeholders do projeto, mantendo Ciro Vargas como único tomador de decisão.

#### Artefatos

**Fluxograma do MVP — Figma**

[Fluxograma no contexto do Backlog](10.3mvp.md#1033-fluxograma-do-mvp)

[Abrir no Figma](https://embed.figma.com/board/LH2mEi8MRBysizoEl4KS4D/Untitled?node-id=0-1&embed-host=share)

## Iteração 6 — Construção {#iteracao-6}

**Status:** Executada, conforme o [cronograma](6.cronograma-entregas.md). O período foi encerrado com RF14 e RF16 em andamento; ver o débito técnico na [Iteração 8](#iteracao-8).  
**Período:** 14/10/2026 a 27/10/2026.

### Resultado da iteração {#resultado-iteracao-6}

Registro feito em 29/11/2026 a partir do histórico do repositório (branch `devloper`).

| Data | O que foi integrado | Quem |
| --- | --- | --- |
| 21/10 | Base do back-end (Laravel) | Guilherme |
| 22/10 | Rota de cadastro de usuário ([RF01](8.1requisitos-software.md#rf01)) | Pedro |
| 23/10 | Login com JWT ([RF02](8.1requisitos-software.md#rf02)) e cadastro, consulta e edição de ofertas ([RF11](8.1requisitos-software.md#rf11)), integrando front e back | commit sem autor identificado no git |
| 26–27/10 | Ajustes de desempenho e novo esquema do banco | Pedro e Guilherme |

**Ficou em andamento:** [RF14](8.1requisitos-software.md#rf14) (agenda) e [RF16](8.1requisitos-software.md#rf16) (contratação), além de partes do perfil de prestação e do detalhe da oferta que só foram completadas na Iteração 9. Esses itens foram retomados na Iteração 8 e concluídos na Iteração 9 ([resultado da Iteração 9](#resultado-iteracao-9)). Com isso, o objetivo da iteração — um fluxo vertical do cadastro ao agendamento — não foi alcançado no período.

**Revisão:** as integrações foram feitas por merge direto, sem pull request revisado. **Testes:** testes automáticos do back-end para cadastro, login e ofertas.

**Demonstração ao cliente:** o incremento foi demonstrado a Ciro, junto com os das Iterações 7 a 9, na [reunião de entrega](#reuniao-entrega) de 30/11.

**Telas da versão final:** [cadastro e login](../assets/validacao/rf01-c1-2b-logado-nickname-no-cabecalho.jpg) ([RF01](8.1requisitos-software.md#rf01), [RF02](8.1requisitos-software.md#rf02)), [perfil de prestação](../assets/validacao/rf04-p1-3-perfil-ativado.jpg) ([RF04](8.1requisitos-software.md#rf04)), [agenda da oferta](../assets/validacao/b6-1-agenda-oferta-a-salva.jpg) ([RF14](8.1requisitos-software.md#rf14)) e [confirmação da contratação](../assets/validacao/rf16-c-2-confirmar-contratacao.jpg) ([RF16](8.1requisitos-software.md#rf16)).

### Artefatos

#### Modelagens do Banco de dados

[Modelagem Conceitual Tela de Login](https://app.brmodeloweb.com/conceptual/6ad2a9ef296a5f28e44532db)

[Modelagem Física Tela de Login](https://app.brmodeloweb.com/logic/6ad2d4f3296a5f28e4453b0b)

#### Diagrama de telas

[Funcionalidade de telas](https://www.figma.com/board/VFyXnt4X2cWQW8LYxHXFft/Sem-t%C3%ADtulo?node-id=0-1&p=f&t=GCe9FLCYMb5P8rra-0)


## Iteração 7 — Construção {#iteracao-7}

**Status:** Executada, conforme o [cronograma](6.cronograma-entregas.md). O período foi encerrado com RF13, RF15, RF18 e RF25 em andamento; ver o débito técnico na [Iteração 8](#iteracao-8).  
**Período:** 28/10/2026 a 10/11/2026.

!!! abstract "Resumo"
    Ciro esteve em viagem durante a iteração, e por isso houve uma única reunião com ele no período. As demais validações foram feitas por mensagem, o que tornou as respostas mais lentas. Ao final da iteração, a equipe validou em conjunto todas as telas do incremento, em reunião gravada.

### Validação das telas pela equipe {#validacao-telas-iteracao-7}

Reunião interna de encerramento da iteração, em que a equipe percorreu e validou todas as telas do incremento.

<div class="gd-video">
  <iframe src="https://www.youtube-nocookie.com/embed/nKARX4PKzFA" title="GameDuo — Validação das telas da Iteração 7" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" loading="lazy" allowfullscreen></iframe>
</div>

Caso o vídeo não carregue acima, assista diretamente no YouTube: [GameDuo | Validação das telas da Iteração 7](https://youtu.be/nKARX4PKzFA)

Esta foi uma **revisão interna** das telas, feita pela equipe. Ela é distinta da avaliação do incremento pelo cliente, feita na [reunião de entrega](#reuniao-entrega).

### Resultado da iteração {#resultado-iteracao-7}

Registro feito em 29/11/2026 a partir do histórico do repositório.

| Data | O que foi integrado | Quem |
| --- | --- | --- |
| 01/11 | Primeira integração com o gateway Asaas (compra de créditos, [RF22](8.1requisitos-software.md#rf22)) | Guilherme |
| 03–04/11 | Área administrativa: papel de administrador, consulta de usuários ([RF44](8.1requisitos-software.md#rf44)) e manutenção de jogos ([RF50](8.1requisitos-software.md#rf50)) | Pedro |
| 09/11 | Merge da área administrativa na `devloper` | Guilherme |

**Ficou em andamento:** [RF13](8.1requisitos-software.md#rf13), [RF15](8.1requisitos-software.md#rf15), [RF18](8.1requisitos-software.md#rf18) e [RF25](8.1requisitos-software.md#rf25). O RF44, planejado para a Iteração 9, foi adiantado. Os itens em andamento foram retomados na Iteração 8 e concluídos na Iteração 9. Sem a reserva de créditos, o incremento "créditos e reserva" ficou incompleto no período.

**Revisão:** merge direto, sem pull request revisado. **Testes:** testes automáticos do back-end da área administrativa.

**Demonstração ao cliente:** Ciro esteve em viagem no período; o incremento foi demonstrado a ele na [reunião de entrega](#reuniao-entrega) de 30/11.

**Telas da versão final:** [pagamento aprovado](../assets/validacao/rf22-c-7-pagamento-aprovado.jpg) ([RF22](8.1requisitos-software.md#rf22)), [créditos retidos na carteira](../assets/validacao/rf25-c-4-carteira-retido.jpg) ([RF25](8.1requisitos-software.md#rf25)), [cancelamento com devolução](../assets/validacao/rf18-c-15-apos-cancelar.jpg) ([RF18](8.1requisitos-software.md#rf18)) e [consulta de usuários](../assets/validacao/rf44-m2-lista-usuarios.jpg) ([RF44](8.1requisitos-software.md#rf44)).

## Iteração 8 — Construção {#iteracao-8}

**Status:** Executada. Os seis RFs em débito técnico listados abaixo foram construídos e validados pela equipe na [Iteração 9](#iteracao-9).  
**Período:** 11/11/2026 a 17/11/2026.

### Decisões feitas pela equipe

Devido a falta de conciliação de tempo com os usuários finais, foi decidido que os representantes citados serão removidos do escopo do projeto.

### Resultado da iteração {#resultado-iteracao-8}

**Integrado no período:** telas de carteira, compra de moedas e pagamento ([RF22](8.1requisitos-software.md#rf22), [RF23](8.1requisitos-software.md#rf23)), senha forte no cadastro, confirmação antes de ações e testes do front (Vitest).

**Ficou em andamento:** os itens próprios da Iteração 8 ([RF03](8.1requisitos-software.md#rf03), [RF26](8.1requisitos-software.md#rf26), [RF27](8.1requisitos-software.md#rf27), [RF31](8.1requisitos-software.md#rf31)) e os seis em débito. A entrega da Unidade 3 (17/11) foi feita com o fluxo de contratação ainda incompleto. O planejamento seguinte concentrou todos esses itens na Iteração 9 ([cronograma](6.cronograma-entregas.md#64-construcao)).

!!! info "Registro da iteração"
    - **Demonstração ao cliente:** a demonstração consolidada das Iterações 6 a 8 foi feita na [reunião de entrega](#reuniao-entrega) de 30/11, já com o MVP completo.
    - **Débito técnico (histórico de 17/11):** seis RFs não foram concluídos no período da iteração em que foram planejados e estavam em andamento na Iteração 8:
        - Iteração 6: RF14 (configuração de agenda semanal) e RF16 (registro automático da contratação). As descrições do catálogo não corresponderam ao que a equipe planejou entregar, e o desalinhamento não foi percebido na época.
        - Iteração 7: RF13 (encerrar oferta), RF15 (consultar disponibilidade), RF18 (cancelar contratação) e RF25 (reservar créditos).

        O status desses itens é mantido no [catálogo de requisitos](8.1requisitos-software.md), separado do status das iterações.

## Iteração 9 — Construção {#iteracao-9}

**Status:** Executada.

**Período:** 18/11/2026 a 01/12/2026.

!!! abstract "Resumo"
    Os 23 RFs e os 11 RNFs do MVP foram construídos e validados pela equipe com o sistema rodando e estão concluídos pelo [DoD](9.dordod.md#98-registros-de-conclusao-dod). A 1ª validação, em 25/11, gerou um inventário de correções. Os itens corrigíveis foram corrigidos, cada um com teste automático, e todo o sistema foi validado de novo em 28/11: 153 casos, com 142 aprovados. Os casos restantes envolvem valores definidos como parâmetros de negócio ou a configuração do ambiente de produção.

### Validação dos requisitos do MVP {#validacao-mvp}

O resultado por requisito, os parâmetros de negócio e as capturas de tela estão em [Validação do MVP](../entregas/validacao-mvp.md). O resultado de cada critério está no [registro de testes](9.dordod.md#961-registro-dos-itens-do-mvp-revalidacao-de-28112026).

### Resultado da iteração {#resultado-iteracao-9}

| Data | O que aconteceu |
| --- | --- |
| 23/11 | Os 15 RFs que faltavam (6 incompletos e 9 sem código) foram implementados em um único commit na branch `feat/finaliza-mvp`, sem autor identificado no git. |
| 25/11 | 1ª validação: 135 casos, 15 achados. Auditoria do código identificou riscos de segurança e de dinheiro. |
| 25–28/11 | Correções, uma por commit, cada uma com teste automático (branch `fix/finaliza-mvp`, Pedro). |
| 28/11 | Revalidação completa: 153 casos, 142 aprovados. PR #44 aberto para a `devloper`. |
| 29/11 | PR #44 revisado e integrado à `devloper`. |
| 30/11 | PR #45 integra a `devloper` à branch principal (`main`). |
| 30/11 | [Reunião de entrega](#reuniao-entrega): demonstração do MVP a Ciro. |

**Telas da versão final:** [recuperação de senha](../assets/validacao/rf03-c6b-5-senha-alterada.jpg) ([RF03](8.1requisitos-software.md#rf03)), [dados de recebimento](../assets/validacao/rf05-s5-get-recebimento-mascarado.jpg) ([RF05](8.1requisitos-software.md#rf05)), [filtros do catálogo](../assets/validacao/b4-7-filtro-combinado.jpg) ([RF09](8.1requisitos-software.md#rf09)), [resultado da sessão](../assets/validacao/rf31-c-2-consumidor-ocorreu-b-modal.jpg) ([RF31](8.1requisitos-software.md#rf31)) e [saque solicitado](../assets/validacao/rf28-d-7-saque-solicitado.jpg) ([RF28](8.1requisitos-software.md#rf28)).

**Efeito no processo:** o atraso das Iterações 6 a 8 concentrou a construção em poucos dias da Iteração 9, em um commit grande. A equipe compensou com validação caixa-preta completa, correções rastreáveis e revisão por pares no PR #44 antes da integração.

### Reunião de entrega {#reuniao-entrega}

**Data:** 30/11/2026.
**Participantes:** Ciro (cliente) e equipe.

Demonstração do MVP a Ciro no ambiente publicado para a disciplina, conectado ao sandbox do Asaas.

<div class="gd-video">
  <iframe src="https://www.youtube-nocookie.com/embed/8QCALDf6MsU" title="GameDuo — Reunião de entrega do projeto para o cliente" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" loading="lazy" allowfullscreen></iframe>
</div>

Caso o vídeo não carregue acima, assista diretamente no YouTube: [GameDuo | Reunião de entrega do projeto para o cliente](https://youtu.be/8QCALDf6MsU)

**Ata da reunião:** [resumo e transcrição (PDF)](../assets/evidencias/ata-reuniao-entrega-2026-11-30.pdf)

| O que foi demonstrado | Requisitos |
| --- | --- |
| Compra de 500 moedas pelo sandbox do Asaas | [RF22](8.1requisitos-software.md#rf22), [RF23](8.1requisitos-software.md#rf23) |
| Consulta da oferta, agenda e contratação de uma sessão | [RF14](8.1requisitos-software.md#rf14), [RF15](8.1requisitos-software.md#rf15), [RF16](8.1requisitos-software.md#rf16) |
| Aba de sessões do prestador, com contatos e confirmação do resultado em até 48 horas | [RF31](8.1requisitos-software.md#rf31) |
| Carteira do prestador: valor retido, taxa da plataforma, saldo disponível, saque mínimo de R$ 20,00 e liberação após a carência | [RF25](8.1requisitos-software.md#rf25), [RF26](8.1requisitos-software.md#rf26), [RF27](8.1requisitos-software.md#rf27), [RF28](8.1requisitos-software.md#rf28), [RN42](8.4regras-negocio.md#rn42) |
| Criação de oferta com agenda semanal, bloqueio de horários simultâneos e da contratação do próprio serviço | [RF11](8.1requisitos-software.md#rf11), [RF14](8.1requisitos-software.md#rf14), [RF16](8.1requisitos-software.md#rf16) |
| Área administrativa: manutenção do catálogo de jogos e consulta de usuários | [RF50](8.1requisitos-software.md#rf50), [RF44](8.1requisitos-software.md#rf44) |

**Sugestões de Ciro registradas na reunião:** processar os pagamentos do gateway de forma assíncrona, com filas (por exemplo, RabbitMQ ou SQS), para que uma queda do gateway não interrompa a transação; e exibir imagens de fundo dos jogos na listagem do catálogo.

## Iteração 10 — Transição {#iteracao-10}

**Status:** Em andamento.

**Período:** 02/12/2026 a 10/12/2026.

O período foi iniciado em 02/12. Este registro separa as evidências já disponíveis do que ainda depende de execução ou decisão; ele não altera o status dos requisitos no [catálogo](8.1requisitos-software.md) nem registra aceite formal do cliente.

| Frente | Situação nesta atualização | Evidência / pendência |
| --- | --- | --- |
| Demonstração do MVP | Realizada em 30/11; não equivale ao aceite formal | [Reunião de entrega](#reuniao-entrega), com vídeo e ata |
| Correções e nova verificação | A revalidação completa de 28/11 é anterior à demonstração; as correções pós-demonstração e a nova verificação permanecem na Transição | [Validação do MVP](../entregas/validacao-mvp.md) e [registro de conclusão da DoD](9.dordod.md#98-registros-de-conclusao-dod) |
| Ressalvas, reprovação e casos não testáveis | Pendentes de correção, decisão de escopo ou tratamento próprio; o cronograma não declara atendimento integral | [Ressalvas da revalidação](../entregas/validacao-mvp.md#ressalvas-da-revalidacao) e issue [#56](https://github.com/mdsreq-fga-unb/REQ-2026.2-T02-GameDuo/issues/56) |
| Configuração de produção | Pendências de ambiente e conta de produção listadas na validação | [Antes de publicar em produção](../entregas/validacao-mvp.md#antes-de-publicar-em-producao) |
| Homologação e aceite formal | Nenhum aceite formal está registrado nas evidências desta página; é uma pendência de encerramento | [DoD — conclusão dos itens e aceite](9.dordod.md#98-registros-de-conclusao-dod) |
| Feedback final e encaminhamentos | As sugestões da reunião de 30/11 estão registradas na seção da reunião; decisões, responsáveis e status dos encaminhamentos devem ser consolidados no registro solicitado pela issue [#58](https://github.com/mdsreq-fga-unb/REQ-2026.2-T02-GameDuo/issues/58) | [Reunião de entrega](#reuniao-entrega) |



