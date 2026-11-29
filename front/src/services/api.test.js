import { afterEach, describe, expect, it, vi } from 'vitest';
import { api, lerToken, salvarToken, SESSAO_EXPIRADA } from './api';

const responder = (status, corpo) => vi.stubGlobal('fetch', vi.fn(() => Promise.resolve({
  ok: status >= 200 && status < 300, status, json: () => Promise.resolve(corpo),
})));

describe('api', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
    salvarToken(null);
  });

  it('com token vencido, limpa a sessão, avisa a tela e não mostra "Unauthenticated."', async () => {
    salvarToken("token-velho");
    responder(401, { message: "Unauthenticated." });
    const aviso = vi.fn();
    window.addEventListener(SESSAO_EXPIRADA, aviso);

    await expect(api("/carteira")).rejects.toMatchObject({ status: 401, message: "Sua sessão expirou. Entre de novo para continuar." });
    expect(lerToken()).toBeNull();
    expect(aviso).toHaveBeenCalledTimes(1);
    window.removeEventListener(SESSAO_EXPIRADA, aviso);
  });

  it('login errado mantém a mensagem da API', async () => {
    responder(401, { message: "E-mail ou senha inválidos." });

    await expect(api("/login", { method: "POST", body: {} })).rejects.toMatchObject({ message: "E-mail ou senha inválidos." });
  });
});
