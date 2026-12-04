# Prospector Cotativa — Regras comerciais públicas (isoladas)

Este diretório contém **duas funções determinísticas originalmente presentes no Cotativa Admin privado**, para validação de lógica de nicho e priorização antes do consumo de créditos profissionais.

## Escopo publicado

- `admin/app/prospector_niche_relevance.php`: pertinência de empresas por nicho e veto a contradições como refrigeração classificada como aquecimento.
- `admin/app/prospector_agents/priority.php`: ranqueamento **local, gratuito** antes de consulta externa e prioridade para validações externas já em andamento.
- `admin/app/prospector_agents/qualifier.php`: encaminhamento das descobertas do Caçador para a fila da Peneira sem gerar contato SMTP.
- `tests/public_niche_priority_smoke.php`: exclusivamente empresas e e-mails **fictícios**; não acessa SMTP, banco de dados, APIs externas, credenciais ou leads reais.
- `tests/public_hunter_handoff_smoke.php`: verifica que todos os resultados do Caçador chegam à Peneira mesmo quando falta e-mail; não cria campanha, CRM nem mensagem.
- `.github/workflows/prospector-niche-public-qa.yml`: validação PHP 8.3 e 8.5 em runners públicos.

## Proveniência e sincronização

Importado do commit privado `4b983defdbbea5e11d6fbbfbecd9af9be15bd094` em 2026-12-04.

Blobs SHA esperados (idênticos entre privado e público no momento da cópia):

- `admin/app/prospector_niche_relevance.php`: `5c63dd51db28d03814ffd59c67895fc602cc13d3`
- `admin/app/prospector_agents/priority.php`: `def6ded6c64f3b66bfb4adb6fd1e78951b5a9958`
- `admin/app/prospector_agents/qualifier.php`: `0c91af97853ffa8d6b357abf225f8cf292899ec0`

**O Admin da HostGator continua executando sua cópia privada.** Estes testes públicos validam o snapshot publicado, **não** comprovam automaticamente a mesma versão em produção. Em cada alteração dessas duas regras no Cotativa Admin, sincronizar os arquivos e verificar os Git blob SHAs antes de confiar no CI público.

## Limites

Nenhum `workflow_dispatch` público aqui recebe API key, token, endereço pessoal ou carga comercial. As regras de priorização **não** autorizam disparo; verificações SMTP e Guardião são independentes no Admin. Os casos sintéticos não são contatos reais.

O GitHub Actions público é usado exclusivamente para **desenvolvimento e testes**. Não executar prospecção, envio de marketing ou renderização comercial contínua como serviço de produção no runner público.
