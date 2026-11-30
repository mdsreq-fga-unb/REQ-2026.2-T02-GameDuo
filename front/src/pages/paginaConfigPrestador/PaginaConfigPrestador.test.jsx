import { act, fireEvent, screen } from '@testing-library/react';
import { expect, it, vi } from 'vitest';
import PaginaConfigPrestador from './PaginaConfigPrestador';
import { api } from '../../services/api';
import { useAuth } from '../../context/AuthContext';
import { renderizar } from '../../test/renderizar';

vi.mock('../../services/api', async (original) => ({ ...(await original()), api: vi.fn() }));
vi.mock('../../context/AuthContext', () => ({ useAuth: vi.fn() }));
vi.mock('../../components/mainLayout/MainLayout', () => ({ default: ({ children }) => <>{children}</> }));

it('ativa o prestador com perfil e dados de recebimento', async () => {
  const setUsuario = vi.fn();
  useAuth.mockReturnValue({ usuario: { prestador: false }, setUsuario });
  api.mockImplementation((caminho) => Promise.resolve(caminho === "/jogos" ? { jogos: ["CS2"] } : { message: "Ativado!", usuario: { prestador: true } }));
  renderizar(<PaginaConfigPrestador />);

  fireEvent.click(await screen.findByLabelText("CS2"));
  fireEvent.change(screen.getByLabelText(/Seu nível em CS2/), { target: { value: "Faceit 10" } });
  fireEvent.change(screen.getByLabelText("Apresentação"), { target: { value: "Coach" } });
  ["Coaching", "Individual", "Português"].forEach((opcao) => fireEvent.click(screen.getByLabelText(opcao)));
  fireEvent.change(screen.getByLabelText("Tipo da chave Pix"), { target: { value: "E-mail" } });
  fireEvent.change(screen.getByLabelText("Chave Pix"), { target: { value: "a@b.com" } });
  fireEvent.change(screen.getByLabelText("CPF do titular"), { target: { value: "52998224725" } });
  await act(async () => fireEvent.click(screen.getByRole("button", { name: "Ativar perfil de prestador" })));

  expect(api).toHaveBeenLastCalledWith("/prestador", { method: "POST", body: {
    apresentacao: "Coach", jogos: [{ jogo: "CS2", nivel: "Faceit 10" }], modalidades: ["Coaching"], formatos: ["Individual"], idiomas: ["Português"],
    tipo_chave: "EMAIL", dados: "a@b.com", cpf_titular: "529.982.247-25",
  } });
  expect(setUsuario).toHaveBeenCalledWith({ prestador: true });
});

it('mostra o recebimento mascarado e só troca com a senha', async () => {
  useAuth.mockReturnValue({ usuario: { prestador: true }, setUsuario: vi.fn() });
  const salvo = { cadastrado: true, tipo_chave: "CPF", dados: "***.982.247-**", cpf_titular: "***.982.247-**" };
  api.mockImplementation((caminho, opcoes) => {
    if (caminho === "/jogos") return Promise.resolve({ jogos: ["CS2"] });
    if (caminho === "/prestador/perfil") return Promise.resolve({ perfil: { codigo: "abc", apresentacao: "", jogos: [], modalidades: [], formatos: [], idiomas: [] } });
    if (caminho === "/prestador/recebimento" && opcoes?.method === "PUT") return Promise.resolve({ message: "Dados de recebimento atualizados!" });
    return Promise.resolve(salvo);
  });
  renderizar(<PaginaConfigPrestador />);

  expect(await screen.findByText(/Cadastrado hoje: CPF \*\*\*\.982\.247-\*\* · titular \*\*\*\.982\.247-\*\*/)).toBeInTheDocument();
  expect(screen.getByLabelText("Chave Pix")).toHaveValue("");
  expect(screen.getByLabelText("CPF do titular")).toHaveValue("");

  fireEvent.change(screen.getByLabelText("Tipo da chave Pix"), { target: { value: "E-mail" } });
  fireEvent.change(screen.getByLabelText("Chave Pix"), { target: { value: "novo@b.com" } });
  fireEvent.change(screen.getByLabelText("CPF do titular"), { target: { value: "52998224725" } });
  fireEvent.change(screen.getByLabelText(/^Sua senha/), { target: { value: "minha-senha" } });
  await act(async () => fireEvent.click(screen.getByRole("button", { name: "Salvar dados" })));

  expect(api).toHaveBeenCalledWith("/prestador/recebimento", { method: "PUT", body: {
    tipo_chave: "EMAIL", dados: "novo@b.com", cpf_titular: "529.982.247-25", senha_atual: "minha-senha",
  } });
  expect(await screen.findByText("Dados de recebimento atualizados!")).toBeInTheDocument();
  expect(screen.getByLabelText(/^Sua senha/)).toHaveValue("");
});

// R11 (revisão): salvou a chave e só a releitura falhou → continua a mensagem de sucesso
it('troca salva continua com sucesso mesmo se a releitura falhar', async () => {
  const { ApiError } = await vi.importActual('../../services/api');
  useAuth.mockReturnValue({ usuario: { prestador: true }, setUsuario: vi.fn() });
  let leituras = 0;
  api.mockImplementation((caminho, opcoes) => {
    if (caminho === "/jogos") return Promise.resolve({ jogos: ["CS2"] });
    if (caminho === "/prestador/perfil") return Promise.resolve({ perfil: { codigo: "abc", apresentacao: "", jogos: [], modalidades: [], formatos: [], idiomas: [] } });
    if (caminho === "/prestador/recebimento" && opcoes?.method === "PUT") return Promise.resolve({ message: "Dados de recebimento atualizados!" });
    leituras += 1;
    return leituras === 1
      ? Promise.resolve({ cadastrado: true, tipo_chave: "EMAIL", dados: "a***@b.com", cpf_titular: "***.982.247-**" })
      : Promise.reject(new ApiError(429, "Muitas tentativas. Aguarde um minuto."));
  });
  renderizar(<PaginaConfigPrestador />);

  await screen.findByText(/Cadastrado hoje/);
  fireEvent.change(screen.getByLabelText("Chave Pix"), { target: { value: "novo@b.com" } });
  fireEvent.change(screen.getByLabelText("CPF do titular"), { target: { value: "52998224725" } });
  fireEvent.change(screen.getByLabelText(/^Sua senha/), { target: { value: "minha-senha" } });
  await act(async () => fireEvent.click(screen.getByRole("button", { name: "Salvar dados" })));

  expect(await screen.findByText("Dados de recebimento atualizados!")).toBeInTheDocument();
  expect(screen.queryByText("Muitas tentativas. Aguarde um minuto.")).toBeNull();
  expect(leituras).toBe(2);
});
