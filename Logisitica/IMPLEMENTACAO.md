# Adequações aos requisitos da Logística

Implementação dos quatro itens solicitados em `requisitos.txt`.

## 1. Centro de custo por setor + geral

- A tabela `centros_de_custo` ganhou o campo `sigla`.
- Foram cadastrados os setores da aba **TOT (Saída por Departamento)** da
  planilha, além de um centro de custo **Geral**:

  | Sigla | Nome |
  |---|---|
  | GERAL | Geral |
  | CTPG | Contas a Pagar |
  | COB | Cobrança |
  | DP | Departamento Pessoal |
  | RH | Recursos Humanos |
  | TI | Tecnologia da Informação |
  | LOG | Logística |
  | COND | Condomínio |
  | FILIAL | Filial |
  | LOC | Locação |
  | CONT | Contabilidade |
  | OUTROS | Outros |

- As telas de cadastro/edição de centro de custo agora permitem informar a
  sigla, e a listagem mostra a sigla ao lado do nome.
- O centro **Geral** deve ser usado para despesas que não pertencem a um setor
  específico.

## 2. Notificação por e-mail ao abrir requisição

- Ao cadastrar uma requisição, o sistema envia um e-mail em HTML com os dados
  da solicitação (número, data, solicitante, centro de custo e itens).
- Destinatários: todos os usuários `admin` e `estoquista` cadastrados e também
  o solicitante (confirmação). É possível incluir uma caixa específica (ex.:
  logística) pela opção `MAIL_NOTIFY_EXTRA`.
- O envio usa SMTP via PHPMailer (biblioteca incluída em `includes/phpmailer`).
- As credenciais ficam em `includes/config_local.php`. Use
  `includes/config_local.example.php` como modelo.
- Uma falha no envio de e-mail **não impede** o registro da requisição; a falha
  é gravada em `logs/mail.log`.

## 3. Exclusão de itens

- A listagem de itens ganhou o botão **Excluir** (com confirmação).
- A exclusão é lógica: o item é marcado com `ativo = 0` e deixa de aparecer
  nas listas, no cadastro de entradas/saídas e nas novas requisições.
- O histórico de requisições e saídas já registradas é preservado.
- Apenas administradores e estoquistas podem excluir itens.

## 4. Quantidade efetivamente liberada

- A tabela `requisicao_itens` ganhou o campo `quantidade_liberada`.
- Na tela **Gerenciar Requisições**, o botão **Liberar** abre uma janela com
  cada item da requisição, mostrando quantidade solicitada, estoque disponível
  e um campo para informar a quantidade efetivamente liberada.
- O sistema valida:
  - quantidade liberada maior ou igual a zero;
  - quantidade liberada menor ou igual à solicitada;
  - quantidade liberada menor ou igual ao estoque disponível;
  - pelo menos uma quantidade maior que zero na requisição.
- As saídas e a baixa de estoque usam a quantidade liberada, não a solicitada.
- O solicitante vê a quantidade solicitada e a liberada em **Minhas
  Requisições**.
- A tela **Gerenciar Requisições** também mostra as últimas requisições
  processadas, com as quantidades solicitadas e liberadas.

## Como aplicar no banco existente

Execute uma única vez o script:

```bash
mysql -u USUARIO -p NOME_DO_BANCO < migrations/2026_12_03_requisitos_logistica.sql
```

Em instalações novas, o arquivo `u439262836_acirestoque.sql` já está
atualizado com todos os campos e cadastros.

## Configuração do e-mail

1. Copie `includes/config_local.example.php` para `includes/config_local.php`
   (se ainda não existir).
2. Preencha `MAIL_USER`, `MAIL_PASS` e `MAIL_FROM` com a caixa de e-mail usada
   pela hospedagem. Na Hostinger, use em `MAIL_FROM` **o mesmo endereço
   autenticado em `MAIL_USER`** (ou um endereço do mesmo domínio); remetentes
   de outro domínio costumam ser recusados.
3. Os valores padrão usam `smtp.hostinger.com`, porta `465` e conexão `ssl`.
   Para a porta `587`, defina `MAIL_SECURE` como `tls`.
4. Opcional: informe destinatários extras em `MAIL_NOTIFY_EXTRA`, separados
   por vírgula.
5. Para desligar as notificações temporariamente:
   `define('MAIL_ENABLED', false);`.
6. Recomendado: defina `APP_URL` com a URL pública do sistema
   (ex.: `https://seudominio.com.br/acirestoque`). Ela é usada nos links dos
   e-mails, inclusive no link de redefinição de senha, e evita que o endereço
   dependa do cabeçalho `Host` da requisição.

### Diagnóstico de e-mails

Para testar a configuração no servidor de produção, execute pelo terminal:

```bash
php tools/testar_email.php seu-email@dominio.com
```

O script mostra a configuração usada (sem a senha), a conversa com o servidor
SMTP e o resultado final. As credenciais são omitidas da saída.

Falhas também ficam registradas em `logs/mail.log`. Exemplo real:

```text
Falha no envio SMTP para estoquista@example.com: ... Recipient domain is
reserved for documentation (RFC 2606) and cannot receive mail ... SMTP code: 554
```

Observações importantes:

- O envio é feito **um destinatário por vez**. Assim, um e-mail inválido
  (por exemplo, um usuário de teste `@example.com`) não impede a notificação
  dos demais.
- Remova ou atualize usuários de teste com `@example.com`; a Hostinger recusa
  esses domínios com erro `554`.
- Confira também a pasta de **spam** e o log de e-mails do painel da
  hospedagem.
- `MAIL_FROM` diferente de `MAIL_USER` pode ser recusado pelo servidor.

### Permissões no servidor

O arquivo `includes/config_local.php` precisa ser **legível pelo usuário do
Apache/PHP** (normalmente `www-data`). Se ele estiver com permissão `600` e
pertencer a outro usuário, páginas que carregam o mailer retornam erro 500.

Exemplo no servidor Linux:

```bash
# mantém o arquivo restrito, mas libera leitura para o Apache
setfacl -m u:www-data:r includes/config_local.php

# ou, se preferir grupo:
sudo chgrp www-data includes/config_local.php
sudo chmod 640 includes/config_local.php
```

A pasta `logs/` também precisa permitir escrita pelo Apache, para registrar
falhas de envio:

```bash
mkdir -p logs
setfacl -m u:www-data:rwx logs
setfacl -m d:u:www-data:rwx logs
```


## Padronização visual

- O sistema passou a usar o design system de `styles/style.css` (mesmo padrão
  dos outros sistemas): barra superior, menu, cards, formulários, tabelas,
  botões e tela de login.
- O arquivo `assets/css/style.css` contém apenas a camada de compatibilidade
  com os componentes Bootstrap usados nas telas (modais, grids e utilitários),
  sem alterar o `styles/style.css` original.
- As telas de login, recuperação e redefinição de senha usam o layout de
  autenticação centralizado (`body.auth`).
- As listagens usam o contêiner `.table-wrap`, que permite rolagem horizontal
  em telas pequenas.
- As mensagens de sucesso/erro aparecem dentro do layout, no padrão de alertas
  do design system, e os cadastros redirecionam para a listagem após salvar
  (evitando reenvio do formulário ao atualizar a página).

