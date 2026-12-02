# Cotativa Overture Worker

Worker público e isolado usado pelo Prospector da Cotativa para consultas no dataset aberto **Overture Places**.

## O que existe neste repositório

- `scripts/prospector_overture.py`: consulta empresas no Overture Places por segmento, coordenadas e raio.
- `.github/workflows/prospector-overture.yml`: executa a consulta sob demanda e publica o resultado como artifact temporário.

## Segurança

Este repositório **não contém** código do painel administrativo da Cotativa, banco de dados, dados de clientes, leads, tokens, chaves, senhas ou outras credenciais.

O painel privado apenas dispara o workflow com os parâmetros necessários para a busca e recupera o artifact gerado.

## Artifacts

Os resultados são temporários e usam retenção de **1 dia**.

## Versao Overture (automatica)

A cada busca, `scripts/overture_release.py` consulta o `latest` do catalogo oficial
`https://stac.overturemaps.org/catalog.json`. Nao depende mais de um release fixo
que expire no bucket publico. O parametro `release` do `workflow_dispatch` e
mantido apenas para compatibilidade com chamadas antigas do painel; mesmo que
ele envie `2026-09-23.1`, o worker usa o `latest` atual.

Se o STAC nao responder ou retornar um valor invalido, o worker falha de forma
explicita sem tentar pesquisar em uma versao que pode ter expirado.

O artifact JSON continua informando o release realmente utilizado no campo
`release` (e em `results[].overture_release`). Consulte os logs para saber se
uma versao legada foi substituida. Os testes locais, sem rede, podem ser
executados por `python -m unittest discover -s tests -p 'test_overture_release.py' -v`.
