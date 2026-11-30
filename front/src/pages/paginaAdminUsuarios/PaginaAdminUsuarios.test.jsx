import { fireEvent, screen } from '@testing-library/react';
import { expect, it, vi } from 'vitest';
import PaginaAdminUsuarios from './PaginaAdminUsuarios';
import { api } from '../../services/api';
import { renderizar } from '../../test/renderizar';

vi.mock('../../services/api', async (original) => ({ ...(await original()), api: vi.fn() }));
vi.mock('../../components/mainLayout/MainLayout', () => ({ default: ({ children }) => <>{children}</> }));

// achado 35: a lista mostra o e-mail mascarado e abre o detalhe pela referência opaca
it('abre o detalhe pela referência, sem e-mail na URL', async () => {
  api.mockResolvedValue({
    itens: [{ ref: "ref-opaca_1", email_mascarado: "fu***@gmail.com", nickname: "fulano", presta_servico: true }],
    total: 1, pagina: 1, por_pagina: 10, ultima_pagina: 1,
  });
  renderizar(<PaginaAdminUsuarios />, { rota: "/admin/usuarios", caminho: "/admin/usuarios" });

  expect(await screen.findByText("fu***@gmail.com")).toBeInTheDocument();
  fireEvent.click(screen.getByRole("button", { name: "Ver Detalhes" }));

  expect(screen.getByTestId("destino")).toHaveTextContent("/admin/usuarios/ref-opaca_1|");
  expect(screen.getByTestId("destino")).not.toHaveTextContent("@");
});
