# HotelPetMix — memória do projeto

Atualização em 16/12/2026 · Documento de continuidade para quem for trabalhar no projeto.

**Regra do proprietário — Contratar abre o fluxo no próprio site.** Nunca encaminhar a venda da plataforma para o WhatsApp. O WhatsApp cadastrado pelo estabelecimento continua sendo um contato opcional para tutores.

A contratação local com pagamento demo foi verificada por HTTP até o login no hotel criado. A validação visual pelo proprietário continua pendente. A seção 7 descreve as decisões da implementação e o roteiro de aceite. A cobrança real pelo **Asaas** (Pix e cartão, homologação e produção) foi implementada em 16/12/2026 e ainda não foi testada com chave de sandbox. Publicação e DNS ainda não foram configurados.

## 1. Produto e decisões do proprietário

O HotelPetMix é um SaaS da MultiMix Store para hotéis e creches de animais. O primeiro objetivo é administrar o negócio do estabelecimento. O mesmo produto oferece presença digital e reservas pelo site. A marca anterior era PetMix. Usar **HotelPetMix** na interface e `hotelpetmix` em nomes técnicos.

- Domínio planejado `hotelpetmix.com.br`. Exemplo de cliente, Pet Fundo de Quintal, com endereço `petfundodequintal.hotelpetmix.com.br` e painel em `/admin`.
- Um plano completo, código `completo`, por **R$ 29,90 ao mês**. As sugestões antigas de três planos não são a oferta atual. A fonte do preço para a contratação deve ser o plano ativo no banco central.
- Uma aplicação PHP compartilhada. **Um banco MySQL, um usuário MySQL e uma área de arquivos por hotel.** Não copiar o projeto para cada cliente nem misturar os dados operacionais em tabelas globais.
- Interface em português do Brasil, responsiva, moderna e acolhedora. Identidade própria em azul-petróleo e laranja, logo aprovada com cachorro e casinha. Cada hotel pode usar a própria marca no site.
- Há três relações comerciais distintas. A MultiMix Store vende a assinatura ao hotel. O hotel vende hospedagem ao tutor. O tutor cadastra os pets e solicita reservas. O pagamento do checkout, demo ou Asaas, é **da assinatura da plataforma**. Não cobrar o tutor nessa etapa.
- **Pagamento da assinatura pelo Asaas, com Pix e cartão de crédito no próprio site.** Dois modos, homologação (sandbox) e produção, com chaves separadas. O proprietário escolhe o modo no painel da central. **O sistema começa em homologação.**

## 2. Onde trabalhar e como retomar

| Item | Referência |
|---|---|
| Raiz correta no Windows | `C:\xampp\htdocs\hotelpetmix` |
| GitHub | [erikpsilva/hotelpetmix](https://github.com/erikpsilva/hotelpetmix), público, branch `main` |
| Base inicial | `C:\xampp\htdocs\project_php_start`, já copiada e adaptada |
| Ambiente dedicado | `C:\xampp\hotelpetmix-runtime`, fora do diretório público |
| Inicialização local | `C:\xampp\hotelpetmix-runtime\iniciar.cmd` |
| PHP | Mínimo 8.3 no ponto de entrada. Ambiente local configurado com PHP 8.4.28 |
| MySQL | MariaDB do XAMPP em `127.0.0.1:3306`, PDO, InnoDB, `utf8mb4` |
| Servidor local | PHP embutido na porta 8764, com roteador próprio |
| Frontend | HTML renderizado em PHP, CSS, JS, Font Awesome, LESS e Gulp no template, jQuery em telas antigas |

O terminal pode abrir em `multimixstore` ou `fa_linhadotempo`. Mude para a raiz acima. Não aplicar as instruções Laravel de outro projeto. Este repositório usa PHP sem Laravel e sem React. Não alterar o template original ou o site da loja por engano.

```powershell
Set-Location C:\xampp\htdocs\hotelpetmix
git status -sb
git log -1 --oneline
```

O commit `ced61c9` contém a área do tutor, a central e a memória anterior. Conferir o Git local e remoto antes de continuar. Preservar alterações locais e não publicar, enviar ao GitHub ou implantar em produção sem solicitação.

O proprietário informou que fará os testes. Não executar baterias de testes ou criar dados de teste por rotina enquanto essa orientação estiver em vigor. Registrar honestamente o que foi implementado, o que foi verificado e o que falta validar. Nunca cadastrar credenciais de demonstração ou colocar dados reais de clientes no repositório.

### Ambiente local

- Iniciar MySQL pelo painel do XAMPP antes de executar iniciar.cmd. Usar o servidor padrão do phpMyAdmin para a central, o modelo, o demo e os bancos hpm de novos hotéis. O MySQL 3307 e database/runtime/my.ini são legados.
- O iniciador usa `php\php.exe` e `router.php` do diretório de runtime. Há cópias de referência em `database/runtime/`. Alterar apenas a cópia do Git não atualiza o runtime instalado. O iniciador e o roteador devem apontar para `htdocs\hotelpetmix`.
- Os binários, os dados do MySQL, as senhas e os uploads não estão no Git. Em uma máquina nova, preparar o runtime e as credenciais antes de iniciar. Os scripts de referência não são um instalador completo.
- As configurações centrais aceitam `HOTELPETMIX_DB_HOST`, `HOTELPETMIX_DB_PORT`, `HOTELPETMIX_DB_USER` e `HOTELPETMIX_DB_PASSWORD`. O fallback local usa `hotelpetmix-runtime/secrets/app-password`. A rotina administrativa CLI usa `secrets/xampp.cnf`. Nunca imprimir, copiar para a área pública ou versionar o conteúdo desses arquivos.
- `npm run dev` usa Gulp e BrowserSync com proxy `localhost/hotelpetmix`. Não equivale ao servidor dedicado em 8764. A home comercial carrega `styles/style.min.css` compilado de `styles/style.min.less`, que importa `pages/inicio/home.less`. As telas novas carregam CSS/JS próprios diretamente. Não há script `npm run build` neste projeto.
- Formatar moeda em pt-BR, valores monetários em DECIMAL no MySQL e centavos nos cálculos sensíveis. Usar datas `Y-m-d` internamente. O fuso padrão é `America/Sao_Paulo` e o site resolve o fuso do hotel.

### Instalação inicial em outra máquina

Com o MySQL do XAMPP ativo, executar `php database/migrate.php` na raiz do projeto. O [README](README.md) detalha os pré-requisitos e as variáveis de instalação. A migração 001 aplica `schema.sql`, reutiliza `instalarEstrutura()` de `provisionar.php` e chama `instalarDemo()` de `demo.php`. Cria três bancos, as contas técnicas e os arquivos de credenciais fora de htdocs. Não versionar esses arquivos. A etapa 002 opcional cria o primeiro administrador da central. Executar `database/admin.ps1` conforme o README para fornecer os dados localmente. Nunca versionar a senha, o hash ou o CPF.

A etapa 003 torna o CPF opcional para o administrador geral cadastrado via CLI e adiciona `planos.pagamento_demo` à central. O cadastro web e os dados de contratantes e tutores continuam exigindo CPF.

A reexecução confere uma instalação completa sem inserir a demonstração novamente. Se encontrar instalação parcial, interrompe para revisão. Mudanças futuras em tabelas existentes exigem migrações incrementais próprias. Validamos a instalação limpa, a reexecução, o bloqueio de instalação parcial e o teste de dois hotéis em MariaDB isolado.

### Migração local concluída em 16/12/2026

O HotelPetMix passou do MySQL 8.4 dedicado para o MariaDB 10.4.32 do XAMPP, junto aos outros projetos. A instância da porta 3307 foi desligada. Os dados originais e o backup ficaram fora do repositório. A cópia antiga não recebe novas gravações.

| Banco no [phpMyAdmin local](http://localhost/phpmyadmin/) | Uso | Tabelas na migração |
| --- | --- | --- |
| [hotelpetmix](http://localhost/phpmyadmin/index.php?route=/database/structure&db=hotelpetmix) | Central, contratos, assinaturas e pagamentos | 8 |
| `hotelpetmix_modelo` | Referência da estrutura de um hotel | 14 |
| `hpmdemo` | Demonstração | 14 |

- A central não tinha hotéis contratados na migração. Cada nova ativação cria um banco `hpm` seguido de 32 caracteres hexadecimais no servidor padrão. Para identificar o hotel, consultar `hoteis.subdominio` e `hoteis.chave_banco` na central.
- O administrador local do phpMyAdmin pode editar os bancos atuais e futuros pela conexão padrão. As contas da aplicação continuam separadas por hotel. O processo CLI usa a conta `hpm_ativador` para criar bancos e usuários. Manter as credenciais administrativas fora da aplicação web.
- O iniciador verifica a conexão antes de abrir a fila e o servidor PHP. Se mudar de porta, revisar também o DSN da demo em `config/hotel.php`, as duas conexões de `database/provisionar.php`, o arquivo local `xampp.cnf` e o iniciador. Reiniciar a fila após alterações no código do processo.
- A validação de subdomínio usa `REGEXP` com coluna `ascii_bin`. Os testes reconhecem os códigos de violação de `CHECK` do MariaDB (4025) e do MySQL (3819).

**Reparo do XAMPP.** A tabela compartilhada `mysql.db` estava corrompida. Duas entradas ilegíveis não foram recuperadas. Após a reconstrução e o reinício, as permissões efetivas das contas dos demais projetos conferiam com o levantamento anterior. Esse reparo foi específico desta máquina e não faz parte da instalação.

**Verificação realizada.** A comparação com a origem confirmou os dados de 36 tabelas e os nomes de 14 gatilhos. Após reiniciar o MariaDB, `database/testar.php` criou e removeu dois hotéis temporários e validou pagamento, isolamento, titularidade, vagas, saída e cancelamento. A demo e a página de contratação responderam, e a central abriu no phpMyAdmin. O roteiro completo de contratação pelo navegador continua na seção 7.

## 3. Mapa de navegação e código

| Área | Entrada local | Arquivos principais |
|---|---|---|
| Site comercial | [Home](http://127.0.0.1:8764/) | `pages/inicio/index.php`, `home.less`, `home.js` |
| Central da MultiMix Store | [Central](http://127.0.0.1:8764/admin/central) | `admin/pages/central/` com `index.php`, `actions.php`, `views.php`, `dialogs.php`, `central.js` e `central.css` |
| Site do hotel fictício Quintal Feliz | [Site](http://127.0.0.1:8764/demo) · [Agenda](http://127.0.0.1:8764/demo#agenda) | `pages/hotel/index.php`, `site.css`, `calendar.js` |
| Painel do hotel fictício | [Painel](http://127.0.0.1:8764/admin/demo) | `admin/pages/hotel/index.php`, `save.php`, `panel.js` e `panel.css` |
| Área do tutor | [Tutor](http://127.0.0.1:8764/demo/tutor) | `pages/tutor/index.php`, `actions.php`, `pet.php`, `tutor.js` e `tutor.css` |
| Contratação e pagamento | [Contratar](http://127.0.0.1:8764/contratar) | `pages/contratar/`, `config/asaas.php` (API e credenciais), `config/asaas_contratacao.php` (pedido, Pix, cartão, conclusão) |
| Webhook do Asaas | `POST /asaas/webhook` (só no domínio central) | `pages/asaas/index.php` |

- `index.php` é o roteador principal. `.htaccess` atende Apache. No servidor PHP local, o roteador externo define `$_GET['url']`. Arquivos de configuração e bancos não devem ser servidos publicamente.
- `config/database.php` resolve o host, a conexão e o contexto administrativo. `config/hotel.php` carrega o site, horários, espécies, serviços, fotos, sessão e mídia do hotel. `config/availability.php` concentra consulta e reserva pública. `config/forms.php` reúne validação básica e upload. `config/api_security.php` é usado nos serviços administrativos antigos.
- A raiz do domínio, `www` e `admin` são centrais. `admin.hotelpetmix.com.br` está previsto para a administração geral. No domínio central, `/admin`, `/admin/login`, `/admin/inicio` e `/admin/central` chegam à central. Em um subdomínio de hotel, `/` é o site, `/tutor` é a área do tutor, `/admin` abre login e `/admin/inicio` abre o painel autenticado.
- A demonstração usa `hpmdemo`, dados fictícios e rotas especiais só no servidor local em loopback. `/admin/demo` permite edição sem login. Nunca reutilizar esse acesso para hotéis contratados ou expor a demonstração administrativa em produção.
- A home comercial tem preço, benefícios, FAQ e uma agenda ilustrativa com números fixos. Todos os botões de contratação levam a [Contratar](http://127.0.0.1:8764/contratar). A agenda do site do estabelecimento consulta dados reais do banco correspondente.
- Logo e imagens em `images/logo.png`, `admin/images/logo.png`, `images/hospedes.png` e `images/quintal.png`.

### Máscaras e validações compartilhadas

- `scripts/campos.js` aplica máscaras de CPF, CNPJ, telefone, WhatsApp e CEP. Em formulários dinâmicos, chamar `window.HotelPetMixCampos?.preparar(form)` depois de preencher os campos.
- `scripts/senha.js` coloca o olhinho de mostrar e ocultar em todos os campos `type="password"`, inclusive nos formulários dinâmicos. Uma tela nova com senha só precisa carregar o script e o Font Awesome.
- `scripts/modal.js` fecha os `<dialog>` da central e do painel do hotel ao clicar fora ou apertar Esc. Se algo foi preenchido, pergunta antes de descartar. O botão Voltar fecha direto.
- Não usar `alert`, `confirm` nem `prompt` do navegador. O `scripts/modal.js` traz a modal de aviso do projeto: `HotelPetMixModal.avisar(titulo, texto)` e `await HotelPetMixModal.confirmar(titulo, texto, acao)`. Em formulário comum, basta pôr `data-confirmar`, `data-texto` e `data-acao` no botão de enviar ou no `<form>`. Uma tela nova só precisa carregar o script.
- Até 900 px, as listas do painel do hotel e da central viram cartões (fim de `panel.css`). O rótulo de cada campo vem de `data-label`, preenchido por `table()` em `panel.js` e por `central.js`. Coluna de botões usa rótulo vazio. Campos têm letra de 16 px no celular para o iPhone não dar zoom. Até 600 px, o menu das Configurações da central vira uma lista de escolha (`.pref-select`).
- `config/documentos.php` concentra funções PHP para normalizar os dígitos, validar CPF e CNPJ numéricos, verificar telefone brasileiro com DDD e conferir o comprimento do WhatsApp com DDI (12 a 15 dígitos). Manter a validação do servidor mesmo quando houver máscara no navegador.
- Conferir essas regras ao alterar os cadastros da central, do painel do hotel, dos tutores, da contratação ou dos serviços administrativos de usuários. A exceção de CPF vazio da etapa 003 é exclusiva do primeiro administrador geral via CLI.

## 4. Regras da plataforma e da central

### Dados centrais

O banco `hotelpetmix` guarda a operação da plataforma. Definição em `database/schema.sql`. O arquivo `database/central.sql` é uma atualização para bases antigas, com ALTER TABLE que não deve ser reaplicado cegamente.

| Tabela | Função |
|---|---|
| `admin_usuarios` | Equipe da central, separada dos usuários dos hotéis |
| `hoteis` | Nome, subdomínio único, responsável, e-mail, documento, telefone, estado, chave do banco, criação e ativação |
| `planos` | Código, nome, mensalidade e disponibilidade comercial |
| `assinaturas` | Hotel, plano, valor contratado, estado, início, próximo vencimento, fim e referência externa |
| `pagamentos` | Assinatura, provedor, referência, valor, vencimento em `competencia`, confirmação e estorno |
| `eventos_pagamento` | Deduplica eventos externos por provedor e identificador. Usado pelo simulado e pelo Asaas |
| `contratacoes` | Pedido do checkout. Com Asaas, guarda forma (`pix`/`cartao`), `asaas_ambiente`, cliente, assinatura e cobrança no Asaas e o QR do Pix |
| `historico_central` | Alterações manuais com o administrador responsável, ação, registro e data |

Estados existentes que o checkout deve respeitar:

- Hotel — `pendente`, `ativo`, `suspenso` ou `cancelado`. Acesso por subdomínio exige hotel ativo. Uma chave do banco e data de ativação são obrigatórias para ativar.
- Assinatura — `pendente`, `ativa`, `atrasada` ou `cancelada`. O banco impede duas ativas para o mesmo hotel. A central também evita abrir outro contrato enquanto existir um não cancelado.
- Pagamento — `pendente`, `confirmado`, `recusado`, `estornado` ou `cancelado`. O par provedor e referência é único. A confirmação exige data.
- O subdomínio tem de 1 a 63 caracteres, letras minúsculas ASCII, números e hífen interno. Não começar ou terminar com hífen. O SQL reserva `www`, `admin`, `api`, `mail`, `app`, `login` e `ftp`. O endereço fica bloqueado para edição na central após o cadastro.

### Configurações da plataforma

A etapa 004 de `database/migrate.php` aplica `database/configuracoes.sql` e cria a tabela central `configuracoes`. Executar a migração antes de publicar esta versão em outra instalação. Os valores iniciais vêm de `config/preferencias.php`. Cada grupo é salvo em JSON. Planos e pagamento demo continuam em `planos`.

Acessar [Configurações](http://localhost/hotelpetmix/admin/central?secao=configuracoes). A interface fica em `admin/pages/central/configuracoes.php` e `campos_configuracoes.php`. As alterações passam por `preferencias.php`, autenticação, CSRF, transação e histórico da central.

- Geral e Integrações controlam empresa, e-mail público, link HTTPS da loja e WhatsApp de suporte no rodapé. Contratar permanece no site.
- Planos e preços permite criar e editar planos. Somente o código `completo` aparece na venda pública. Os demais planos ativos estão disponíveis ao cadastrar contratos manuais. Os preços dos contratos existentes são preservados.
- Métodos de pagamento reúne o cartão do Asaas (ambiente em uso, situação das chaves e do token do webhook, botões de troca), o controle local do demo, o prazo de reserva do endereço e o provedor. O Asaas só cobra com **Provedor de pagamento = Asaas**. O ambiente fica no grupo `asaas` de `configuracoes`, separado do formulário de métodos. Assinaturas e inadimplência controla alertas e a indicação de revisão de acesso. Suspensão continua manual.
- Segurança define o tempo máximo de inatividade da central. Manutenção e migrações permite pausar novas vendas e editar o aviso, sem bloquear hotéis e pedidos já pagos. Migrações continuam via CLI.
- E-mails e notificações e Backups salvam preferências. Ainda é necessário implementar o envio e o agendamento de cópias. Não armazenar segredos na tabela de preferências.

### Operação atual

- O primeiro administrador geral pode ser criado pela migração 002 ou pela central no servidor PHP local em `127.0.0.1:8764`, sem administrador prévio. Ambos os caminhos usam `config/primeiro_admin.php` para validar o cadastro e compartilhar o bloqueio que impede a criação simultânea de dois administradores. Não confundir com o primeiro administrador de cada hotel, criado pela fila nos pedidos simulados aprovados.
- A central possui cadastro e edição de hotéis, filtros, suspensão e reativação, contratos, lançamentos manuais, relatórios mensais, CSV e histórico. Esta entrega ficou sem testes por orientação do proprietário.
- A confirmação manual registra o recebimento, ativa a assinatura e avança o vencimento em um mês. Não cria o banco automaticamente. Hotéis pendentes com assinatura ativa aparecem como aguardando implantação. A central mostra a situação da fila automática e permite retomar falhas.
- Cancelar contrato encerra cobranças pendentes e suspende um hotel ativo. A reativação exige banco já implantado, assinatura ativa, pagamento confirmado e vencimento em dia. Estorno manual não transfere dinheiro e não suspende automaticamente o hotel. Se for a última mensalidade, reabre o vencimento e marca atraso.
- O faturamento exclui pagamentos `simulado` e `asaas-homologacao` dos valores, gráficos, recorrência e CSV. Os contratos aparecem como "· Teste". Só `asaas` (produção) e `manual` contam como receita. O faturamento central soma recebimentos e deduz estornos nas respectivas datas, sem descontar custos ou taxas. A recorrência soma mensalidades de contratos ativos, inclusive vencidos ainda ativos. Relatório de caixa e recorrência têm significados diferentes. Não confundir com as diárias e despesas de cada hotel.
- O painel manual usa `provedor='manual'`. Não chamar diretamente ações administrativas de uma página pública. O histórico central exige um administrador real, por isso o checkout automático deve registrar eventos próprios sem fabricar um usuário administrativo.

## 5. Dados e regras de cada estabelecimento

`database/hotel.sql` é a fonte do modelo de novos bancos. O banco local `hotelpetmix_modelo` serve como referência. `database/acesso_tutor.sql` contém as tabelas de acesso do tutor para atualização de bases existentes. Ao alterar a estrutura, considerar os hotéis já criados, a demonstração e as permissões das novas tabelas. `CREATE TABLE IF NOT EXISTS` não atualiza uma tabela já existente.

| Tabelas | Regras |
|---|---|
| `admin_usuarios` | Usuários locais, níveis `admin`, `editor` e `leitor`. As gravações do painel atual exigem admin, salvo a demonstração isolada |
| `site`, `fotos`, `servicos` | Título, apresentação, logo, cores, fotos, serviços, valores, endereço, WhatsApp, fuso e publicação |
| `horarios` | Sete dias, de segunda 1 a domingo 7. Modo fechado, horário com abertura e fechamento ou 24 horas |
| `especies` | Espécies aceitas, capacidade e diária por espécie. Espécies iniciais — cachorro, gato, coelho, tartaruga, cobra e iguana. É possível cadastrar outras |
| `tutores`, `pets` | Um tutor pode ter vários pets. CPF e e-mail únicos dentro do hotel. O mesmo cliente pode ter cadastros independentes em hotéis diferentes |
| `acesso_tutor`, `convites_tutor` | Limitação de tentativas e código de primeiro acesso para cadastro existente |
| `reservas`, `reserva_pets`, `pernoites` | Período, tutor, status, pets, diária congelada, alimentação e ocupação por pet e noite |
| `financeiro` | Receitas e despesas do estabelecimento, vencimento, baixa e vínculo opcional com reserva |

### Painel do hotel e site

- O dono administra indicadores, movimento diário, ocupação, agenda, reservas, tutores, pets, financeiro, serviços, espécies, vagas, preços, horários e identidade do site.
- O modelo começa com horários fechados, espécies desativadas e site em rascunho. A primeira foto da galeria é a capa. Sem foto, usa a imagem padrão. Há personalização de texto, logotipo, cores, fotos, endereço e WhatsApp. A vitrine deve refletir as configurações do próprio estabelecimento.
- A área de arquivos fica fora da raiz pública, em `hotelpetmix-runtime/media/<nome_do_banco>`. Usar nomes aleatórios, validar imagens e verificar vínculos antes de servir. Fotos de pets só devem estar disponíveis ao tutor dono ou à equipe autorizada do hotel.
- O financeiro do hotel registra lançamentos e baixas. Não pressupor emissão fiscal, conciliação bancária ou cobrança automática por reserva.

### Jornada do tutor e disponibilidade

1. A pessoa conhece o hotel e consulta vagas sem login. Seleciona uma espécie atendida antes de ver a disponibilidade por data. O calendário deve mostrar a capacidade livre por noite.
2. Na consulta pública, a data de entrada deve ser hoje ou futura, a saída deve ser posterior e a estadia deve ter até um ano. Entrada e saída exigem dia de atendimento. Não aceitar entrada hoje após o fechamento. Um domingo fechado pode ficar no meio da estadia e continua consumindo vaga.
3. O período inclui a noite de entrada e exclui a data de saída. Usar a menor disponibilidade de todo o intervalo. Por exemplo, com 8 vagas e 5, 7 e 4 animais nas três noites, cabe apenas mais 1 pet no período completo.
4. Espécie e datas seguem pela identificação e pelo cadastro do pet. O tutor pode criar conta sem agendar. Se já tiver sido cadastrado pelo hotel sem senha, o administrador pode gerar código de primeiro acesso na ficha. O código é individual, de uso único e válido por 24 horas.
5. Cadastro do tutor com nome, CPF validado por dígitos, nascimento, telefone, e-mail e senha com hash. A ficha do pet inclui nome, espécie, sexo, raça, nascimento, foto opcional, ração habitual, quem fornece a ração, doenças, alergias, cuidados e observações.
6. Exigir ao menos um pet pertencente ao tutor. Na reserva pública é possível selecionar vários da espécie escolhida. Se não houver pet compatível, oferecer cadastro e retornar ao fluxo. Exibir preço total antes do envio.
7. Revalidar no servidor espécie, preço, propriedade, datas e vagas ao gravar. Usar transação e bloqueio da espécie. Se um dos pets falhar, desfazer a reserva inteira. Preservar os gatilhos de `database/hotel.sql` e as chaves compostas. A conta operacional não deve escrever diretamente em `pernoites`.
8. Solicitação pública começa como `solicitada` e já ocupa vagas. O tutor acompanha o histórico e pode cancelar enquanto estiver solicitada. O hotel confirma ou cancela. Reservas criadas diretamente no painel começam confirmadas.
9. O painel permite `solicitada → confirmada/cancelada`, `confirmada → hospedado/cancelada` e `hospedado → concluida`. Check-in dentro da estadia. Cancelamento libera as noites e check-out antecipado libera as futuras. Não reabrir reservas finais nem trocar período ou tutor por edição direta.
10. O mesmo pet não pode ocupar duas reservas na mesma noite. O valor da diária fica salvo em `reserva_pets` para não alterar o histórico. Não reduzir a capacidade abaixo da ocupação contratada.

### Carrinho e checkout das diárias

- O calendário em `pages/hotel/calendar.js` destaca entrada, noites e saída. A cotação de `quoteStay()` traz preço e vagas do período inteiro. A prévia privada permite seguir para o checkout sem publicar o hotel.
- O tutor pode criar a conta durante a reserva, entrar com uma conta existente ou cadastrar seus pets à parte. O carrinho de uma estadia fica na sessão do hotel. A área do tutor permite retomar ou limpar a seleção. Uma reserva pode incluir vários pets da mesma espécie.
- A revisão em `pages/tutor/pagamento.php` discrimina diárias e total por pet. Ao finalizar, revalidar preço, pets e vagas em transação. A confirmação pelo hotel continua necessária. Só a reserva concluída pelo tutor ocupa vagas.
- A migração 006 adiciona `reservas.pagamento_demo_centavos` no modelo, na demonstração e nos hotéis existentes. O pagamento da hospedagem é simulado no servidor local da porta 8764. Não registrar como receita real. Fora desse ambiente, o pagamento é combinado com o hotel. A conta Asaas da assinatura da plataforma não recebe diárias.
- Verificação em demonstração com dois pets por duas noites. O total foi R$ 380,00 a R$ 95,00 por diária. Os dados fictícios foram removidos.

## 6. Provisionamento que já existe e limites atuais

`database/provisionar.php` é uma ferramenta **exclusiva de linha de comando**. A função `provisionar()` recebe conexão administrativa, ID do hotel e diretório de segredos. Hoje ela segue estes passos.

1. Obtém bloqueio MySQL por hotel. Exige hotel pendente ou ativo, assinatura ativa e pagamento confirmado no valor da mensalidade.
2. Reutiliza ou gera `chave_banco` com 32 caracteres hexadecimais. O nome do banco começa com `hpm` e o usuário MySQL usa os primeiros 32 caracteres do nome completo. Nunca usar o subdomínio como identificador SQL.
3. Grava a credencial exclusiva fora da raiz web, cria o banco, instala `hotel.sql` e inclui o registro inicial do site com o nome do hotel.
4. Cria o usuário MySQL restrito ao próprio banco. Concede leitura e gravação nas tabelas necessárias, exceto escrita direta em `pernoites`.
5. Reconfere pagamento e assinatura, marca o hotel ativo e solta o bloqueio. Na contratação simulada, cria o primeiro administrador antes de ativar o hotel. A conclusão do pedido e a ativação são gravadas na mesma transação.

O cadastro comercial manual continua diferente da contratação pelo site. Sem pedido associado, o comando CLI legado não recebe dados para criar o administrador. O site começa em rascunho e precisa ser configurado e publicado pelo dono.

O script atual lê SQL por separação de comandos e delimitadores. Preservar compatibilidade com os triggers e procedures ao mexer no modelo. O MySQL pode confirmar DDL implicitamente. Não tratar criação de bancos, usuários, arquivos e alterações centrais como se uma única transação pudesse desfazer tudo.

## 7. Contratação pelo site — pagamento demo local e Asaas

### Fluxo implementado

1. Todos os botões Contratar da home levam a `/contratar`. O preço vem do plano completo ativo. O simulador opera em loopback pelo Apache em `localhost/hotelpetmix` e pelo servidor PHP em `127.0.0.1:8764`. O controle em Central → Pagamentos inicia ativo e registra alterações no histórico. A aprovação confere o modo novamente sob bloqueio do plano. O painel do hotel usa a porta 8764 também para compras iniciadas pelo Apache.
2. `pages/contratar/index.php`, `checkout.php`, `checkout.js` e `style.css` controlam o formulário, a disponibilidade do subdomínio, revisão, pagamento e andamento. Dados solicitados incluem nome do hotel, responsável, CPF, telefone, e-mail e senha com confirmação. Apenas o hash da senha vai para o pedido.
3. A tabela central `contratacoes` está em `database/schema.sql`. Para bases existentes, aplicar `database/contratacao.sql`, já aplicada neste ambiente. O pedido é vinculado à sessão. O prazo de reserva do endereço é configurável entre 5 e 120 minutos, com padrão de 30. Pedidos não pagos expirados são removidos pelo processador. Recusa permite tentar de novo. Cancelamento libera o endereço.
4. Aprovação simulada grava em transação hotel pendente, assinatura ativa, primeiro pagamento confirmado com provedor `simulado`, evento único e pedido pago. A sessão, o ID do pedido, o bloqueio de linha e as referências únicas protegem contra duplicidade. Não há cartão, transação bancária, renovação automática ou gateway real.
5. `database/ativar_pedidos.php` é um processo PHP CLI contínuo iniciado pelo `iniciar.cmd` do runtime. Reutiliza `database/provisionar.php`. Verifica a fila, cria o banco e a conta técnica, conecta com ela, inclui o administrador local e limpa o hash temporário ao concluir. Falhas têm novas tentativas, depois podem ser retomadas na tela do pedido ou na central sem cobrar de novo. Se o pedido ficar pendente, conferir se o processo está rodando e se o runtime instalado foi atualizado. Não disponibilizar o arquivo administrativo como endpoint.
6. O acesso local usa `http://127.0.0.1:8764/h/<subdominio>/`, com `admin` e `tutor` abaixo dessa raiz. O roteador local define o hotel e separa os cookies de sessão por caminho e nome. O administrador entra por `admin/pages/login/hotel.php` com o e-mail e a senha escolhidos. O painel orienta a configurar vagas, diárias, horários e personalizar o site. O site em rascunho exibe uma página de preparação para visitantes. Não usar `/admin/demo` para acessar uma contratação.
7. Para produção será necessário configurar DNS curinga, HTTPS, isolamento de credenciais, execução da fila, domínio, hospedagem e provedor real com eventos autenticados e idempotentes. Não liberar o simulador local em produção. A área de contato do hotel pode ter WhatsApp, mas a contratação deve continuar dentro do site.

### Acesso local e pagamento demo

- O administrador geral já foi criado nesta máquina. O login foi confirmado na [central do XAMPP](http://localhost/hotelpetmix/admin/central). O cadastro inicial pelo navegador só aparece no servidor PHP na porta 8764 quando ainda não existe administrador. Em outra máquina, seguir o README. A conta local e a senha não acompanham o Git.
- Em instalações existentes, executar `php database/migrate.php` antes de abrir o checkout. A etapa 003 é aplicada antes do cadastro opcional da etapa 002. Reexecutar a migração preserva a opção de pagamento já gravada.
- Em **Pagamentos → Pagamento demo**, o administrador pode ativar, desativar e abrir a [contratação](http://localhost/hotelpetmix/contratar). A função `pagamentoDemoLocal()` em `config/database.php` limita a simulação ao acesso local. Desativar impede novas aprovações e preserva o acesso a pedidos já pagos. Nenhum valor é cobrado. Os hotéis gerados persistem até a remoção explícita.
- Verificação em 16/12/2026 por HTTP com dados fictícios. O cadastro passou pela revisão, a aprovação gravou o pagamento como confirmado com provedor `simulado`, a fila concluiu o pedido e o login do hotel chegou a `/admin/inicio`. O hotel temporário e seus recursos foram removidos. Ainda falta conferir visualmente o controle de ativação e testar a desativação com um pedido aberto.

### Pagamento Asaas — homologação e produção

Implementado em 16/12/2026. Substitui o demo no checkout quando o Asaas está disponível: chave do ambiente ativo válida, provedor Asaas e contratações não pausadas.

- **Credenciais.** Ficam somente em `hotelpetmix-runtime/secrets/asaas.json`, fora do Git e do banco, no formato do modelo `database/runtime/asaas.exemplo.json`. Também podem vir de `HOTELPETMIX_ASAAS_{HOMOLOGACAO|PRODUCAO}_KEY` e `..._WEBHOOK_TOKEN`. Uma chave com o prefixo do outro ambiente (`$aact_hmlg_` ou `$aact_prod_`) é recusada. O painel mostra apenas se a chave e o token existem, nunca os valores.
- **Ambiente.** `asaasAmbienteAtivo()` devolve `homologacao`, salvo se a central gravar `producao`. Ativar a produção exige a chave de produção e uma confirmação. Voltar para homologação é sempre permitido. Cada troca vai para o histórico. Cada pedido guarda `asaas_ambiente` e termina no ambiente em que começou.
- **Provedores.** `asaas-homologacao` (fora do faturamento) e `asaas` (produção, receita real).
- **Fluxo.** Cada pedido vira um cliente e uma assinatura mensal (`cycle MONTHLY`) no Asaas, com `externalReference=contratacao-<id>`.
  - **Cartão:** cobra na hora. Aprovado, cria hotel, assinatura e pagamento na mesma transação e a fila implanta o banco. Recusado, cancela a assinatura e mostra o motivo. Os dados do cartão só passam pelo servidor a caminho do Asaas e não são gravados nem registrados em log. Por isso o HTTPS é obrigatório em produção.
  - **Pix:** gera o QR e o "copia e cola", reserva o endereço por 24 horas e consulta o Asaas pela página a cada 4 segundos, no máximo. Por isso funciona sem webhook no ambiente local.
- **Troca, edição e cancelamento.** Trocar a forma, editar os dados ou cancelar consulta a cobrança antes. Se já estiver paga, conclui. Se não, cancela a assinatura no Asaas.
- **Webhook.** `pages/asaas/index.php` aceita apenas POST no domínio central. O token recebido (`asaas-access-token`) define o ambiente. O webhook consulta a cobrança no Asaas antes de liberar algo e deduplica por `eventos_pagamento`. Trata `PAYMENT_CONFIRMED` e `PAYMENT_RECEIVED` (primeira mensalidade ou renovação, que avança `proximo_vencimento`), `PAYMENT_OVERDUE` (marca a assinatura como `atrasada`, sem suspender) e `PAYMENT_REFUNDED` (marca o pagamento como `estornado`). Configurar `https://hotelpetmix.com.br/asaas/webhook` nas duas contas, cada uma com o próprio token, de 16 ou mais caracteres.
- **Fila.** `ativar_pedidos.php` não apaga pedido vencido com cobrança no Asaas sem antes consultar a cobrança. Se estiver paga, conclui. Se não, cancela a assinatura. A consulta roda no máximo uma vez por minuto. Reiniciar o `iniciar.cmd` após atualizar o código.
- **No Windows**, o PHP local não tem lista de autoridades certificadoras. O cliente usa `CURLSSLOPT_NATIVE_CA` sem desligar a verificação.
- **Migração 005.** `database/asaas.sql` adiciona as colunas do Asaas em `contratacoes`. Já aplicada neste ambiente local. Falta aplicar na produção.
- **Verificado:** a conexão com o sandbox (chave inválida mostra uma mensagem genérica ao cliente), as máscaras e validações do cartão, a autenticação do webhook (token errado, evento ignorado, corpo inválido), a leitura das credenciais por ambiente e o padrão em homologação. **Pendente:** um Pix e um cartão aprovados com chave real de sandbox, a renovação e o estorno pelo webhook com URL pública e a conferência visual do cartão na central.

### Critérios para o proprietário validar

- [ ] Os botões de contratação levam ao checkout e mostram o preço correto.
- [ ] Endereços duplicados, inválidos ou reservados são recusados com orientação clara.
- [ ] Pagamento recusado não permite entrar no hotel. É possível tentar novamente.
- [ ] Uma aprovação cria exatamente um hotel, assinatura, pagamento, banco, usuário técnico, site e administrador.
- [ ] Recarregar, reenviar ou retomar o pedido não duplica recursos ou altera indevidamente a próxima mensalidade.
- [ ] O dono consegue abrir o painel com seu acesso e personalizar o site sem intervenção da equipe.
- [ ] Dois hotéis recém-criados não compartilham usuários, sessões, tutores, pets, reservas, arquivos ou financeiro.
- [ ] A central mostra cliente, contrato, pagamento fictício identificado e situação real da implantação.
- [ ] O fluxo funciona no celular e no desktop, do cadastro até o painel, sem cobrar dinheiro real.
- [ ] Em homologação, Pix e cartão de teste do sandbox criam o hotel. O pagamento aparece como "Teste" e fica fora do faturamento.
- [ ] A central mostra homologação em uso, bloqueia a produção sem chave e pede confirmação ao ativá-la.
- [ ] Trocar de Pix para cartão, editar os dados ou cancelar não deixa cobrança aberta no Asaas.

## 8. Pendências posteriores e cuidados de manutenção

- Asaas: testar com chave de sandbox, publicar com HTTPS, cadastrar o webhook nas duas contas, aplicar a migração 005 na produção e só então ativar a produção na central. Ainda faltam a política de suspensão automática por atraso, a troca de cartão pelo hotel e o cancelamento da assinatura no Asaas quando o contrato é cancelado na central. Preservar o simulador apenas no desenvolvimento.
- Recuperação de senha, notificações e boas-vindas por e-mail, possíveis integrações com WhatsApp, termos de uso, privacidade, gestão de backups e revisão antes de publicar.
- Melhorias cogitadas para os hotéis incluem relatórios de ocupação e financeiro, histórico detalhado por pet, vacinação e medicamentos. Não assumir que já estão prontas ou que fazem parte do checkout.
- O projeto contém `database/testar.php` para verificações locais com bancos temporários, `database/migrate.php` para instalação inicial incluindo a demonstração e `database/provisionar.php` para implantação. Esses scripts alteram o ambiente. Não tratá-los como consultas de leitura nem executar novamente a demo sobre um banco existente.
- Verificações anteriores cobriram parte do isolamento, regras de reserva e fluxo do tutor. Isso não comprova o estado de uma versão nova. O proprietário prefere realizar os testes. A central e o checkout local ainda precisam da sua validação.
- Atualizar esta memória quando solicitado, distinguindo decisões do proprietário, funcionalidades entregues, propostas técnicas e pendências. Nunca incluir senhas, chaves, tokens, documentos pessoais reais ou dados de clientes.


## 9. Recebimentos e carteira por hotel — regras de 17/12/2026

**Implementado localmente em 17/12/2026. Integração externa ainda sem homologação.** A migração 008 amplia a estrutura de cada hotel, do modelo e da demonstração. A integração Asaas da assinatura da plataforma é um fluxo separado. A mensalidade paga pelo hotel à MultiMix Store não compõe o saldo do estabelecimento.

### Regras definidas

- Cada hotel configura sua diária por espécie. No checkout da reserva, o tutor vê o período, os pets, a quantidade de diárias e o total e pode pagar por Pix ou cartão de crédito via Asaas. O beneficiário da hospedagem é o hotel contratado.
- Disponibilizar **Carteira** no painel administrativo de cada hotel. Os saldos, lançamentos, links e saques são isolados por hotel. Exibir extrato cronológico com data, pagador, serviço e descrição, referência da reserva ou link, método, situação, valor bruto, taxas discriminadas, valor líquido e saldo após cada movimento.
- Repassar ao hotel as taxas de processamento de Pix e cartão e mostrar quanto foi pago, quanto foi descontado e quanto sobrou. O saldo acumula os recebimentos líquidos. Não presumir taxas fixas de processamento nem acrescentar automaticamente custos ao preço do tutor.
- O hotel pode solicitar saque via Pix para a conta de destino que escolher. A plataforma cobra **R$ 1,00 por transferência**, sem franquia nem agrupamento diário ou mensal. Uma transferência custa R$ 1,00, duas no mesmo dia custam R$ 2,00 e três no mês custam R$ 3,00. Essa tarifa é do saque e é distinta da taxa de recebimento. Mostrar a tarifa, o débito no saldo e o valor a receber antes da confirmação e no extrato.
- O hotel pode gerar no painel um link avulso com valor e descrição, escolher Pix ou cartão e compartilhar com qualquer pagador, mesmo sem reserva. Vincular a cobrança e o recebimento ao link e à carteira do hotel. Criar um link não gera saldo.

### Diárias e promoções por forma de pagamento

- Cada hotel pode configurar, por espécie, um valor de diária para Pix e outro para cartão de crédito. Esses são os preços de venda ao tutor. As taxas de processamento continuam discriminadas no extrato do hotel.
- O hotel pode criar promoções por quantidade de diárias e definir preços diferentes para cada forma de pagamento. Exemplo do proprietário: um pacote de 5 diárias tem um total promocional para Pix e outro para cartão de crédito, ambos definidos pelo hotel.
- Apresentar os dois totais na cotação e no carrinho, identificando a promoção aplicada. Ao escolher ou trocar a forma de pagamento, atualizar o total a pagar. Revalidar o preço no servidor antes da cobrança.
- A regra inicial é um pacote por espécie e duração exata, por pet. Quando a duração não coincide, aplicar as diárias normais. Usar o menor valor entre pacote e diárias para cada método. Cartão sem preço próprio usa o Pix.

### Administração e divulgação no site de cada hotel

- O dono do hotel gerencia os preços por forma de pagamento, os pacotes promocionais e os banners no painel administrativo do próprio estabelecimento. As ofertas devem aparecer no site público desse hotel, inclusive antes do checkout.
- Criar uma área de Banners no painel do hotel para cadastrar e gerenciar vários banners de divulgação. Exibi-los em uma área de destaque na home do estabelecimento. Cada hotel tem seus próprios banners e links.
- Cada banner pode direcionar para uma página ou seção do próprio site, como a agenda de reservas, ou para uma URL externa escolhida pelo hotel. O banner divulga a oferta. As regras cadastradas na promoção determinam o preço da reserva.

### Operação local e conciliação

- No painel do estabelecimento, usar Preços e diárias, Promoções, Banners, Carteira e Links de pagamento. Os banners têm imagem opcional, título, descrição, texto do botão, destino, ordem, vigência e visibilidade. A prévia privada continua protegida. Para compartilhar links com terceiros, o site precisa estar publicado e acessível.
- O checkout usa `config/loja.php` e valida preços e estoque ao concluir. O histórico usa `reservas.total_centavos` para preservar o total exato dos pacotes. Reservas antigas mantêm o cálculo legado. A carteira contém a referência única, o método, o pagador, os valores, o estado e os identificadores externos. O acumulado é recalculado por ordem de criação com o estado atual de cada operação.
- Em Configurações → Tarifas dos hotéis, a central define as tarifas das novas cobranças. Pix imediato a R$ 2,50, cartão à vista com R$ 0,49 mais 3,99% (32 dias), 4,99% (15 dias) ou 5,99% (até 2 dias úteis). Saque padrão de R$ 1,00. Rodar a migração 008 atualizada antes do uso.
- Na Carteira do hotel, simular valores e escolher o prazo no modo demo. O padrão é 32 dias. Cada link ou reserva grava a tarifa e o prazo na criação. O pagamento simulado inicia a contagem e a consulta do saldo libera os créditos vencidos. Dias úteis simulados excluem apenas sábados e domingos. Movimentos antigos mantêm suas condições.
- No Asaas, o cartão usa o prazo padrão e somente RECEIVED libera saldo. Não há solicitação de antecipação real. Validar elegibilidade, custos e datas antes de habilitar os demais prazos. O custo do provedor é registrado separadamente. Quando superior à tarifa cobrada, a diferença exige revisão financeira. A carteira é separada por banco e ambiente. O demo não aceita credenciais reais. Em hospedagem externa sem configuração, as reservas seguem com pagamento no estabelecimento.
- Para cada hotel usar uma conta Asaas própria e copiar o modelo `database/runtime/recebimentos.exemplo.json` para `hotelpetmix-runtime/secrets/recebimentos/<nome_do_banco>.json`, fora do diretório público. Não reutilizar a chave de assinaturas. Os links são de uso único. O checkout usa a fatura hospedada no Asaas. Nunca salvar cartão ou chave da API no painel.
- Configurar o agendamento de `php database/conciliar_hoteis.php` para consultar pagamentos e transferências. As opções independentes `--repassar-tarifas` (saques) e `--repassar-margens` (diferença positiva entre tarifa e custo de recebimento) movimentam dinheiro em produção. Só usar com autorização e carteira de destino vinculada validada. Os saques externos dependem de `saques` e `wallet_plataforma` no arquivo privado. A conciliação também pode ser solicitada por movimento no painel. Nenhum agendamento foi instalado.
- Respostas incertas ficam para revisão. Conferir a referência no provedor antes de retomar. Há pendências de automação de estorno, cancelamento de faturas externas, expiração de reservas sem pagamento e tratamento de exceções. Não ativar em produção sem homologar.
- Verificação local do pacote de cinco noites, exibição de banner, pagamento simulado por cartão e crédito de link Pix. Dois saques de R$ 10 e R$ 20 sobre R$ 100 deixaram R$ 68. Registros de teste removidos.

### Pontos para a próxima etapa

- Validar com o Asaas a estrutura de recebimento por hotel, os requisitos cadastrais, as tarifas, os prazos de liberação e as restrições de destino do Pix, inclusive contas de terceiros. A escolha livre de destino é um requisito desejado, ainda sem confirmação do provedor.
- O débito atual é o valor enviado mais R$ 1,00 por saque. O saldo fica reservado enquanto a transferência estiver em processamento. Falha ou cancelamento confirmado libera o valor e a tarifa. Validar custos adicionais do provedor e devoluções.
- Definir a relação entre pagamento, bloqueio de vagas, confirmação do hotel, expiração, cancelamento, estorno e contestação. Separar valores pendentes, disponíveis e bloqueados. Prever conciliação com o provedor e impedir que notificações ou tentativas repetidas dupliquem créditos, saques ou tarifas.
- Antes de movimentar valores reais, validar em homologação os fluxos de reserva, link avulso, saque, falha e estorno. Nenhuma transferência real foi feita durante a implementação.

## Pacotes de assinatura do HotelPetMix
- A migração 009 mantém o código completo (mensal, R$ 29,90), acrescenta semestral (R$ 163,90 por 6 meses) e anual (R$ 299,90 por 12 meses). Os três dão o mesmo acesso. Preços editáveis na central.
- Os campos legados planos.mensalidade e assinaturas.valor_mensal guardam o total por ciclo. Dividir por planos.meses apenas para exibir a média e calcular a recorrência mensal. Nunca multiplicar a média arredondada para cobrar.
- A contratação usa o ID e valor do plano no banco. O Asaas usa MONTHLY, SEMIANNUALLY ou YEARLY. Validar em homologação antes de publicar.

## Atualização do banco e conferência local · 17/12/2026

Na raiz do repositório, com o MariaDB do XAMPP ativo, use o PHP 8.3 ou superior com PDO MySQL. Faça backup das bases do HotelPetMix antes de atualizar uma instalação existente.

```powershell
php database/migrate.php
```

O mesmo comando instala e atualiza. A etapa 006 inclui o checkout do tutor, a 007 atualiza administradores e a 008 adiciona preços, pacotes de diárias, banners e carteira no modelo, demo e bases dos hotéis provisionados. A 009 inclui os três ciclos da plataforma e a 010 grava as tarifas iniciais apenas se o grupo ainda não existir. Os códigos de plano completo, semestral e anual são reservados. Se houver conflito de duração, revisar o cadastro antes de repetir a migração.

- Na central, conferir Configurações → Planos e preços e Tarifas dos hotéis. Preços de assinatura e taxas de recebimento de hospedagem são independentes.
- Na home, conferir #plano e os três botões de contratação. R$ 163,90 por semestre equivalem a R$ 27,32/mês e R$ 299,90 por ano a R$ 24,99/mês. O checkout cobra o total por ciclo.
- No Financeiro, créditos e débitos manuais exigem tipo e valor positivo. A linha inteira segue a cor do movimento. O saldo da Carteira é separado do resultado mensal.
- Em uma instalação demo nova, os quatro movimentos fictícios iniciais deixam R$ 518,00 disponíveis. Atualizações preservam o extrato existente. A migração não envia cobranças, solicita antecipações nem agenda repasses.
## Conexão por ambiente (KingHost)

O XAMPP no Windows com app-password permanece local. A KingHost (Linux) usa produção por padrão. Para selecionar explicitamente, configure HOTELPETMIX_ENV como local ou production no servidor, inclusive no CLI. O Host HTTP seleciona o hotel, nunca o ambiente.

Em produção, copie database/hotelpetmix-db.example.json para hotelpetmix-db.json um nível acima da raiz pública do projeto (irmão de www). Restrinja a leitura ao usuário do PHP. O caminho pode ser substituído por HOTELPETMIX_DB_FILE. Preencha senha_compartilhada ou defina HOTELPETMIX_SHARED_DB_PASSWORD para a central e o modelo. Para senhas distintas, use os campos central e modelo, que têm prioridade. A senha compartilhada nunca se aplica aos hotéis. Alternativamente, use HOTELPETMIX_DB_PASSWORD e HOTELPETMIX_MODEL_PASSWORD. O host alternativo da KingHost é mysql74-farm2.uni5.net, porta 3306. Para substituí-los use HOTELPETMIX_DB_HOST e HOTELPETMIX_DB_PORT.

A central usa hotelpetmix. O modelo hotelpetmix01 é reservado. Para cada hotel ativo, associe em hoteis a chave_banco de 32 hexadecimais ao objeto {"banco":"hotelpetmix02","senha":"..."} com a base exclusiva provisionada e usuário de mesmo nome. Não reutilize o modelo nem uma base de outro hotel. A criação automática na KingHost ainda depende de integração com a revenda. Os scripts migrate.php, ativar_pedidos.php e provisionar.php são do XAMPP.

Execute php database/verificar_conexao.php no servidor para verificar as estruturas sem gravar. No XAMPP verifica a central, na KingHost verifica central e modelo. Não publique o arquivo de senhas.

## Publicação FTPS na KingHost

Na raiz do projeto no Windows, use Node 24, PHP 8.3+ e npm ci. O destino configurado é web2f01.uni5.net, usuário hotelpetmix, pasta /www. O PowerShell 7 lê HOTELPETMIX_FTP_PASSWORD ou o arquivo kinghost-ftp.dpapi em hotelpetmix-runtime/secrets, fora do Git e protegido pela conta do Windows. Sem credencial, solicita a senha sem eco.

- npm run deploy:preview valida os PHP e lista a seleção local sem conectar.
- npm run deploy:check compara por tamanho e SHA-256 no servidor sem escrever.
- npm run deploy publica as diferenças com verificação de integridade antes de renomear cada arquivo. Não remove arquivos que existem apenas no servidor.
- Para um envio seletivo no PowerShell, use .\deploy\kinghost.ps1 -Publicar -Arquivos 'index.php','pages/inicio/home.js'.

Adicione novos arquivos públicos ao índice do Git antes da prévia. O deploy inclui a configuração de ambiente, mas exclui senhas, dumps, banco, documentação e ferramentas locais. Instale o JSON privado do banco fora de /www antes da primeira publicação. Confira a prévia remota e mantenha um backup antes de substituir versões existentes. A atualização é por arquivo e não tem reversão automática do conjunto.

## Instalação mobile
A home comercial oferece Instalar aplicativo no topo em telas pequenas ou com ponteiro de toque. O manifesto app.webmanifest abre a raiz em fullscreen quando suportado. Há orientação manual para iOS e outros navegadores sem solicitação nativa. O app-sw.js só oferece uma mensagem offline na raiz, sem cache de dados ou de sessões. Os ícones e os arquivos da raiz estão incluídos no deploy FTPS.
