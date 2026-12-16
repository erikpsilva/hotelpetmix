# HotelPetMix — memória do projeto

Atualização em 16/12/2026 · Documento de continuidade para quem for trabalhar no projeto.

**Próximo pedido do proprietário** — criar a contratação pelo site do HotelPetMix. A pessoa cadastra o hotel, escolhe o subdomínio, simula o pagamento e recebe automaticamente a estrutura do estabelecimento e o acesso ao painel. **Por enquanto o pagamento é fictício.** O roteiro de implementação e os critérios de conclusão estão na seção 7. O checkout ainda não existe.

## 1. Produto e decisões do proprietário

O HotelPetMix é um SaaS da MultiMix Store para hotéis e creches de animais. O primeiro objetivo é administrar o negócio do estabelecimento. O mesmo produto oferece presença digital e reservas pelo site. A marca anterior era PetMix. Usar **HotelPetMix** na interface e `hotelpetmix` em nomes técnicos.

- Domínio planejado `hotelpetmix.com.br`. Exemplo de cliente, Pet Fundo de Quintal, com endereço `petfundodequintal.hotelpetmix.com.br` e painel em `/admin`.
- Um plano completo, código `completo`, por **R$ 29,90 ao mês**. As sugestões antigas de três planos não são a oferta atual. A fonte do preço para a contratação deve ser o plano ativo no banco central.
- Uma aplicação PHP compartilhada. **Um banco MySQL, um usuário MySQL e uma área de arquivos por hotel.** Não copiar o projeto para cada cliente nem misturar os dados operacionais em tabelas globais.
- Interface em português do Brasil, responsiva, moderna e acolhedora. Identidade própria em azul-petróleo e laranja, logo aprovada com cachorro e casinha. Cada hotel pode usar a própria marca no site.
- Há três relações comerciais distintas. A MultiMix Store vende a assinatura ao hotel. O hotel vende hospedagem ao tutor. O tutor cadastra os pets e solicita reservas. O próximo pagamento simulado é **da assinatura da plataforma**. Não cobrar o tutor nessa etapa.

## 2. Onde trabalhar e como retomar

| Item | Referência |
|---|---|
| Raiz correta no Windows | `C:\xampp\htdocs\hotelpetmix` |
| GitHub | [erikpsilva/hotelpetmix](https://github.com/erikpsilva/hotelpetmix), público, branch `main` |
| Base inicial | `C:\xampp\htdocs\project_php_start`, já copiada e adaptada |
| Ambiente dedicado | `C:\xampp\hotelpetmix-runtime`, fora do diretório público |
| Inicialização local | `C:\xampp\hotelpetmix-runtime\iniciar.cmd` |
| PHP | Mínimo 8.3 no ponto de entrada. Ambiente local configurado com PHP 8.4.28 |
| MySQL | MySQL Community 8.4 LTS em `127.0.0.1:3307`, PDO, InnoDB, `utf8mb4` |
| Servidor local | PHP embutido na porta 8764, com roteador próprio |
| Frontend | HTML renderizado em PHP, CSS, JS, Font Awesome, LESS e Gulp no template, jQuery em telas antigas |

O terminal pode abrir em `multimixstore` ou `fa_linhadotempo`. Mude para a raiz acima. Não aplicar as instruções Laravel de outro projeto. Este repositório usa PHP sem Laravel e sem React. Não alterar o template original ou o site da loja por engano.

```powershell
Set-Location C:\xampp\htdocs\hotelpetmix
git status -sb
git log -1 --oneline
```

Na data desta memória o último commit local era `6721437`. A área do tutor, a central administrativa, ajustes SQL e integrações estavam no diretório de trabalho, inclusive arquivos ainda não rastreados. **Um clone apenas desse commit não recupera essas entregas.** Verificar Git e arquivos atuais antes de concluir que algo existe ou está faltando. Preservar as alterações locais. Não publicar, enviar ao GitHub ou implantar em produção sem solicitação.

O proprietário informou que fará os testes. Não executar baterias de testes ou criar dados de teste por rotina enquanto essa orientação estiver em vigor. Registrar honestamente o que foi implementado, o que foi verificado e o que falta validar. Nunca cadastrar credenciais de demonstração ou colocar dados reais de clientes no repositório.

### Ambiente local

- O MySQL padrão do painel do XAMPP instalado é MariaDB na instalação original. O HotelPetMix usa um MySQL separado. Não trocar por SQLite nem apontar inadvertidamente para a porta 3306.
- O iniciador usa `php\php.exe` e `router.php` do diretório de runtime. Há cópias de referência em `database/runtime/`. Alterar apenas a cópia do Git não atualiza o runtime instalado. O iniciador e o roteador devem apontar para `htdocs\hotelpetmix`.
- Os binários, os dados do MySQL, as senhas e os uploads não estão no Git. Em uma máquina nova, preparar o runtime e as credenciais antes de iniciar. Os scripts de referência não são um instalador completo.
- As configurações centrais aceitam `HOTELPETMIX_DB_HOST`, `HOTELPETMIX_DB_PORT`, `HOTELPETMIX_DB_USER` e `HOTELPETMIX_DB_PASSWORD`. O fallback local usa `hotelpetmix-runtime/secrets/app-password`. A rotina administrativa CLI usa `secrets/admin.cnf`. Nunca imprimir, copiar para a área pública ou versionar o conteúdo desses arquivos.
- `npm run dev` usa Gulp e BrowserSync com proxy `localhost/hotelpetmix`. Não equivale ao servidor dedicado em 8764. A home comercial carrega `styles/style.min.css` compilado de `styles/style.min.less`, que importa `pages/inicio/home.less`. As telas novas carregam CSS/JS próprios diretamente. Não há script `npm run build` neste projeto.
- Formatar moeda em pt-BR, valores monetários em DECIMAL no MySQL e centavos nos cálculos sensíveis. Usar datas `Y-m-d` internamente. O fuso padrão é `America/Sao_Paulo` e o site resolve o fuso do hotel.

## 3. Mapa de navegação e código

| Área | Entrada local | Arquivos principais |
|---|---|---|
| Site comercial | [Home](http://127.0.0.1:8764/) | `pages/inicio/index.php`, `home.less`, `home.js` |
| Central da MultiMix Store | [Central](http://127.0.0.1:8764/admin/central) | `admin/pages/central/` com `index.php`, `actions.php`, `views.php`, `dialogs.php`, `central.js` e `central.css` |
| Site do hotel fictício Quintal Feliz | [Site](http://127.0.0.1:8764/demo) · [Agenda](http://127.0.0.1:8764/demo#agenda) | `pages/hotel/index.php`, `site.css`, `calendar.js` |
| Painel do hotel fictício | [Painel](http://127.0.0.1:8764/admin/demo) | `admin/pages/hotel/index.php`, `save.php`, `panel.js` e `panel.css` |
| Área do tutor | [Tutor](http://127.0.0.1:8764/demo/tutor) | `pages/tutor/index.php`, `actions.php`, `pet.php`, `tutor.js` e `tutor.css` |

- `index.php` é o roteador principal. `.htaccess` atende Apache. No servidor PHP local, o roteador externo define `$_GET['url']`. Arquivos de configuração e bancos não devem ser servidos publicamente.
- `config/database.php` resolve o host, a conexão e o contexto administrativo. `config/hotel.php` carrega o site, horários, espécies, serviços, fotos, sessão e mídia do hotel. `config/availability.php` concentra consulta e reserva pública. `config/forms.php` reúne validação básica e upload. `config/api_security.php` é usado nos serviços administrativos antigos.
- A raiz do domínio, `www` e `admin` são centrais. `admin.hotelpetmix.com.br` está previsto para a administração geral. No domínio central, `/admin`, `/admin/login`, `/admin/inicio` e `/admin/central` chegam à central. Em um subdomínio de hotel, `/` é o site, `/tutor` é a área do tutor, `/admin` abre login e `/admin/inicio` abre o painel autenticado.
- A demonstração usa `hpmdemo`, dados fictícios e rotas especiais só no servidor local em loopback. `/admin/demo` permite edição sem login. Nunca reutilizar esse acesso para hotéis contratados ou expor a demonstração administrativa em produção.
- A home comercial tem preço, benefícios, FAQ e uma agenda ilustrativa com números fixos. Seu botão final de contratação hoje abre o WhatsApp da MultiMix Store. A agenda do site do estabelecimento consulta dados reais do banco correspondente.
- Logo e imagens em `images/logo.png`, `admin/images/logo.png`, `images/hospedes.png` e `images/quintal.png`.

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
| `eventos_pagamento` | Base para deduplicar eventos externos por provedor e identificador. Ainda não existe gateway integrado |
| `historico_central` | Alterações manuais com o administrador responsável, ação, registro e data |

Estados existentes que o checkout deve respeitar:

- Hotel — `pendente`, `ativo`, `suspenso` ou `cancelado`. Acesso por subdomínio exige hotel ativo. Uma chave do banco e data de ativação são obrigatórias para ativar.
- Assinatura — `pendente`, `ativa`, `atrasada` ou `cancelada`. O banco impede duas ativas para o mesmo hotel. A central também evita abrir outro contrato enquanto existir um não cancelado.
- Pagamento — `pendente`, `confirmado`, `recusado`, `estornado` ou `cancelado`. O par provedor e referência é único. A confirmação exige data.
- O subdomínio tem de 1 a 63 caracteres, letras minúsculas ASCII, números e hífen interno. Não começar ou terminar com hífen. O SQL reserva `www`, `admin`, `api`, `mail`, `app`, `login` e `ftp`. O endereço fica bloqueado para edição na central após o cadastro.

### Operação atual

- Primeiro administrador geral criado na própria central somente no servidor PHP local em `127.0.0.1:8764`, sem administrador prévio. Usa CPF, nome, e-mail e senha. Não confundir com o primeiro administrador de cada hotel, ainda pendente.
- A central possui cadastro e edição de hotéis, filtros, suspensão e reativação, contratos, lançamentos manuais, relatórios mensais, CSV e histórico. Esta entrega ficou sem testes por orientação do proprietário.
- A confirmação manual registra o recebimento, ativa a assinatura e avança o vencimento em um mês. Não cria o banco automaticamente. Hotéis pendentes com assinatura ativa aparecem como aguardando implantação.
- Cancelar contrato encerra cobranças pendentes e suspende um hotel ativo. A reativação exige banco já implantado, assinatura ativa, pagamento confirmado e vencimento em dia. Estorno manual não transfere dinheiro e não suspende automaticamente o hotel. Se for a última mensalidade, reabre o vencimento e marca atraso.
- O faturamento central soma recebimentos e deduz estornos nas respectivas datas, sem descontar custos ou taxas. A recorrência soma mensalidades de contratos ativos, inclusive vencidos ainda ativos. Relatório de caixa e recorrência têm significados diferentes. Não confundir com as diárias e despesas de cada hotel.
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

## 6. Provisionamento que já existe e limites atuais

`database/provisionar.php` é uma ferramenta **exclusiva de linha de comando**. A função `provisionar()` recebe conexão administrativa, ID do hotel e diretório de segredos. Hoje ela segue estes passos.

1. Obtém bloqueio MySQL por hotel. Exige hotel pendente ou ativo, assinatura ativa e pagamento confirmado no valor da mensalidade.
2. Reutiliza ou gera `chave_banco` com 32 caracteres hexadecimais. O nome do banco começa com `hpm` e o usuário MySQL usa os primeiros 32 caracteres do nome completo. Nunca usar o subdomínio como identificador SQL.
3. Grava a credencial exclusiva fora da raiz web, cria o banco, instala `hotel.sql` e inclui o registro inicial do site com o nome do hotel.
4. Cria o usuário MySQL restrito ao próprio banco. Concede leitura e gravação nas tabelas necessárias, exceto escrita direta em `pernoites`.
5. Reconfere pagamento e assinatura, marca o hotel ativo e solta o bloqueio. Retorna cedo se o hotel já estiver ativo.

**Lacuna crítica** — atualmente a rotina não cria o primeiro usuário de `admin_usuarios` do estabelecimento. O usuário técnico MySQL não é o login do dono. O registro de site também começa com `publicado=0`. Não apresentar a contratação como concluída só porque o banco existe.

O script atual lê SQL por separação de comandos e delimitadores. Preservar compatibilidade com os triggers e procedures ao mexer no modelo. O MySQL pode confirmar DDL implicitamente. Não tratar criação de bancos, usuários, arquivos e alterações centrais como se uma única transação pudesse desfazer tudo.

## 7. Próxima entrega prioritária — contratação automática com pagamento simulado

**Requisito do proprietário** — partir da home comercial, cadastrar o estabelecimento e o responsável, escolher endereço, simular pagamento e receber a plataforma pronta, com entrada no painel do hotel. A contratação deve funcionar de ponta a ponta sem alguém executar manualmente o provisionamento para cada venda.

Os passos abaixo são uma proposta técnica para implementar esse requisito. Ainda não foram entregues. Os nomes das novas rotas e tabelas podem mudar conforme o código.

### 7.1. Entrada e cadastro

- Substituir o destino final de contratação por uma tela própria, por exemplo `/contratar`, acessível pelos botões da home. Manter WhatsApp como contato opcional. Restringir o checkout aos hosts comerciais. O roteador genérico hoje pode carregar páginas públicas em subdomínios de hotéis.
- Manter o estilo da marca e uma sequência curta, adaptada para celular. Mostrar etapas, valor mensal, resumo, possibilidade de voltar e mensagens de erro em pt-BR. Evitar perder dados já válidos.
- Buscar o plano ativo no servidor e usar seu preço na home, no resumo e na assinatura. Nunca confiar no valor enviado pelo navegador.
- Coletar nome do estabelecimento, responsável, e-mail, telefone e documento conforme necessário. Definir como será criado o acesso do dono. No fluxo local, considerar solicitar CPF do administrador, senha e confirmação e conservar apenas o hash em um registro protegido e temporário. O CNPJ do hotel não substitui o CPF exigido pelo administrador. Uma alternativa futura é convite de ativação de uso único.
- Validar campos no navegador e novamente no servidor. Usar sessão vinculada à contratação, CSRF, consultas preparadas, limites de tentativas e respostas sem segredos. Não transportar CPF, senha ou identificadores de autorização na URL.

### 7.2. Escolha do subdomínio

- Sugerir um endereço a partir do nome, permitir editar e mostrar o endereço final completo. Normalizar e validar conforme a seção 4. Tratar nomes reservados e colisões, sugerindo alternativas.
- A consulta visual de disponibilidade não garante a posse do endereço. Garantir unicidade na gravação e tratar duas pessoas tentando comprar o mesmo endereço. Preservar os dados já existentes e os endereços de clientes ativos ou suspensos.
- Prever reserva temporária e expiração para contratação abandonada. Hoje `hoteis.subdominio` é único e não há expiração automática. Definir uma política de expiração antes de criar bloqueios permanentes. Não apagar registros pagos ou dados de clientes para reciclar endereços.

### 7.3. Pedido e pagamento fictício

- Gravar pedido, vínculo do hotel, assinatura pendente e pagamento pendente com referência única. Uma contratação precisa ser retomável e protegida contra duplicidade. Usar transações para operações centrais relacionadas.
- Criar um provedor simulado explicitamente identificado, por exemplo `simulado`, habilitado por configuração de desenvolvimento. Exibir **“Pagamento simulado — nenhuma cobrança real será feita”**. Não pedir dados bancários, cartão real ou chaves de um gateway. Não usar confirmação de pagamento por simples parâmetro de URL.
- Disponibilizar aprovação simulada e caminho de recusa ou cancelamento com nova tentativa. Pagamento recusado, cancelado ou pendente não libera hotel, banco operacional ou acesso.
- Na aprovação, validar pedido, valor, plano e vínculo no servidor. Registrar confirmação e evento uma única vez, ativar a assinatura e calcular início e próximo vencimento mensal. Repetir o clique ou atualizar a página não pode duplicar cobranças, contratos, usuários ou avanço de vencimento.
- Extrair regras comuns com `admin/pages/central/actions.php` onde fizer sentido. Separar pagamento de provisionamento para substituir o simulador futuramente por um gateway com confirmação autenticada.
- Identificar simulações claramente na central. Evitar tratá-las como receita real em indicadores, gráficos e CSV. As consultas atuais de faturamento contam pagamentos confirmados independentemente do provedor. Adaptá-las antes de misturar simulações com eventos reais.

### 7.4. Ativação, acesso e recuperação

- Uma opção é registrar trabalho pendente na confirmação e processar por rotina CLI local com privilégios mínimos, iniciada junto ao ambiente ou por mecanismo equivalente. A página de sucesso pode acompanhar o andamento pelo identificador seguro do pedido. Manter a credencial administrativa do MySQL fora do processo HTTP. Não expor `provisionar.php` como endpoint nem montar comandos de shell com dados enviados pelo usuário.
- Reaproveitar o bloqueio e a chave existentes. Tornar cada passo retomável, inclusive após falha na criação do usuário, arquivo de segredo, banco, tabelas ou concessão de permissões.
- Criar no banco do novo hotel exatamente um primeiro administrador com nome, e-mail, CPF, perfil `admin` e senha protegida ou ativação segura. Não criar nova conta na central, não usar conta de demonstração e não sobrescrever senhas em reprocessamentos.
- Somente marcar a implantação como pronta depois que existirem estrutura, credencial funcional, configuração inicial do site e acesso do proprietário. Tratar também ativações antigas incompletas, pois hoje há retorno antecipado para hotel ativo.
- A página inicial deve existir automaticamente com um modelo editável. Decidir como oferecer uma página inicial útil sem publicar fotos, valores, horários ou depoimentos fictícios. Disponibilizar prévia e orientação clara de publicação. Manter espécies e horários fechados até o dono configurá-los.
- Mostrar sucesso com endereço do site, botão **Acessar meu painel** e próximos passos para configurar marca, WhatsApp, espécies, capacidade, preços e horários. Se usar login automático entre hosts, usar passagem segura de uso único e curta duração. Não compartilhar sessão administrativa entre hotéis.
- Se o pagamento for aprovado e a implantação falhar, exibir “Pagamento aprovado, ativação em andamento”, registrar a falha de forma segura, permitir retomar e mostrar a pendência na central. Nunca pedir um segundo pagamento para corrigir falha técnica.

### 7.5. Endereços locais e publicação futura

O servidor atual aceita somente `127.0.0.1:8764` e a resolução de hotéis em `config/database.php` espera `*.hotelpetmix.com.br`. **Cadastrar uma linha em `hoteis` não cria DNS nem torna o site acessível localmente.** Implementar uma forma de navegar pelo hotel recém-criado em desenvolvimento, separada de `hpmdemo`. Uma opção é uma rota local com o subdomínio como segmento validado e contexto do hotel resolvido na central.

Se optar por rotas locais, revisar o roteador de runtime, `index.php`, `BASE_URL`, `ADMIN_BASE_URL`, links, assets, chamadas de login e serviços, cookies, sessões, mídia e proteção dos endpoints. Garantir que a escolha do hotel seja validada em toda requisição. Nunca aceitar nome de banco ou credenciais vindos do cliente. Não usar o acesso livre da demonstração para contornar autenticação.

Em produção ainda é necessário verificar disponibilidade do domínio, DNS curinga, HTTPS para os subdomínios, configuração do servidor, capacidade da hospedagem de criar bancos e usuários, execução do processamento em segundo plano, armazenamento de segredos e backups. Não presumir que esses recursos ou o domínio estejam configurados. Não publicar o simulador como se fosse um gateway real.

### 7.6. Critérios para o proprietário validar

- [ ] Os botões de contratação levam ao checkout e mostram o preço correto.
- [ ] Endereços duplicados, inválidos ou reservados são recusados com orientação clara.
- [ ] Pagamento recusado não permite entrar no hotel. É possível tentar novamente.
- [ ] Uma aprovação cria exatamente um hotel, assinatura, pagamento, banco, usuário técnico, site e administrador.
- [ ] Recarregar, reenviar ou retomar o pedido não duplica recursos ou altera indevidamente a próxima mensalidade.
- [ ] O dono consegue abrir o painel com seu acesso e personalizar o site sem intervenção da equipe.
- [ ] Dois hotéis recém-criados não compartilham usuários, sessões, tutores, pets, reservas, arquivos ou financeiro.
- [ ] A central mostra cliente, contrato, pagamento fictício identificado e situação real da implantação.
- [ ] O fluxo funciona no celular e no desktop, do cadastro até o painel, sem cobrar dinheiro real.

## 8. Pendências posteriores e cuidados de manutenção

- Gateway real, confirmação por evento autenticado, renovação recorrente, inadimplência e política de suspensão automática. O fluxo comercial simulado vem primeiro.
- Recuperação de senha, notificações e boas-vindas por e-mail, possíveis integrações com WhatsApp, termos de uso, privacidade, gestão de backups e revisão antes de publicar.
- Melhorias cogitadas para os hotéis incluem relatórios de ocupação e financeiro, histórico detalhado por pet, vacinação e medicamentos. Não assumir que já estão prontas ou que fazem parte do checkout.
- O projeto contém `database/testar.php` para verificações locais com bancos temporários, `database/demo.php` para criação inicial da demonstração e `database/provisionar.php` para implantação. Esses scripts alteram o ambiente. Não tratá-los como consultas de leitura nem executar novamente a demo sobre um banco existente.
- Verificações anteriores cobriram parte do isolamento, regras de reserva e fluxo do tutor. Isso não comprova o estado de uma versão nova. O proprietário prefere realizar os testes. A central e o futuro checkout ainda precisam da sua validação.
- Atualizar esta memória quando solicitado, distinguindo decisões do proprietário, funcionalidades entregues, propostas técnicas e pendências. Nunca incluir senhas, chaves, tokens, documentos pessoais reais ou dados de clientes.
