# CLAUDE.md — Regras do projeto

Sistema web de agendamento de consultas médicas, vendido como serviço (implantação + mensalidade).
Primeiro cliente: Dra. Marianna Paiva (Clínica Médica, Niterói e Rio de Janeiro/RJ).
A mesma base atende vários médicos/clínicas (multi-cliente). Leia este arquivo inteiro antes de mudar qualquer coisa.

## Idioma

- **Tudo em português do Brasil**: textos da interface, mensagens, comentários, documentação, mensagens de commit.
- Nomes de classes, métodos e tabelas novas em português quando forem conceitos do negócio
  (`Agendamento`, `TipoConsulta`, `bloqueios`). Nomes técnicos do Laravel continuam como são (`User`, `jobs`, `sessions`).

## Stack

- Laravel 13 + PHP 8.3 (alvo mínimo da hospedagem). Não usar recursos de PHP 8.4+.
- Blade + Tailwind CSS v4 + Alpine.js, compilados pelo Vite **antes** do deploy.
- Banco: MySQL em produção; SQLite em desenvolvimento e testes.
- Testes: PHPUnit (`php artisan test`). Toda etapa termina com testes passando.
- Fuso: `America/Sao_Paulo` na exibição; datas gravadas em UTC no banco.

## Restrições da hospedagem (HostGator compartilhada / cPanel)

- **Não há Node.js no servidor.** Os assets (`public/build`) são gerados no GitHub Actions ou localmente e enviados prontos.
- **Não há processos contínuos** (nada de `queue:work` permanente, Horizon, Reverb, websockets, Octane).
- Filas: driver `database`. Processadas pelo agendador (`schedule:run`), com `--stop-when-empty`.
- Agendador acionado pelo cron do cPanel. **O cron pode rodar a cada 1, 5 ou 15 minutos**:
  nenhuma tarefa pode depender de rodar exatamente a cada minuto. Tarefas agendadas devem ser
  idempotentes e trabalhar por "janela" (ex.: "lembretes de consultas de amanhã ainda não enviados"),
  nunca por "o que aconteceu no último minuto".
- O domínio aponta para a pasta `public/` do Laravel. Nada sensível dentro de `public/`.
- Sem Redis, sem Memcached: cache, sessão e fila usam `database` (ou `file`).
- Pacotes PHP precisam funcionar sem extensões incomuns e sem binários extras no servidor.

## Multi-cliente (tenant) — regra de ouro

**Nada que seja de um médico fica fixo no código.** Nome, logo, cores, fontes, endereços, locais,
horários, tipos de consulta, durações, textos, termo de privacidade e mensagens de WhatsApp
ficam no banco (tabela `tenants` e tabelas relacionadas) ou em `config/` com valores padrão genéricos.

- Cada médico/clínica é um tenant. O tenant atual é identificado pelo domínio (`tenant_domains`).
- Toda tabela de dados do cliente tem `tenant_id` e usa o trait `BelongsToTenant` (filtro global automático).
- **Nunca** consultar dados de cliente sem o filtro de tenant. Se precisar desligar o filtro
  (comandos administrativos), faça de forma explícita e comentada.
- Todo recurso novo precisa de teste que prove o isolamento entre dois tenants.
- O tema visual (cores, fontes, logo) é gerado a partir da configuração do tenant como variáveis CSS;
  o Tailwind usa essas variáveis. Não colocar cores da Dra. Marianna em classes ou CSS.
- Dados específicos da Dra. Marianna só podem aparecer em seeders/comandos de implantação.

## Interface

- Público principal: pacientes de todas as idades, no celular. Fonte grande (mín. 18px no fluxo do
  paciente), botões grandes (mín. 48px de altura), um passo por tela, linguagem simples.
- Contraste mínimo WCAG AA. Cores claras da marca só em fundos e detalhes, nunca em texto.
- Fontes hospedadas no próprio servidor (sem Google Fonts nem CDNs externos).

## LGPD e segurança

- Coletar o mínimo: do paciente, apenas nome e telefone (WhatsApp).
- Um telefone pode ter vários pacientes (ex.: mãe que agenda para o filho).
- Telas públicas nunca mostram dados completos: nome parcial ("Maria S.", `Paciente::nomeParcial()`)
  e telefone mascarado (`Telefone::mascarar()`). Links de gestão usam token de 48 caracteres; no banco só o hash.
- Registrar aceite do termo de privacidade (versão, data/hora, IP), incluindo consentimento
  explícito para receber confirmação e lembrete pelo WhatsApp.
- Auditoria: registrar quem visualizou/criou/alterou/cancelou/exportou/excluiu agendamentos e pacientes.
  Limpeza automática de registros antigos (padrão 2 anos, configurável).
- Exportação e exclusão (anonimização) dos dados de um paciente.
- HTTPS obrigatório, limite de tentativas no login e nos formulários públicos, senhas com hash.
- **Segredos só no `.env`.** O `.env.example` fica sem valores de senhas/chaves. Nunca commitar `.env`.
- Não registrar dados pessoais em logs de aplicação além do necessário.

## WhatsApp

- Apenas a API oficial (Meta WhatsApp Cloud API). **Proibido** usar bibliotecas não oficiais.
- Serviço com interface única e drivers: `log` (simulado, padrão) e `meta`.
- Envio sempre pela fila. Só enviar para quem consentiu.
- Cada mensagem é registrada em `notificacoes`, única por (agendamento, tipo, horário da consulta):
  rodar a tarefa de novo nunca duplica. No envio tudo é conferido outra vez (cancelada, remarcada, consentimento).
- Jobs rodam sem requisição (sem domínio): sempre recebem o `tenant_id` e usam `TenantAtual::executarComo()`.

## Agenda pessoal (plantões e compromissos)

- Tabelas `compromisso_series` (regra de repetição) e `compromissos` (cada ocorrência). Nada de paciente aqui.
- Repetições viram ocorrências reais até `agenda_pessoal.meses_gerados` meses; a tarefa diária
  `agenda:estender-repeticoes` completa o horizonte (idempotente: única por série e dia).
- Ocorrência alterada à mão fica `editado = true`; removida de série fica com `cancelado_em` (não volta).
  Alterar a série só refaz as futuras não mexidas e não repassadas.
- Compromisso que `bloqueia_agenda`, não repassado e não cancelado ocupa o horário em **todos** os locais
  (`Compromisso::bloqueando()`, usado pela `CalculadoraHorarios`).
- Só a própria médica vê e altera os seus (gate `agenda-pessoal` + `user_id`). A secretária vê só "Médica indisponível".
- Calendário do celular (.ics): token de 48 caracteres (hash + cifrado em `users`). Consultas vão **sem nome e telefone**.

## Cópia para computador (Windows)

- Só para teste e demonstração (APP_ENV=demo, dados fictícios). Arquivos em `computador/windows/`;
  montada, testada num Windows e publicada em Releases pelo workflow `computador-windows.yml`.
- Links enviados para fora usam `Tenant::urlBase()` (https do domínio; o APP_URL quando ele aponta para o
  próprio domínio, como `http://127.0.0.1:8765`). Não montar `'https://'.$dominio` à mão.
- Arquivos `.bat`/`.ps1`/`.txt` dessa pasta ficam com fim de linha CRLF (`.gitattributes`).

## Fora do escopo (não implementar sem pedido explícito)

- Prontuário eletrônico, receitas, qualquer dado clínico
- Pagamentos
- Teleconsulta

## Forma de trabalhar

- Etapas pequenas, cada uma com testes automatizados e um commit.
- Desenvolvimento no branch `desenvolvimento`; `main` recebe apenas o que foi aprovado (e dispara o deploy).
- Antes de commitar: `php artisan test` e `npm run build` precisam passar.
- Ao adicionar configuração nova de ambiente, documente no `.env.example` (sem valor secreto) e no README.
