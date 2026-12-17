# HotelPetMix

## Instalar os bancos no XAMPP local

1. Coloque o projeto em `C:\xampp\htdocs\hotelpetmix`, diretamente em `htdocs`, para que as credenciais fiquem fora da pasta pública.
2. Inicie **MySQL** no painel do XAMPP. A instalação usa o MariaDB local em `127.0.0.1:3306` e PHP CLI 8.3 ou superior com `pdo_mysql`.
3. No PowerShell, execute na raiz do projeto com o PHP do ambiente HotelPetMix ou ajuste o caminho para seu PHP.

```powershell
Set-Location C:\xampp\htdocs\hotelpetmix
& C:\xampp\hotelpetmix-runtime\php\php.exe database\migrate.php
```

Com PHP no PATH, basta executar `php database/migrate.php`. O instalador usa a conta local `root` sem senha por padrão. Se o XAMPP tiver senha ou outra conta administrativa, defina `HPM_INSTALL_USER` e `HPM_INSTALL_PASSWORD` apenas na sessão do instalador. A conta precisa poder consultar usuários, criar bancos, tabelas, rotinas, gatilhos e usuários e conceder as permissões necessárias.

Confira no [phpMyAdmin](http://localhost/phpmyadmin/) os bancos `hotelpetmix` (central e plano de R$ 29,90), `hotelpetmix_modelo` (referência) e `hpmdemo` (dados fictícios). A instalação cria as contas técnicas e grava senhas aleatórias em `C:\xampp\hotelpetmix-runtime\secrets`. Restrinja o acesso a essa pasta. A conta da fila pode criar usuários e administrar os bancos dos hotéis. Use este instalador somente no ambiente local.

A migração inicial não instala o PHP e não inicia o servidor nem a fila. Consulte [a memória do projeto](memoriaprojeto.md) para configurar o runtime e iniciar a aplicação.

### Primeiro administrador da central

Para instalar com administrador ou concluir o cadastro em uma instalação existente, execute na raiz do projeto pelo PowerShell.

```powershell
.\database\admin.ps1 -Php C:\xampp\hotelpetmix-runtime\php\php.exe
```

Informe nome completo, CPF (opcional na instalação via CLI) e senha de 12 a 72 bytes. Confirme o e-mail sugerido com Enter ou digite outro. A senha fica oculta durante a digitação. O script chama a migração e limpa as variáveis de cadastro ao sair. Acesse [a central](http://127.0.0.1:8764/admin/central) com o servidor iniciado.

Para automatizar, forneça `HPM_ADMIN_NAME`, `HPM_ADMIN_CPF`, `HPM_ADMIN_PASSWORD` e, opcionalmente, `HPM_ADMIN_EMAIL` ao processo PHP. Sem a variável de senha, a etapa 002 é pulada. Uma conta administrativa existente nunca é substituída. As contas dos hotéis são independentes.

### Pagamento demo local

Execute `php database/migrate.php` também em instalações existentes para aplicar a etapa 003. Na central, abra **Pagamentos → Pagamento demo**. O modo inicia ativo em localhost e na porta 8764. Clique em **Contratar**, preencha os dados de teste, revise e confirme a simulação. A aprovação cria um hotel persistente e não gera cobrança real nem receita no faturamento. A fila de ativações e o roteador em `127.0.0.1:8764` precisam estar rodando para liberar e acessar o hotel.

### Configurações gerais

Execute `php database/migrate.php` antes de usar esta versão. A etapa 004 cria a tabela de preferências. Abra [Configurações da central](http://localhost/hotelpetmix/admin/central?secao=configuracoes) após entrar como administrador. As opções de SMTP, provedor de pagamento real e backups guardam preferências para integrações futuras.

### Pagamento Asaas (Pix e cartão)

Execute `php database/migrate.php` para aplicar a etapa 005. Ela adiciona os campos do Asaas aos pedidos de contratação. O sistema começa em **homologação**, o sandbox do Asaas, sem cobrança real.

1. Copie `database/runtime/asaas.exemplo.json` para `C:\xampp\hotelpetmix-runtime\secrets\asaas.json`. Nunca coloque esse arquivo no Git.
2. Preencha `api_key` com a chave de cada conta: `$aact_hmlg_...` para o sandbox e `$aact_prod_...` para a produção. Preencha `webhook_token` com um texto aleatório de 16 caracteres ou mais, diferente em cada ambiente.
3. Na central, abra **Configurações → Métodos de pagamento**. Escolha **Asaas** em Provedor de pagamento e salve. O cartão do Asaas mostra o ambiente em uso e a situação das chaves.
4. Para cobrar de verdade, use **Usar produção** no mesmo cartão. O botão só fica disponível com uma chave de produção válida. Voltar para homologação é sempre possível.
5. Em cada conta do Asaas, cadastre o webhook `https://hotelpetmix.com.br/asaas/webhook` com o token do ambiente e os eventos `PAYMENT_CONFIRMED`, `PAYMENT_RECEIVED`, `PAYMENT_OVERDUE` e `PAYMENT_REFUNDED`.

Reinicie o `iniciar.cmd` depois de atualizar, para a fila carregar o código novo. Pagamentos de homologação não entram no faturamento da central.

### Reexecução e recuperação

Em uma instalação completa, o comando verifica a estrutura e as conexões sem recriar os bancos. Se encontrar apenas parte dos bancos, usuários ou arquivos de credenciais, ele interrompe a execução. Alterações de estrutura no MariaDB podem persistir após uma falha. Preserve os dados e as credenciais, confira o erro e restaure o conjunto a partir de backup quando necessário. A etapa 003 atualiza somente a central e preserva os hotéis já contratados.

## Recebimentos de hospedagens

Aplique `php database/migrate.php` para atualizar as bases existentes até a etapa 010, incluindo os pacotes de assinatura e as tarifas. Acesse o [painel de demonstração](http://127.0.0.1:8764/admin/demo#carteira) e a [vitrine](http://127.0.0.1:8764/demo). Em modo demo todos os valores são fictícios. O cadastro de preços mantém o campo original de diária como preço Pix. O preço de cartão é opcional.

A integração das hospedagens exige credenciais por estabelecimento, independentes da assinatura da plataforma. Consulte a seção 9 de [memoriaprojeto.md](memoriaprojeto.md) antes de configurar a homologação, a conciliação e o repasse de tarifas. Os pagamentos externos ainda não foram homologados.
