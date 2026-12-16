param([string]$Php = 'php')
$ErrorActionPreference = 'Stop'
try {
    $env:HPM_ADMIN_NAME = Read-Host 'Nome completo'
    $env:HPM_ADMIN_CPF = Read-Host 'CPF (opcional para administrador geral)'
    $env:HPM_ADMIN_EMAIL = Read-Host 'E-mail (Enter para erikprimao@gmail.com)'
    $senha = Read-Host 'Senha do administrador' -AsSecureString
    if (!$senha.Length) { throw 'Informe a senha.' }
    $env:HPM_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $senha).Password
    & $Php "$PSScriptRoot\migrate.php"
    if ($LASTEXITCODE -ne 0) { throw 'Verifique a mensagem da migracao.' }
} finally {
    if ($senha) { $senha.Dispose() }
    foreach ($key in 'HPM_ADMIN_PASSWORD','HPM_ADMIN_CPF','HPM_ADMIN_NAME','HPM_ADMIN_EMAIL') {
        Remove-Item -LiteralPath "Env:$key" -ErrorAction SilentlyContinue
    }
}
