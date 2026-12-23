# Carteira interna de homologação

O ambiente interno_sandbox usa a credencial de homologação da central quando o hotel ativo não possui uma chave própria. O saldo fica no banco do hotel. O sistema reserva o valor mais R$ 1 antes de enviar o Pix. O estado DONE efetiva o débito. FAILED ou CANCELLED liberam a reserva. Se a resposta for incerta, conferir a operação no Asaas antes de repetir.

## Configuração

- Manter em hotelpetmix-runtime/secrets/saque-sandbox.json, fora do diretório público, os campos assinatura (32 bytes aleatórios em hexadecimal) e token_hash (SHA-256 hexadecimal do token exclusivo da autorização). A instalação de testes e o servidor do webhook precisam compartilhar a assinatura. Nunca usar a chave de API como token.
- Configurar /asaas/autorizar-sandbox na validação de saques via API apenas no Sandbox. O Asaas consulta essa rota para todas as saídas da conta via API. Operações sem assinatura do HotelPetMix são recusadas. A autorização vale dez minutos. A pasta privada saques-sandbox guarda o vínculo entre referência e transferência para impedir reutilização.
- Configurar /asaas/webhook para as notificações de pagamento e TRANSFER_DONE, TRANSFER_FAILED e TRANSFER_CANCELLED. Esse endpoint usa outro token. As notificações alcançam somente os bancos da instalação que recebe o webhook.
- Para reconciliar o XAMPP, executar php database/conciliar_hoteis.php ou usar Atualizar no extrato. Executar php database/testar_pagamentos.php para validar as regras sem chamar o provedor.

O fluxo de autorização automática é exclusivo do Sandbox. O código não habilita saques automáticos da conta real.
