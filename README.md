# Meu Fichário

Sistema web para gerenciamento de uma revendedora de cosméticos, desenvolvido em PHP 8+ e MySQL.

## Requisitos
- PHP 8.0 ou superior (com PDO MySQL)
- MySQL 5.7+ ou MariaDB
- Apache com `mod_rewrite` (XAMPP, WAMP ou similar)

## Instalação
1. Copie o projeto para `htdocs` (XAMPP) ou para o seu servidor.
2. Crie o banco e importe `database/banco_fichario_revendedora.sql` (phpMyAdmin).
3. Copie `.env.example` para `.env` e informe host, banco, usuário e senha (`DB_*`).
4. Acesse o sistema:
   - **Recomendado:** aponte o DocumentRoot / virtual host para a pasta `public/`.
   - No XAMPP sem virtual host, `http://localhost/<pasta-do-projeto>/` já funciona pelo `.htaccess` da raiz.
5. Abra `/setup` e crie o primeiro administrador. Depois disso a rota fica bloqueada automaticamente.

## Arquitetura (MVC)
```
public/                 único diretório exposto na web
  index.php             front controller (todas as requisições passam por aqui)
  assets/               style.css, app.js, boletos.js
app/
  Core/                 Router, Controller, Model, View, Database, Auth, Csrf, Flash, Env, ErrorHandler
  Controllers/          recebem a requisição, chamam Models/Services e escolhem a View
  Models/               acesso ao banco (PDO + consultas preparadas), uma classe por tabela/entidade
  Services/             regras de negócio: FinanceiroService (lucro, reserva, retirada) e DashboardService
  Views/                templates PHP (layouts/, partials/ e uma pasta por módulo)
  helpers.php           e(), money(), url(), asset(), csrf_field(), icon()...
config/                 pages.php (títulos), navigation.php (menu), icons.php
routes/web.php          tabela de rotas
database/               scripts SQL (instalação nova e migrações)
storage/logs/           app_errors.log
bootstrap.php           autoload, .env, tratamento de erros e sessão
```

### Rotas
| Método | Rota | Ação |
|---|---|---|
| GET/POST | `/login`, `/logout`, `/setup` | autenticação e configuração inicial |
| GET | `/dashboard?mes=AAAA-MM` | painel mensal |
| POST | `/dashboard/retirada` | registrar retirada da comissão do mês |
| GET, POST | `/clientes`, `/clientes/salvar`, `/clientes/{id}/excluir` | clientes |
| GET, POST | `/marcas`, `/marcas/salvar`, `/marcas/{id}/excluir` | marcas |
| GET, POST | `/produtos`, `/produtos?editar={id}`, `/produtos/salvar`, `/produtos/{id}/excluir` | produtos (cadastro e edição) |
| GET, POST | `/vendas`, `/vendas/nova`, `/vendas/{id}`, `POST /vendas` | vendas (gravação transacional) |
| GET, POST | `/financeiro`, `/financeiro/pagamentos` | pagamentos recebidos |
| GET, POST | `/boletos`, `/boletos/{id}/pagar`, `/boletos/{id}/desfazer` | boletos das marcas |
| GET, POST | `/anotacoes` | anotações |

### Como adicionar uma nova tela
1. Crie o Model em `app/Models/` (consultas) e, se houver regra de negócio, um Service.
2. Crie o Controller em `app/Controllers/` e registre as rotas em `routes/web.php`.
3. Crie a view em `app/Views/<modulo>/` e inclua título/menu em `config/pages.php` e `config/navigation.php`.

## Migrações
- `database/adicionar_retiradas.sql`: tabela de retiradas.
- `database/adicionar_boletos_marcas.sql`: contas a pagar das marcas.

## Módulos incluídos
Dashboard, clientes, marcas, produtos (com edição), vendas completas com vários itens por pedido, financeiro/pagamentos recebidos, boletos a pagar das marcas com alertas de vencimento e anotações.

## Observações importantes
- O banco original foi mantido como base.
- O cadastro de venda grava o cabeçalho e todos os itens em uma única transação. Se algum item for inválido, a venda inteira é cancelada.
- O percentual de lucro é obtido no servidor a partir da marca do produto e gravado como histórico em cada item.
- O detalhe da venda apresenta os itens, o total e a comissão da venda.
- O sistema usa `password_hash()` e `password_verify()` para senhas e consultas preparadas via PDO.
- Configure HTTPS, backups e permissões adequadas antes de publicar na internet.


## Como cadastrar uma venda
1. Cadastre ao menos um cliente em **Clientes**.
2. Cadastre as marcas e informe o percentual de lucro de cada uma em **Marcas**.
3. Cadastre os produtos em **Produtos**, vinculando cada um à sua marca e informando o preço padrão.
4. Acesse **Vendas > + Nova venda**, selecione cliente, data e adicione um ou mais produtos.
5. Ajuste quantidade, preço unitário e desconto de cada item. O sistema mostra uma prévia do total e do lucro.
6. Clique em **Salvar venda completa**. No histórico, use **Ver detalhes** para consultar os itens e a distribuição financeira.

O preço padrão do produto é carregado automaticamente, mas pode ser alterado na venda. O lucro usa o percentual cadastrado na marca aplicado ao valor líquido do item (quantidade × preço unitário − desconto).


## Dashboard: indicadores do mês
Tudo respeita o filtro **Mês de referência** (abre no mês atual).
1. **Total vendido**: soma de todas as vendas do mês (R$).
2. **Comissão**: soma da comissão de todas as marcas (cada item usa o % da marca gravado na venda).
3. **Retirado da comissão**: soma das retiradas registradas no mês (não pode passar da comissão).
4. **Saldo sem a comissão**: total vendido − comissão.
5. **Vendas por marca**: vendas, itens, valor vendido e comissão por marca, com gráfico; a aba *Produtos vendidos* lista cada item do mês.
7. **Boletos pagos**: boletos com data de pagamento dentro do mês.
8. **Sobra após os boletos**: saldo sem a comissão − boletos pagos.

## Boletos das marcas e notificações
- Em **Boletos das marcas**, cadastre cada cobrança informando a marca, descrição, valor e vencimento.
- O sistema classifica automaticamente os boletos como pendentes, vencidos ou pagos. Ao quitar, use **Marcar pago** e informe a data em que o pagamento foi realizado.
- A central de notificações destaca boletos vencidos e os que vencem nos próximos 7 dias.
- O botão **Ativar notificações** solicita permissão ao navegador. Os avisos do navegador são apresentados quando o Meu Fichário está aberto; notificações automáticas com o sistema fechado exigem um serviço de push/cron configurado no servidor.
- O sistema registra a baixa do boleto, mas não realiza pagamento bancário nem substitui o aplicativo ou internet banking da marca.
- Em uma instalação já existente, importe `adicionar_boletos_marcas.sql` uma única vez no banco `fichario_revendedora`. Em uma instalação nova, a tabela já está no arquivo `banco_fichario_revendedora.sql`.
