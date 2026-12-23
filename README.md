# Agenda Médica — agendamento online de consultas

Sistema web de agendamento de consultas para médicos e clínicas, com a identidade visual de cada cliente.
Uma única base de código atende vários clientes ("tenants"); cada um tem marca, horários, tipos de
consulta e textos próprios, com dados isolados.

> Regras do projeto para desenvolvedores (e para o Claude): veja [`CLAUDE.md`](CLAUDE.md).

- **Stack:** Laravel 13 (PHP 8.3), Blade, Tailwind CSS v4, Alpine.js, Vite
- **Banco:** MySQL (produção) · SQLite (desenvolvimento e testes)
- **Hospedagem alvo:** HostGator compartilhada (cPanel), sem Node.js e sem processos contínuos

---

## 1. Rodar localmente

### Requisitos

- PHP 8.3 com as extensões `pdo_sqlite`, `pdo_mysql`, `mbstring`, `intl`, `xml`, `curl`, `zip`, `bcmath`
- Composer 2
- Node.js 20 ou mais recente (apenas na sua máquina, para compilar CSS/JS)

### Passo a passo

```bash
git clone https://github.com/GSippli/maripaiva.git
cd maripaiva
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

Abra http://localhost:8000 (página da paciente) e http://localhost:8000/painel (painel).

Usuários de exemplo criados pelo seeder (somente em desenvolvimento):

| E-mail | Senha | Perfil |
|---|---|---|
| `medico@exemplo.test` | `senha-local-123` | Médico(a): acesso total |
| `secretaria@exemplo.test` | `senha-local-123` | Secretária(o): apenas agenda |

E-mails de recuperação de senha vão para `storage/logs/` em desenvolvimento (`MAIL_MAILER=log`).

Para desenvolver com recarga automática do CSS/JS, rode `npm run dev` em outro terminal.

### Testes

```bash
php artisan test
```

Os testes usam SQLite em memória e não precisam de configuração. Eles também rodam automaticamente
no GitHub Actions a cada envio (`.github/workflows/testes.yml`).

### Fontes

As fontes ficam hospedadas no próprio sistema (sem Google Fonts), via pacotes `@fontsource-variable`
compilados pelo Vite. Fontes atuais: **Amarna** (títulos) e **Plus Jakarta Sans** (textos), ambas com
licença SIL Open Font License. Para adicionar outra fonte, veja as instruções em `config/fontes.php`.

---

## 2. Configurar na HostGator (cPanel)

> O passo a passo completo de deploy automático (GitHub Actions) será adicionado na etapa de deploy,
> quando a hospedagem definitiva estiver contratada. Esta seção descreve a configuração do servidor.

### 2.1 Versão do PHP

No cPanel, em **MultiPHP Manager** (ou "Selecionar versão do PHP"), escolha **PHP 8.3** para o
domínio. Confirme que as extensões `pdo_mysql`, `mbstring`, `intl`, `curl`, `zip`, `bcmath` e
`fileinfo` estão ativas.

### 2.2 Pasta do sistema e pasta `public`

O código **não** deve ficar dentro de `public_html`. Estrutura recomendada:

```
/home/USUARIO/
├── apps/maripaiva/          ← código do Laravel (este repositório)
│   └── public/              ← única pasta acessível pela web
└── public_html/             ← site principal (não usado pelo sistema)
```

- **Subdomínio ou domínio adicional:** em cPanel → **Domínios**, ao criar/editar o domínio, defina a
  "Raiz do documento" como `apps/maripaiva/public`.
- **Domínio principal** (cuja raiz é fixa em `public_html`): a alternativa é substituir `public_html`
  por um link simbólico para `apps/maripaiva/public` (via SSH: `mv public_html public_html_antigo && ln -s apps/maripaiva/public public_html`).

### 2.3 Banco de dados MySQL

1. cPanel → **Bancos de dados MySQL**: crie o banco (ex.: `usuario_agenda`).
2. Crie um usuário com senha forte e adicione-o ao banco com **todos os privilégios**.
3. Anote banco, usuário e senha para o `.env`.

### 2.4 Arquivo `.env` de produção

Crie `apps/maripaiva/.env` (pelo Gerenciador de Arquivos ou SSH) a partir do `.env.example` e preencha:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://agenda.seudominio.com.br
APP_KEY=            # gere com: php artisan key:generate

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=usuario_agenda
DB_USERNAME=usuario_agenda
DB_PASSWORD=        # senha criada no passo 2.3
```

Permissões: `.env` com `600`; pastas `storage/` e `bootstrap/cache/` graváveis (`755`).

### 2.5 E-mail (SMTP) — necessário para "Esqueci minha senha"

A recuperação de senha do painel envia um e-mail. Use uma conta de e-mail do próprio domínio:

1. cPanel → **Contas de e-mail** → crie, por exemplo, `nao-responda@seudominio.com.br` com senha forte.
2. Em **Conectar dispositivos** (ou "Configurar cliente de e-mail"), veja o servidor de saída
   (geralmente `mail.seudominio.com.br`) e a porta SSL/TLS (geralmente **465**).
3. Preencha no `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=mail.seudominio.com.br
MAIL_PORT=465
MAIL_USERNAME=nao-responda@seudominio.com.br
MAIL_PASSWORD=      # senha da conta de e-mail
MAIL_FROM_ADDRESS=nao-responda@seudominio.com.br
MAIL_FROM_NAME="${APP_NAME}"
```

4. Teste pelo SSH: `php artisan tinker --execute="Mail::raw('Teste', fn(\$m) => \$m->to('seu@email.com')->subject('Teste SMTP'));"`

Dica: para melhorar a entrega (evitar spam), ative **SPF** e **DKIM** em cPanel → **Entregabilidade de e-mail**.

### 2.6 Cron (agendador)

O sistema não tem processos rodando continuamente. Filas (envio de WhatsApp) e tarefas
(lembretes, limpezas, backup) são executadas pelo agendador do Laravel, acionado pelo cron.

cPanel → **Trabalhos Cron** → adicione:

| Campo | Valor |
|---|---|
| Configuração comum | "Uma vez por minuto" (`* * * * *`) |
| Comando | `cd /home/USUARIO/apps/maripaiva && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1` |

Se a hospedagem não permitir a cada minuto, use **a cada 5 minutos** (`*/5 * * * *`) ou
**a cada 15 minutos** (`*/15 * * * *`). O sistema foi feito para funcionar corretamente com
qualquer uma dessas frequências; apenas as mensagens podem sair alguns minutos mais tarde.

O que o agendador faz a cada execução:

| Tarefa | Frequência real | Observação |
|---|---|---|
| `queue:work --stop-when-empty` | toda execução do cron | Envia as mensagens da fila e termina (máx. 50 s). |
| `whatsapp:lembretes` | a cada ~10 min | Lembretes da véspera; não duplica se rodar várias vezes. |
| `agenda:estender-repeticoes` | 1 vez por dia | Cria as próximas ocorrências dos plantões que se repetem (até `AGENDA_PESSOAL_MESES` meses à frente); não duplica. |
| `auditoria:limpar` | 1 vez por dia | Apaga registros de auditoria mais antigos que `AUDITORIA_RETENCAO_DIAS`. |

Confira o caminho do PHP 8.3 no servidor (`which php` via SSH). Em algumas contas é
`/opt/cpanel/ea-php83/root/usr/bin/php`.

### 2.7 HTTPS

cPanel → **SSL/TLS Status** → execute o **AutoSSL** para o domínio. O sistema força HTTPS em produção.

### 2.8 Implantar um cliente (médico/clínica)

Cada cliente é identificado pelo domínio. Na implantação:

```bash
# Cliente novo (valores padrão de config/tenancy.php)
php artisan tenant:criar "Dra. Fulana de Tal" agenda.fulana.com.br --especialidade="Pediatria"

# Mais um domínio para o mesmo cliente
php artisan tenant:dominio dra-fulana-de-tal www.fulana.com.br --principal

# Usuários do painel (a senha provisória aparece uma única vez)
php artisan usuario:criar dra-fulana-de-tal fulana@email.com --nome="Dra. Fulana" --perfil=medico
php artisan usuario:criar dra-fulana-de-tal recepcao@email.com --nome="Joana" --perfil=secretaria
```

Para a Dra. Marianna Paiva existe um seeder com a identidade visual já configurada. Defina
`IMPLANTACAO_DOMINIO` no `.env` e rode:

```bash
php artisan db:seed --class="Database\Seeders\Clientes\MariannaPaivaSeeder" --force
```

Cada novo domínio também precisa existir no cPanel apontando para a pasta `public/` (passo 2.2).

### 2.9 WhatsApp (API oficial da Meta)

Enquanto `WHATSAPP_DRIVER=log`, nada é enviado de verdade: cada mensagem é registrada em
`storage/logs/whatsapp-AAAA-MM-DD.log` (telefone e link mascarados) e aparece no painel como
"Simulada". Mensagens só são geradas para pacientes que **autorizaram** receber WhatsApp.

Quando mandamos mensagem:

- **Confirmação**: logo após agendar (online ou pelo painel) e após remarcar.
- **Lembrete**: na véspera, a partir das 10:00 (configurável por cliente). Quem agendou no
  mesmo dia para o dia seguinte não recebe lembrete repetido.

Para ativar o envio real:

1. Em [developers.facebook.com](https://developers.facebook.com), crie um app do tipo
   **Business** e adicione o produto **WhatsApp**. Vincule a conta do WhatsApp Business
   e cadastre o número da clínica (ele não pode estar em uso no aplicativo do WhatsApp).
2. Anote o **Phone number ID** do número (WhatsApp → Configuração da API).
3. Gere um **token permanente**: Configurações do negócio → Usuários do sistema → crie um
   usuário de sistema (Admin), atribua o app e gere um token com as permissões
   `whatsapp_business_messaging` e `whatsapp_business_management`.
4. Em **Modelos de mensagem** (WhatsApp Manager), crie dois modelos na categoria
   **Utilidade**, idioma **Português (BR)**, com 6 variáveis nesta ordem:
   `{{1}}` primeiro nome, `{{2}}` médico(a), `{{3}}` data, `{{4}}` hora, `{{5}}` local, `{{6}}` link.

   `confirmacao_consulta`:
   > Olá, {{1}}! Sua consulta com {{2}} está marcada para {{3}}, às {{4}}, em {{5}}. Para ver, cancelar ou remarcar: {{6}}

   `lembrete_consulta`:
   > Olá, {{1}}! Lembrete: sua consulta com {{2}} é amanhã, {{3}}, às {{4}}, em {{5}}. Para cancelar ou remarcar: {{6}}

5. Depois que os modelos forem **aprovados**, no `.env` do servidor:

   ```dotenv
   WHATSAPP_DRIVER=meta
   WHATSAPP_META_TOKEN=token-permanente-aqui
   WHATSAPP_META_PHONE_NUMBER_ID=id-do-numero
   ```

   e rode `php artisan config:cache`.

**Vários clientes:** o token do `.env` pode atender vários números da mesma conta do
WhatsApp Business. O número, o idioma, os nomes dos modelos, o horário do lembrete e os
textos ficam na configuração de cada cliente (`tenants.configuracoes.whatsapp`; padrões
em `config/tenancy.php`). Exemplo para usar outro número em um cliente:

```bash
php artisan tinker --execute='$t = App\Models\Tenant::where("slug", "dra-fulana-de-tal")->first(); $c = $t->configuracoes; $c["whatsapp"]["phone_number_id"] = "123456789"; $t->update(["configuracoes" => $c]);'
```

Se um envio falhar por instabilidade (limite da Meta ou erro 5xx), a fila tenta de novo
até 3 vezes. Erros definitivos (modelo inexistente, número inválido) aparecem no painel,
na página do agendamento, em "Mensagens de WhatsApp".

### 2.10 LGPD no dia a dia

Tudo pelo painel, com perfil **médico(a)**:

| Pedido do paciente | Onde |
|---|---|
| "Quais dados vocês têm sobre mim?" | Pacientes → paciente → **Baixar dados (JSON)** |
| "Corrijam meu nome/telefone" | Pacientes → paciente → **Cadastro** |
| "Não quero mais WhatsApp" | Pacientes → paciente → **Parar de enviar WhatsApp** (o próprio paciente também pode, pelo link da consulta) |
| "Apaguem meus dados" | Pacientes → paciente → **Excluir dados** (anonimiza: apaga nome, telefone, observações e links; cancela consultas futuras; o histórico da agenda fica sem identificação) |

- **Auditoria** (menu Auditoria): quem viu, criou, alterou, cancelou, exportou ou excluiu. Apagada automaticamente após `AUDITORIA_RETENCAO_DIAS`.
- **Termo de privacidade** (Configurações → Termo de privacidade): cada alteração cria uma nova versão; cada aceite guarda a versão lida, data, hora e IP.
- **Usuários** (menu Usuários): criar, desativar, mudar perfil e gerar senha provisória (mostrada uma única vez).

### 2.11 Identidade visual e aplicativo (PWA)

- **Configurações → Identidade visual** (perfil médico(a)): nome, especialidade, registro
  profissional, logo (PNG/JPG/WEBP até 1 MB), 5 cores e 2 fontes. O sistema corrige sozinho o
  contraste dos textos e avisa o que ajustou.
- O logo e os ícones ficam em `storage/app/private/marcas/{id-do-cliente}/` e são servidos pelo
  próprio sistema (não precisa de `php artisan storage:link`). **Inclua essa pasta no backup.**
- **Aplicativo instalável**: cada cliente tem seu manifesto (`/manifest.webmanifest`) com nome,
  cores e ícones próprios. No celular, o paciente abre a página e escolhe
  "Adicionar à tela inicial" (Android: o navegador também oferece "Instalar app").
  Exige HTTPS (passo 2.7).
- O service worker (`public/sw.js`) guarda apenas arquivos estáticos e uma página "sem conexão".
  Páginas com dados (agenda, consultas, painel) nunca ficam guardadas no aparelho.
- Ícones PNG são gerados com a extensão **GD** do PHP (normalmente ativa na HostGator; confira em
  "Selecionar versão do PHP → Extensões"). Sem GD, o aplicativo usa um ícone SVG com as iniciais.

---

### 2.12 Plantões e agenda pessoal

Menu **Plantões** (só para o perfil médico):

- **Plantão, compromisso pessoal ou outro**, avulso ou repetido (toda semana ou a cada 2, 3 ou 4 semanas, em um ou mais dias). Plantão noturno ou de 24h: hora de término menor ou igual à de início = termina no dia seguinte.
- Por padrão o período **bloqueia as consultas** em todos os consultórios (pacientes e secretária não conseguem marcar). Pode ser desmarcado.
- **Repassar a um colega**: marca o dia como repassado (nome e contato), libera o horário para consultas e tira o plantão do calendário do celular. Também dá para anotar quando ela está **cobrindo** o plantão de alguém.
- Alterar um dia só, ou a repetição inteira (vale de hoje em diante; dias mexidos à mão ou repassados ficam como estão). Encerrar a repetição a partir de uma data.
- Ao salvar, o sistema **avisa as consultas já marcadas** naquele horário (não cancela nada sozinho).
- Resumo do mês: quantidade e horas de plantão, repassados e cobrindo colegas.
- A **secretária** vê na agenda apenas "Médica indisponível" e o horário; não vê onde nem o quê.
- **Agenda no celular**: link privado (.ics) para assinar no Google Agenda ou no Calendário do iPhone. Leva plantões, compromissos e consultas **sem nome e sem telefone do paciente** (LGPD). Gerar um link novo invalida o anterior.

Configuração opcional no `.env`: `AGENDA_PESSOAL_MESES` (padrão 6).

## 3. Deploy

_Será documentado na etapa 9 (quando houver acesso à hospedagem definitiva)._

## 4. Backup

_Será documentado em `docs/backup.md` na etapa 9._

## 5. Versão de demonstração (Render, gratuita)

Serve só para mostrar o sistema enquanto a hospedagem definitiva não existe. **Não use com dados reais.**
Arquivos: `Dockerfile`, `docker/iniciar.sh` e `render.yaml` (não são usados na HostGator).

- Ambiente `APP_ENV=demo`: banco SQLite com dados fictícios, recriado a cada início do serviço.
- WhatsApp e e-mail apenas simulados (registro em log).
- Uma faixa no topo avisa que é demonstração; a tela de login mostra os usuários de teste.

Para publicar:

1. Crie uma conta gratuita em render.com e conecte o GitHub.
2. **New → Blueprint**, escolha o repositório `maripaiva` (branch `desenvolvimento`).
3. A senha dos usuários `medico@exemplo.test` e `secretaria@exemplo.test` (`DEMO_SENHA`) é gerada pelo Render:
   veja ou troque em **Environment**, no painel do serviço.
4. Aguarde a construção e abra o endereço `https://….onrender.com`.

O plano gratuito "dorme" após uns 15 minutos sem acesso: a primeira visita depois disso leva cerca de 1 minuto.
Cada novo envio ao branch `desenvolvimento` publica a demonstração de novo (e apaga os dados de teste).

## 6. Cópia para computador (Windows)

Uma cópia completa do app para **testar e mostrar** num computador Windows, sem internet e sem instalar nada.
Os pacientes não conseguem agendar por ela (só existe naquele computador) e nenhum WhatsApp ou e-mail é enviado.

**Como baixar e usar**

1. No GitHub, abra **Releases** → **Cópia para computador (Windows)** e baixe `agenda-marianna-teste-windows.zip`.
2. Clique com o botão direito no arquivo → **Extrair tudo**.
3. Na pasta extraída, dê dois cliques em **Abrir agenda**. Se aparecer "O Windows protegeu o computador",
   clique em **Mais informações** → **Executar assim mesmo**.
4. A primeira abertura leva até um minuto. A agenda abre numa janela própria (Microsoft Edge em modo aplicativo),
   e a tela de entrada mostra os usuários de teste e a senha.
5. Para encerrar, feche a janela da agenda e a janela preta.

Outros atalhos na pasta: **Criar atalho na area de trabalho** e **Recomecar com dados de exemplo**.
Instruções para quem vai usar: `LEIA-ME.txt` dentro do pacote.

**Como funciona**

- O workflow `.github/workflows/computador-windows.yml` roda a cada envio ao branch `desenvolvimento`
  (ou manualmente em Actions). Ele monta o app sem dependências de desenvolvimento, o CSS/JS já compilado
  e o PHP 8.3 portátil oficial (windows.php.net), testa o pacote num Windows (preparação, página do paciente,
  login e painel) e publica o `.zip` na release `computador-windows`, substituindo a anterior.
- Arquivos da cópia em `computador/windows/`: `Abrir agenda.bat` (sobe o servidor embutido do PHP em
  `127.0.0.1:8765`), `preparar.php` (primeira vez: `.env`, chave, senha de teste aleatória, banco SQLite com
  dados de exemplo), `ambiente.env` (modo `demo`, domínio `127.0.0.1`, sem segredos) e o gerador do ícone.
- A senha de teste e a chave são geradas no próprio computador na primeira abertura; nada disso fica no repositório.
- Uma versão nova é uma pasta nova: os dados de teste da cópia antiga não passam para ela.
