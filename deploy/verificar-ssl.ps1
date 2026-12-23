$ErrorActionPreference = 'Stop'
$secret = Join-Path (Split-Path (Split-Path $PSScriptRoot)) '../hotelpetmix-runtime/secrets/ssl-monitor.dpapi'
$key = ConvertTo-SecureString (Get-Content -LiteralPath $secret -Raw).Trim()
$headers = @{ 'X-Hpm-Monitor' = [Net.NetworkCredential]::new('', $key).Password }
try {
    $jobs = Invoke-RestMethod -Uri 'https://hotelpetmix.com.br/monitor-ssl' -Method Post -Headers $headers -MaximumRedirection 0 -TimeoutSec 60
    if ($jobs.ambiente -notin 'producao','homologacao' -or $null -eq $jobs.pedidos) { throw 'Resposta inválida.' }
    $jobs | ConvertTo-Json -Depth 4 -Compress
} finally {
    $headers.Clear()
}
