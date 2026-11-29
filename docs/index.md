# GameDuo

Disciplina de Requisitos de Software - Turma 02 - 2026.2 | Universidade de Brasília (UnB/FGA)

Este é o site oficial da documentação do produto **GameDuo**.

---

## Sobre o Projeto

O **GameDuo** é uma plataforma que conecta jogadores para a contratação de sessões de **coaching** (orientação técnica) e parcerias remuneradas para jogar em dupla (**duo**) em jogos competitivos de alta exigência, como *League of Legends*.

Hoje, esse tipo de contratação acontece de forma informal, por canais como WhatsApp e Discord, sem verificação de credenciais nem garantia de pagamento — o que gera desconfiança entre as partes. O GameDuo pretende resolver isso com um fluxo de contratação padronizado e seguro, verificação do nível técnico (elo) dos prestadores e custódia do pagamento até a validação da sessão.

!!! info "O que a primeira versão (MVP) entrega"
    O MVP entrega o fluxo de contratação de ponta a ponta: catálogo, agenda, contratação com créditos retidos até a conclusão da sessão, registro do resultado, divisão da receita e saque. Duas partes da visão ainda **não** estão nele:

    - **Verificação do nível técnico:** no MVP, o nível é **declarado pelo prestador** e o perfil avisa que ele não foi verificado ([RN13](visao-produto/8.4regras-negocio.md#rn13)). A verificação por API do jogo, a reputação e os indicadores de atendimento ficam para versões futuras.
    - **Pagamento real:** a compra de créditos e o saque funcionam com o gateway Asaas em **ambiente de testes (sandbox)**, que faz parte do recorte de validação. A operação com dinheiro real depende da conta de produção do cliente, ainda não configurada nem demonstrada.

    Problemas na sessão são analisados pela administração fora do sistema, a partir do e-mail de atendimento ([RN44](visao-produto/8.4regras-negocio.md#rn44)). O alcance de cada característica está na [seção 2.3](visao-produto/2.solucao-proposta.md#23-caracteristicas-de-produto-cp) e no [MVP](visao-produto/10.3mvp.md).

<div class="grid cards" markdown>

-   :material-account-voice: __Coaching Personalizado__

    ---

    Sessões individuais com jogadores experientes, focadas no erro específico de cada jogador.

-   :material-account-group: __Duo Remunerado__

    ---

    Parcerias de jogo pagas, para quem quer companhia ou apoio técnico durante a partida.

-   :material-shield-check-outline: __Segurança e Confiança__

    ---

    Na visão do produto: verificação de credenciais, custódia de pagamento e moderação contra toxicidade. No MVP: nível declarado pelo prestador, créditos retidos até a conclusão da sessão (pagamento em ambiente de testes) e análise de problemas pela administração.

</div>

---

## Navegação Rápida

Explore as principais áreas da documentação:

<div class="grid cards" markdown>

-   :material-clipboard-text-outline: __Visão do Produto e Projeto__

    ---

    Cenário atual do cliente, oportunidade de negócio, solução proposta e estratégias de engenharia.

    [:octicons-arrow-right-24: Acessar](visao-produto/1.cenario-atual.md)

-   :material-format-list-checks: __Requisitos e Regras de Negócio__

    ---

    Requisitos funcionais e não funcionais, rastreabilidade e regras de negócio do MVP.

    [:octicons-arrow-right-24: Acessar](visao-produto/8.1requisitos-software.md)

-   :material-calendar-range: __Cronograma__

    ---

    Fases do OpenUP, iterações executadas e planejamento da construção do MVP.

    [:octicons-arrow-right-24: Acessar](visao-produto/6.cronograma-entregas.md)

-   :material-folder-check-outline: __Entregas e Evidências__

    ---

    Entregas de cada Unidade e registros das reuniões e validações com o cliente.

    [:octicons-arrow-right-24: Acessar](entregas/unidade-1.md)

</div>

---

## Integrantes do Projeto

<ul class="gd-team">
  <li>
    <a class="gd-team__card" href="https://github.com/Guibs969" title="Desenvolvimento Backend (líder)">
      <img src="img/guilherme-brandao.jpg" alt="Guilherme Brandão" loading="lazy">
      <span class="gd-team__name">Guilherme Brandão</span>
      <span class="gd-team__handle">@Guibs969</span>
    </a>
  </li>
  <li>
    <a class="gd-team__card" href="https://github.com/Rukkakun" title="Banco de Dados · Analista de Requisitos">
      <img src="img/paulo-lucca.jpg" alt="Paulo Lucca" loading="lazy">
      <span class="gd-team__name">Paulo Lucca</span>
    
      <span class="gd-team__handle">@Rukkakun</span>
    </a>
  </li>
  <li>
    <a class="gd-team__card" href="https://github.com/PedroAraujo004" title="Product Owner · Analista de Requisitos (líder) · Frontend · Backend">
      <img src="img/pedro-araujo.jpg" alt="Pedro Araujo" loading="lazy">
      <span class="gd-team__name">Pedro Araujo</span>
      <span class="gd-team__handle">@PedroAraujo004</span>
    </a>
  </li>
  <li>
    <a class="gd-team__card" href="https://github.com/ChickRicks" title="Gerente de Projeto · QA · Banco de Dados (líder)">
      <img src="img/ricardo-lucas.jpg" alt="Ricardo Lucas" loading="lazy">
      <span class="gd-team__name">Ricardo Lucas</span>
      <span class="gd-team__handle">@ChickRicks</span>
    </a>
  </li>
  <li>
    <a class="gd-team__card" href="https://github.com/Rodrigoatila09" title="Desenvolvimento Frontend (líder)">
      <img src="img/rodrigo-atila.jpg" alt="Rodrigo Átila" loading="lazy">
      <span class="gd-team__name">Rodrigo Átila</span>
      <span class="gd-team__handle">@Rodrigoatila09</span>
    </a>
  </li>
</ul>

---

## Histórico de Revisão

Atualizações terão as seguintes motivações:

- Fim de iteração, veja [cronograma](visao-produto/6.cronograma-entregas.md) para ver os dias que serão modificados

- Novas regras de negócio discutidas, vindas de uma reunião com o cliente.

- Em caso de ambiguidade em um requisito, discutida em uma reunião com a equipe, terá o dia e a mudança no requisito.

| Data | Versão | Descrição | Autor(es) |
|:---|:---|:---|:---|
| 02/09/2026 | 0.1 | Abertura do documento e estruturação inicial | Guilherme Brandão |
| 03/09/2026 | 0.2 | Primeira reunião com cliente  | Ricardo Lucas e Pedro Araujo |
| 05/09/2026 | 0.3 | Elaboração da seção 4 — Estratégias de Engenharia de Software |Equipe GoHorse |
| 05/09/2026 | 0.5 | adiciona mapa de stakeholders  e(sessão 1.6) | Pedro Araujo|  
| 06/09/2026 | 0.6 | 2.3  características do produto  | Pedro Araujo|   
| 06/09/2026 | 0.7 | Arrumado alguns detalhes, colocado 2.7 e 7.3  | Ricardo Lucas| 
| 06/09/2026 | 0.8 |  Viabilidade da Proposta e  Intervenção Social | Guilherme Brandão |
| 06/09/2026 | 0.9 |  5.0 Engenharia de Requisitos | Equipe GoHorse | 
| 06/09/2026 | 0.10 | 6.0 Cronograma  Entregas | Equipe GoHorse |
| 06/09/2026 | 0.11 | Licoes Aprendidas | Equipe GoHorse |
| 08/09/2026 | 0.12 | Adiciona video da entrega e ajusta navegação | Equipe GoHorse |
| 12/09/2026 | 0.13 |  Correções Issue do professor referente a Solução Proposta | Guilherme Brandão |
| 12/09/2026 | 0.14 | Revisao e alteração de Intervenção Social e Lições aprendidas| Pedro Araujo |
| 14/09/2026 | 0.15 | Correções da Issue 4 — refaz o quadro comparativo e a justificativa da seção 4 (OpenUP × RAD) | Rodrigo Átila |
| 21/09/2026 | 0.16 | Inclusão da seção 8 — Requisitos de Software: RFs, RNFs e matriz-síntese de rastreabilidade | Pedro Araujo |
|22/09/2026 | 0.17 | Reorganiza nomes, descrições e formatação dos requisitos na seção 8 | Equipe GoHorse |
| 02/10/2026 | 0.18 | Revisão das seções 3 — Intervenção Social, 7 — Interação entre Equipe e Cliente e 11 — Lições Aprendidas: complementa a análise de riscos sociais, define participantes e responsabilidades na validação e detalha ações de melhoria e impactos da redução da equipe. | Pedro Araujo |
|02/10/2026 | 0.19 | Corrige representações visuais (rich picture, ishikawa e mapa stakeholders) da seção 1 com base nos feedbacks das issue 1 | Rodrigo Átila |
| 11/10/2026 | 0.20 | Criação da seção 14 — Evidências, organizada por iteração, com resumos das reuniões, priorização MoSCoW, transcrição dos RFs e RNFs do MVP e incorporação de vídeos, Figmas e imagens; inclusão no menu; organização do feedback de pagamentos na iteração 4 com botão para o PDF; atualização dos Figmas das reuniões 2 e 5 e inclusão dos dois vídeos da reunião 4; remoção da seção 13 — Provas de produção e validação do build do MkDocs. | Guilherme Brandão e Pedro Araújo |
| 11/10/2026 | 0.21 | Inclusão da seção 13 — Regras de Negócio: RN01 a RN42 do MVP e rastreabilidade com os requisitos | Pedro Araujo |
| 12/10/2026 | 0.22 | Ajusta a seção 13 — Regras de Negócio ao recorte do MVP: revisa RN04, RN20, RN21, RN26, RN27, RN30, RN31 e RN33 e cria a subseção 13.9 com as regras previstas para versões futuras (RN34 e RN43) | Rodrigo Átila |
| 12/10/2026 | 0.23 | Inclusão e organização da seção 10 — Backlog de Produto: backlog geral com RFs e RNFs, priorização MoSCoW e avaliação técnica consolidada, definição do recorte do MVP e incorporação dos fluxogramas completo e do MVP. | Pedro Araujo e Ricardo Lucas |
| 12/10/2026 | 0.24 | Reestruturação do Cronograma e Entregas | Rodrigo Átila |
| 12/10/2026 | 0.25 | Reorganização do Pages | Rodrigo Átila |
| 12/10/2026 | 0.26 | Revisão da seção 9 com checklists de DoR e DoD e remoção das menções a BDD | Rodrigo Átila |
| 12/10/2026 | 0.27 | Inclusão do vídeo da entrega da Unidade 2 | Rodrigo Átila |
| 26/10/2026 | 0.28 | Inclusão de provas da Iteração 6 | Ricardo Lucas |
| 04/11/2026 | 0.29 | Mudanças na amostragem de requisitos | Rodrigo Átila |
| 10/11/2026 | 0.30 | Fechamento da iteração 7 | Ricardo Lucas |
| 14/11/2026 | 0.31 | Ajustes da issue #16: RF38 fora do MVP e RN44 (atendimento por SAC), RN27 (cancelamento até o horário), RN11 (contratações de oferta encerrada), RF23 (origem dos saldos) e dependências entre RFs do MVP | Pedro Araujo |
| 14/11/2026 | 0.32 | Ajustes da issue #17: RNF03 parcial no MVP, RNF16 obrigatório com larguras de referência, RNF10 com perfis da conta única, inventário de dados pessoais (RNF07), expectativas de operação e critérios separados em verificável, pendente e futuro | Pedro Araujo |
| 14/11/2026 | 0.33 | Telefone fora do MVP: cadastro sem telefone e recuperação de senha por e-mail (RF01, RF03, RN03, RN04) | Pedro Araujo |
| 14/11/2026 | 0.34 | Ajustes da issue #15: atendimento dos objetivos e características no MVP, RFs com alcance parcial (RF07, RF09, RF11 e RF44), ligação do problema aos objetivos, origem no levantamento dos RFs do MVP e cobertura da CP5 | Pedro Araujo |
| 16/11/2026 | 0.35 | Ajustes das issues #12, #14, #20, #21 e #23: backend e banco definidos, Yan e Victor fora dos stakeholders ativos, narrativas descritivas dos RFs do MVP no lugar de histórias, fluxogramas no lugar de protótipos, aprovação do recorte na Reunião 5, RF44 na prontidão e telefone fora do DoR do RF01 | Rodrigo Átila |
| 16/11/2026 | 0.36 | RF13, RF14, RF15, RF16, RF18 e RF25 em andamento, com status próprio no catálogo e cronograma separando período encerrado de item concluído; iterações de RF23 e RF07 e jornada do RF44 alinhadas ao catálogo; nota do RNF16 na priorização; RN44 na seção 2.3.1; RNF08 e RNF12 como evolutivos; diagrama de telas no DoR e no DoD; mudanças no recorte posteriores à Reunião 5 | Pedro Araujo |
| 16/11/2026 | 0.37 | Registros de DoR padronizados, com validação do Ciro, para RF01, RF02, RF04, RF10, RF11, RF14, RF16, RF22, RF23 e RF50; RF16 sem o comportamento temporário, já que a compra de créditos foi entregue | Rodrigo Átila |
| 17/11/2026 | 0.38 | Navegação por abas fixas, evidências recolhidas por iteração e registro da validação das telas da Iteração 7 | Rodrigo Átila |
| 29/11/2026 | 0.39 | Validação do MVP (1ª validação em 25/11 e revalidação em 28/11) em nova página das Entregas, com resultado por requisito, decisões a confirmar com o cliente e evidências; status dos RFs e das Iterações 8 e 9 atualizados; inventário de dados pessoais (8.2.1) revisado; registro de testes (9.6) apontando para a validação | Pedro Araujo |
| 29/11/2026 | 0.40 | Regras de negócio declaradas a partir do comportamento implementado e validado: RN45 a RN56, parâmetros numéricos nas regras existentes (RN03, RN04, RN05, RN06, RN15, RN22, RN29, RN33, RN35, RN40 e RN42), valores provisórios marcados para confirmação de Ciro e pausa da carência por denúncia movida para versões futuras (RN40-a) | Pedro Araujo |
| 29/11/2026 | 0.41 | Status dos requisitos passam a seguir o DoD (todos os itens do MVP em andamento até a integração do PR #44), com explicação no catálogo; data de referência nas páginas geradas; histórico da situação na entrega de 17/11 preservado no cronograma; índice das Evidências com as Iterações 8 e 9 atualizadas | Pedro Araujo |
| 29/11/2026 | 0.42 | DoR completo para os 23 RFs do MVP: registros retroativos de RF03, RF05, RF07, RF09, RF13, RF15, RF18, RF25, RF26, RF27, RF28, RF31 e RF44, data de registro nos dez registros anteriores, tabela de prontidão dos RNFs gerada pelo catálogo e prontidão do MVP atualizada, com o registro de 17/11 como histórico | Pedro Araujo |
| 29/11/2026 | 0.43 | Registro de testes (9.6) preenchido para os 34 itens do MVP a partir da revalidação de 28/11 (critério, cenário, resultado, problema, data, versão e ambiente) e nova seção 9.8 com o registro de conclusão (DoD) de cada item, separando verificação da equipe, avaliação do Ciro e aceite; página Validação do MVP passa a usar a mesma fonte (`data/validacao.yaml`) | Pedro Araujo |
| 29/11/2026 | 0.44 | Página inicial, solução proposta e Engenharia de Requisitos separam a visão do produto completo do que a primeira versão entrega: nível declarado (sem verificação), pagamento em ambiente de testes e análise de problemas pela administração; o alcance das CPs fica só na rastreabilidade; revisada a afirmação sobre "múltiplas perspectivas de usuários" | Pedro Araujo |
| 29/11/2026 | 0.45 | Rastreabilidade: RF06 como único requisito de verificação de credenciais (RF08 trata de indicadores); nova seção 8.3.6 com a cadeia de contratação e pagamento, RF16 e RF25 como uma só operação (dependência corrigida no catálogo) e aviso de que vínculo não é resultado; execução da decisão da RN44 no MVP descrita pela RN56 em todas as páginas que a citam | Pedro Araujo |
| 29/11/2026 | 0.46 | Evidências: resultado das Iterações 6 a 9 (o que foi integrado, quando e por quem, o que ficou em andamento e como foi absorvido), revisão interna das telas separada da avaliação do cliente e demonstração a Ciro registrada como pendente; Engenharia de Requisitos: resultados concretos de cada técnica, análise do gateway e proposta de escuta de consumidores e prestadores | Pedro Araujo |
| 29/11/2026 | 0.47 | Versões do fluxo de pagamentos e sua coerência com RF28 e RN35–RN42; ordem de execução da jornada de contratação no backlog, com defeitos ligados aos itens; alcance efetivo do incremento em 17/11 e em 28/11, sandbox × produção e evidência prevista para a hipótese de confiança no MVP; replanejamento do cronograma com o resultado real da Iteração 8, trabalho restante e notas de 17/11 preservadas como histórico | Pedro Araujo |
| 29/11/2026 | 0.48 | Nova página nas Entregas com o atendimento às issues #29 a #43 da avaliação da Unidade 3: o que foi feito em cada uma e o que depende do cliente ou da equipe | Pedro Araujo |
| 29/11/2026 | 0.49 | Responsável e revisor dos DoR retroativos atribuídos pelos papéis da equipe; capacidade estimada por integrante e esforço restante estimado no replanejamento; fluxo de pagamentos redesenhado a partir do comportamento implementado, a apresentar a Ciro | Pedro Araujo |
