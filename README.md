# Meu Fichário

Sistema web para gerenciamento de uma revendedora de cosméticos, desenvolvido em PHP 8+ e MySQL.

## Requisitos
- PHP 8.0 ou superior (com PDO MySQL)
- MySQL 5.7+ ou MariaDB
- Apache (XAMPP, WAMP ou similar)

## Instalação
1. Copie a pasta `meu_fichario` para `htdocs` (XAMPP) ou para a raiz pública do seu servidor.
2. Abra o phpMyAdmin e importe `banco_fichario_revendedora.sql`.
3. Edite `config.php` e informe host, banco, usuário e senha do MySQL.
4. Acesse `http://localhost/meu_fichario/setup.php` e crie o primeiro administrador.
5. **Exclua `setup.php` do servidor** depois de criar o usuário.
6. Acesse `http://localhost/meu_fichario/index.php`.

## Estrutura
- `index.php`: autenticação, navegação e módulos.
- `config.php`: conexão PDO.
- `functions.php`: funções auxiliares, sessão e proteção CSRF.
- `sale_save.php`: gravação transacional da venda e de todos os itens.
- `assets/style.css`: identidade visual responsiva.
- `assets/app.js`: busca nas tabelas e interação do formulário de vendas.
- `banco_fichario_revendedora.sql`: estrutura completa do banco para instalação nova.\n- `atualizar_configuracoes_financeiras.sql`: migração para bancos já existentes.
- `adicionar_retiradas.sql`: migração para habilitar o registro de retiradas em bancos já existentes.
- `adicionar_boletos_marcas.sql`: migração para habilitar as contas a pagar das marcas em bancos já existentes.

## Módulos incluídos
Dashboard, clientes, marcas, produtos, vendas completas com vários itens por pedido, financeiro/pagamentos recebidos, boletos a pagar das marcas com alertas de vencimento, anotações e usuários.

## Observações importantes
- O banco original foi mantido como base.
- O cadastro de venda grava o cabeçalho e todos os itens em uma única transação. Se algum item for inválido, a venda inteira é cancelada.
- O percentual de lucro é obtido no servidor a partir da marca do produto e gravado como histórico em cada item.
- O detalhe da venda apresenta total, lucro bruto, retirada percentual, reserva personalizada e lucro restante. A retirada e a reserva são exibidas usando as configurações financeiras atuais.
- O sistema usa `password_hash()` e `password_verify()` para senhas e consultas preparadas via PDO.
- Configure HTTPS, backups e permissões adequadas antes de publicar na internet.


## Preferências financeiras
O módulo **Configurações financeiras** salva as escolhas:
- **Cálculo de lucro: marca** — utiliza o percentual de lucro da marca associado ao item da venda.
- **Retirada: percent** — calcula a retirada como percentual do lucro; configure o percentual desejado na tela.
- **Reserva: custom** — utiliza um valor fixo personalizado em reais; configure o valor desejado na tela.

Em uma instalação existente, importe `atualizar_configuracoes_financeiras.sql` no banco `fichario_revendedora` antes de abrir a nova tela. Os parâmetros de retirada e reserva começam em zero, pois nenhum valor foi informado.


## Como cadastrar uma venda
1. Cadastre ao menos um cliente em **Clientes**.
2. Cadastre as marcas e informe o percentual de lucro de cada uma em **Marcas**.
3. Cadastre os produtos em **Produtos**, vinculando cada um à sua marca e informando o preço padrão.
4. Acesse **Vendas > + Nova venda**, selecione cliente, data e adicione um ou mais produtos.
5. Ajuste quantidade, preço unitário e desconto de cada item. O sistema mostra uma prévia do total e do lucro.
6. Clique em **Salvar venda completa**. No histórico, use **Ver detalhes** para consultar os itens e a distribuição financeira.

O preço padrão do produto é carregado automaticamente, mas pode ser alterado na venda. O lucro usa o percentual cadastrado na marca aplicado ao valor líquido do item (quantidade × preço unitário − desconto).


## Filtro mensal e retiradas da revendedora
- O Dashboard abre por padrão no mês atual. Use o campo **Mês de referência** para consultar outro mês; indicadores, vendas recentes, ranking, aniversariantes e comparativo acompanham o mês selecionado.
- O comparativo sempre usa o mês imediatamente anterior ao mês escolhido. O gráfico mostra os seis meses que terminam no mês selecionado.
- A agenda de contas vencidas/a vencer e o saldo geral dos clientes continuam sendo uma visão da carteira, sem serem escondidos pelo filtro mensal.
- Em **Minha retirada**, a revendedora registra cada retirada que realmente realizou, com data, valor e observação. O valor sugerido é calculado pelo percentual configurado sobre o lucro bruto do mês.
- O sistema soma as retiradas registradas e apresenta o lucro restante depois das retiradas e da reserva. Não realiza transferência bancária.
- O sistema impede registrar retirada acima do lucro disponível depois da reserva. Para usar a função em banco já existente, importe `adicionar_retiradas.sql` uma única vez.


## Boletos das marcas e notificações
- Em **Boletos das marcas**, cadastre cada cobrança informando a marca, descrição, valor e vencimento.
- O sistema classifica automaticamente os boletos como pendentes, vencidos ou pagos. Ao quitar, use **Marcar pago** e informe a data em que o pagamento foi realizado.
- A central de notificações destaca boletos vencidos e os que vencem nos próximos 7 dias.
- O botão **Ativar notificações** solicita permissão ao navegador. Os avisos do navegador são apresentados quando o Meu Fichário está aberto; notificações automáticas com o sistema fechado exigem um serviço de push/cron configurado no servidor.
- O sistema registra a baixa do boleto, mas não realiza pagamento bancário nem substitui o aplicativo ou internet banking da marca.
- Em uma instalação já existente, importe `adicionar_boletos_marcas.sql` uma única vez no banco `fichario_revendedora`. Em uma instalação nova, a tabela já está no arquivo `banco_fichario_revendedora.sql`.
