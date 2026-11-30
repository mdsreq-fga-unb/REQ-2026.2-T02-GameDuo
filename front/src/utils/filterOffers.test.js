import { describe, expect, it } from 'vitest';
import { ALL, defaultFilters, filterOffers, priceRangeOptions } from './filterOffers';

// RF09 / T1: filtro do catálogo por modalidade, jogo e faixa de preço
const ofertas = [75, 76, 100, 101].flatMap((price, i) => [
  { id: `c${i}`, modality: "Coaching", game: "Counter-Strike 2", price },
  { id: `d${i}`, modality: "Duo", game: "Valorant", price },
]);
const ids = (filtros) => filterOffers(ofertas, { ...defaultFilters, ...filtros }).map((o) => o.id);

describe('filterOffers', () => {
  it('sem filtro mostra tudo', () => {
    expect(ids({})).toHaveLength(8);
  });

  it('respeita os limites das faixas de preço (75/76 e 100/101)', () => {
    expect(priceRangeOptions).toEqual([ALL, "Até 75", "76 a 100", "Acima de 100"]);
    expect(ids({ price: "Até 75" })).toEqual(["c0", "d0"]);
    expect(ids({ price: "76 a 100" })).toEqual(["c1", "d1", "c2", "d2"]);
    expect(ids({ price: "Acima de 100" })).toEqual(["c3", "d3"]);
  });

  it('combina modalidade, jogo e preço', () => {
    expect(ids({ modality: "Duo" })).toEqual(["d0", "d1", "d2", "d3"]);
    expect(ids({ modality: "Coaching", game: "Counter-Strike 2", price: "Acima de 100" })).toEqual(["c3"]);
    expect(ids({ modality: "Coaching", game: "Valorant" })).toEqual([]);
  });
});
