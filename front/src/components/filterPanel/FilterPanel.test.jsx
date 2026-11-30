import { screen } from '@testing-library/react';
import { expect, it, vi } from 'vitest';
import FilterPanel from './FilterPanel';
import { defaultFilters } from '../../utils/filterOffers';
import { renderizar } from '../../test/renderizar';

vi.mock('../../utils/useJogosAtivos', () => ({ useJogosAtivos: () => ["Counter-Strike 2"] }));

const painel = (resultCount) => renderizar(
  <FilterPanel filters={defaultFilters} resultCount={resultCount} onChange={() => {}} onApply={() => {}} onClear={() => {}} />,
);

it('conta as ofertas no singular e no plural', () => {
  const { unmount } = painel(1);
  expect(screen.getByText("1 oferta encontrada")).toBeInTheDocument();
  unmount();

  painel(2);
  expect(screen.getByText("2 ofertas encontradas")).toBeInTheDocument();
});

it('o filtro de jogo lista os jogos ativos', () => {
  painel(0);
  expect(screen.getByRole("option", { name: "Counter-Strike 2" })).toBeInTheDocument();
});
