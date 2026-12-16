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

### Reexecução e recuperação

Em uma instalação completa, o comando verifica a estrutura e as conexões sem recriar os bancos. Se encontrar apenas parte dos bancos, usuários ou arquivos de credenciais, ele interrompe a execução. Alterações de estrutura no MariaDB podem persistir após uma falha. Preserve os dados e as credenciais, confira o erro e restaure o conjunto a partir de backup quando necessário. A etapa 003 atualiza somente a central e preserva os hotéis já contratados.
