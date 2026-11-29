<?php

// Regras de negócio com números. Os valores marcados como provisórios aguardam decisão do cliente.
return [

    // agenda e telas usam o horário de Brasília; o banco guarda tudo em UTC
    'fuso' => 'America/Sao_Paulo',

    // quantos dias à frente o consumidor consegue ver e contratar (RF15)
    'agenda_dias' => 14,

    // RN29: prazo para registrar o resultado, contado do término previsto da sessão (provisório)
    'prazo_resultado_horas' => 48,

    // RN33: parte do prestador, em %; o restante é da plataforma
    'percentual_prestador' => 70,

    // RN40: carência para saque, contada da conclusão da contratação (provisório)
    'carencia_dias' => 30,

    // RN42: valor mínimo de saque em reais (provisório)
    'saque_minimo' => (float) env('SAQUE_MINIMO', 20),

    // RN04: validade do código de recuperação, em minutos
    'recuperacao_minutos' => 30,
    'recuperacao_tentativas' => 5,

    // RN31: canal para detalhar problemas da sessão
    'email_sac' => env('EMAIL_SAC') ?: 'sac@gameduo.example',

    // conta de administração criada pelo AdminSeeder. Lida daqui (e não com env() no seeder)
    // para funcionar com config:cache em produção (B18)
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'senha' => env('ADMIN_PASSWORD'),
        'nome' => env('ADMIN_NOME') ?: 'Administrador',
        'nickname' => env('ADMIN_NICKNAME') ?: 'Admin',
        // S1: promover uma conta comum que já existe exige pedido explícito
        'promover' => (bool) env('ADMIN_PROMOVER', false),
    ],

    // quem recebe os alertas de dinheiro parado ou divergente (B04, B05, B09)
    'email_alertas' => env('EMAIL_ALERTAS') ?: (env('EMAIL_SAC') ?: 'sac@gameduo.example'),

];
