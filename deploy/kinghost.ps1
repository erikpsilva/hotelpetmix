param([switch]$Publicar,[string[]]$Arquivos)
$ErrorActionPreference = 'Stop'
$old = $env:HOTELPETMIX_FTP_PASSWORD
try {
    $saved = Join-Path $PSScriptRoot "../../../hotelpetmix-runtime/secrets/kinghost-ftp.dpapi"
    if (!$old -and (Test-Path -LiteralPath $saved)) {
        $secret = ConvertTo-SecureString (Get-Content -LiteralPath $saved -Raw).Trim()
        $env:HOTELPETMIX_FTP_PASSWORD = [Net.NetworkCredential]::new("", $secret).Password
    } elseif (!$old) {
        $secret = Read-Host 'Senha FTP de hotelpetmix na KingHost' -AsSecureString
        $env:HOTELPETMIX_FTP_PASSWORD = [Net.NetworkCredential]::new('', $secret).Password
    }
    $mode = if ($Publicar) { '--publish' } else { '--check' }
    node --use-system-ca "$PSScriptRoot/kinghost.mjs" $mode @Arquivos
    if ($LASTEXITCODE -ne 0) { throw 'Falha na operação FTPS.' }
} finally {
    $env:HOTELPETMIX_FTP_PASSWORD = $old
    if ($secret) { $secret.Dispose() }
}
