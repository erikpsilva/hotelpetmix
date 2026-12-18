<?php
declare(strict_types=1);
require_once __DIR__.'/db_environment.php';

// Cliente mínimo da API v3 do Asaas para a assinatura da plataforma (MultiMix Store → hotel).
// Dois ambientes com chaves próprias: homologação (sandbox, padrão) e produção. O ativo é escolhido na central.
// Credenciais fora do Git, em hotelpetmix-runtime/secrets/asaas.json:
// {"homologacao":{"api_key":"$aact_hmlg_...","webhook_token":"..."},
//  "producao":{"api_key":"$aact_prod_...","webhook_token":"..."}}
// ou variáveis HOTELPETMIX_ASAAS_HOMOLOGACAO_KEY, ..._HOMOLOGACAO_WEBHOOK_TOKEN, ..._PRODUCAO_KEY, ..._PRODUCAO_WEBHOOK_TOKEN.

const ASAAS_AMBIENTES = [
    'homologacao' => ['nome' => 'Homologação', 'url' => 'https://api-sandbox.asaas.com/v3', 'prefixo' => '$aact_hmlg_'],
    'producao' => ['nome' => 'Produção', 'url' => 'https://api.asaas.com/v3', 'prefixo' => '$aact_prod_'],
];

function asaasArquivoSegredos(): string
{
    return hpmRuntimeDir().'/secrets/asaas.json';
}

// Situação das credenciais por ambiente, sem expor a chave: ['homologacao'=>['key'=>..., 'webhook_token'=>..., 'erro'=>...], ...]
function asaasCredenciais(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $file = asaasArquivoSegredos();
    $data = is_readable($file) ? json_decode((string)file_get_contents($file), true) : [];
    $data = is_array($data) ? $data : [];
    $cache = [];
    foreach (ASAAS_AMBIENTES as $ambiente => $info) {
        $bloco = is_array($data[$ambiente] ?? null) ? $data[$ambiente] : [];
        $sufixo = strtoupper($ambiente);
        $key = getenv("HOTELPETMIX_ASAAS_{$sufixo}_KEY") ?: ($bloco['api_key'] ?? '');
        $token = getenv("HOTELPETMIX_ASAAS_{$sufixo}_WEBHOOK_TOKEN") ?: ($bloco['webhook_token'] ?? '');
        $key = is_string($key) ? trim($key) : '';
        $erro = '';
        if ($key === '') {
            $erro = 'Chave não cadastrada.';
        } elseif (strlen($key) < 20) {
            $erro = 'Chave incompleta.';
        } else {
            // Chaves novas do Asaas indicam o ambiente no prefixo; impede usar a de produção no sandbox e vice-versa.
            foreach (ASAAS_AMBIENTES as $outro => $outroInfo) {
                if ($outro !== $ambiente && str_starts_with($key, $outroInfo['prefixo'])) {
                    $erro = 'Esta chave é de ' . $outroInfo['nome'] . '.';
                }
            }
        }
        $cache[$ambiente] = ['key' => $erro ? '' : $key, 'webhook_token' => is_string($token) ? trim($token) : '', 'erro' => $erro];
    }
    return $cache;
}

function asaasConfig(string $ambiente): ?array
{
    $cred = asaasCredenciais()[$ambiente] ?? null;
    if (!$cred || $cred['key'] === '') return null;
    return $cred + ['ambiente' => $ambiente, 'url' => ASAAS_AMBIENTES[$ambiente]['url']];
}

function asaasAlgumConfigurado(): bool
{
    foreach (array_keys(ASAAS_AMBIENTES) as $ambiente) if (asaasConfig($ambiente)) return true;
    return false;
}

// Pagamentos de homologação ficam com provedor próprio para não entrarem no faturamento da central.
function asaasProvedor(string $ambiente): string
{
    return $ambiente === 'producao' ? 'asaas' : 'asaas-homologacao';
}

final class AsaasErro extends RuntimeException
{
    public function __construct(string $mensagem, public readonly int $status = 0)
    {
        parent::__construct($mensagem, $status);
    }
}

function asaas(string $ambiente, string $metodo, string $caminho, ?array $corpo = null): array
{
    $config = asaasConfig($ambiente) ?? throw new AsaasErro('Pagamento online não configurado.');
    return asaasHttp($config,$metodo,$caminho,$corpo);
}

function asaasHttp(array $config,string $metodo,string $caminho,?array $corpo): array
{
    $curl = curl_init($config['url'] . $caminho);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: HotelPetMix',
            'access_token: ' . $config['key'],
        ],
    ]);
    // No Windows o PHP não traz lista de autoridades: usa a do sistema, sem desligar a verificação.
    if (PHP_OS_FAMILY === 'Windows') curl_setopt($curl, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    if ($corpo !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($corpo, JSON_THROW_ON_ERROR));
    $resposta = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $falha = curl_errno($curl);
    curl_close($curl);
    if ($resposta === false || $falha) {
        throw new AsaasErro('Não foi possível falar com o Asaas. Tente novamente em instantes.');
    }
    $json = json_decode((string)$resposta, true);
    if ($status >= 400 || !is_array($json)) {
        // Mensagens do Asaas são seguras para o usuário (ex.: cartão recusado). Nunca registrar o corpo enviado.
        $mensagem = in_array($status, [401, 403], true)
            ? 'Pagamento online indisponível no momento. Tente novamente mais tarde.'
            : ($json['errors'][0]['description'] ?? 'O Asaas recusou a operação.');
        error_log("HotelPetMix: Asaas $metodo " . strtok($caminho, '?') . " respondeu $status");
        throw new AsaasErro((string)$mensagem, $status);
    }
    return $json;
}

// Estados do Asaas que significam dinheiro garantido.
function asaasPago(string $status): bool
{
    return in_array($status, ['CONFIRMED', 'RECEIVED', 'RECEIVED_IN_CASH'], true);
}
