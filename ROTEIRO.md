# Albergue do Sr. Almeida: roteiro para a AV2

Sistema feito a partir do enunciado do albergue, com **HTML + JavaScript (XMLHttpRequest) + PHP (mysqli) + MySQL**.

## Como rodar

1. No XAMPP, ligue o **Apache** e o **MySQL**.
2. `http://localhost/phpmyadmin` → aba **Importar** → `sql/banco.sql` → **Executar**.
3. Copie a pasta `albergue` para `C:\xampp\htdocs\`.
4. Acesse `http://localhost/albergue/`.

---

## Do enunciado para o sistema

| O enunciado pede | Onde está |
|---|---|
| "Ver vagas" como primeira opção, com filtros de camas, banheiro e sol | `verVagas.html` + `api/VerVagas.php` |
| Mensagem quando não há vagas | `VerVagas.php` e `calcularReserva()` em `api/funcoes.php` |
| Cadastro, edição e remoção de quartos (fotos, descrição, capacidade, banheiro, sol) | **CRUD de Quartos** |
| Conta do cliente com nome, e-mail e CPF ou passaporte **validados** | **CRUD de Clientes** + `validarCPF()` / `validarPassaporte()` |
| Preferências salvas no perfil (posição da cama, sol) | campos `pref_cama` e `pref_sol` do cliente |
| Reservar camas ou o quarto inteiro, com desconto fixo | **CRUD de Reservas** + `calcularReserva()` |
| Preços: 4 camas R$ 100 (−R$ 50 inteiro); 8 e 16 camas R$ 125 (−R$ 100 / −R$ 200) | colunas `preco_cama` e `desconto_inteiro` de cada quarto (o admin pode mudar) |
| Pagamento integral via PIX, débito ou crédito, **sem guardar dados do cartão** | `IncluirReserva.php` guarda só a **forma** de pagamento |
| Alterar ou cancelar só com 3+ dias de antecedência; estorno de 100% (> 7 dias) ou 50% (3 a 7) | `podeAlterarOuCancelar()` e `percentualEstorno()` em `funcoes.php` |
| "Editar estadia" (prorrogar pagando a diferença) | `alterarReserva.html` + `AlterarReserva.php` |
| Moderação: ocultar avaliações negativas | `moderarAvaliacoes.html` + `AlterarVisibilidade.php` |
| Relatório mensal: estadias, clientes, faturamento, comparativo, projeção, quartos preferidos, feedbacks | `relatorio.html` + `api/Relatorio.php` |

### O que ficou simulado (fora do escopo de um CRUD)

- **Pagamento:** não há operadora de verdade. O pagamento é considerado aprovado (`$pagamentoAprovado = true`).
  Se fosse recusado, a reserva não seria gravada.
- **E-mail do comprovante:** só informa o endereço. No mundo real usaria `mail()` ou PHPMailer.
- **Validação do e-mail:** o sistema confere o formato (`filter_var`). Confirmar que o e-mail existe
  exigiria enviar um link de ativação.
- **Login do cliente:** a senha é salva com `password_hash`, mas não há tela de login. Veja os desafios.

---

## Organização das pastas

```
albergue/
├── index.html                  ← menu (Ver vagas em destaque)
├── verVagas.html
├── incluirQuarto.html   listarQuartos.html   alterarQuarto.html
├── incluirCama.html     listarCamas.html     alterarCama.html     caracteristicas.html
├── incluirCliente.html  listarClientes.html  alterarCliente.html
├── incluirReserva.html  listarReservas.html  alterarReserva.html
├── incluirAvaliacao.html  moderarAvaliacoes.html  relatorio.html
├── api/                        ← BACK-END (todos os .php)
│   ├── conexao.php             conexão mysqli + responder() + preparar() + exigirPost()
│   ├── funcoes.php             REGRAS: CPF, passaporte, datas, vagas, preço, estorno, foto
│   ├── IncluirQuarto / ListarQuartos / BuscarQuarto / AlterarQuarto / ExcluirQuarto .php
│   ├── IncluirCama / ListarCamas / BuscarCama / AlterarCama / ExcluirCama .php
│   ├── IncluirCaracteristica / ListarCaracteristicas / AlterarCaracteristica / ExcluirCaracteristica .php
│   ├── IncluirCliente / ListarClientes / BuscarCliente / AlterarCliente / ExcluirCliente .php
│   ├── IncluirReserva / ListarReservas / BuscarReserva / AlterarReserva / CancelarReserva .php
│   ├── SimularReserva.php      calcula o valor sem gravar
│   ├── VerVagas.php
│   ├── IncluirAvaliacao / ListarAvaliacoes / AlterarVisibilidade / ExcluirAvaliacao .php
│   └── Relatorio.php
├── css/estilo.css
├── js/comum.js                 mostrarMensagem, lerJSON, formatarDinheiro, formatarData...
├── js/selects.js               carrega os <select> de cliente e quarto
├── uploads/                    fotos dos quartos
└── sql/banco.sql  (e sql/camas.sql)
```

**Regra dos caminhos:** conte sempre a partir da **página HTML aberta** (que está na raiz):
`"api/IncluirQuarto.php"`, `"css/estilo.css"`, `"js/comum.js"`, `"uploads/foto.jpg"`.
Dentro de `api/`, os PHP se enxergam direto (`require "conexao.php"`).
Para chegar em `uploads/` a partir de `api/`, o PHP usa `__DIR__ . "/../uploads/"`.

---

## O banco

```
clientes 1 ── N reservas N ── 1 quartos 1 ── N camas N ── N caracteristicas
clientes 1 ── N avaliacoes   (ON DELETE CASCADE)
```

- Reserva **não é apagada**: cancelar muda `status` para `cancelada` e grava `valor_estorno`
  (o histórico e o faturamento precisam dela). Isso se chama *exclusão lógica*.
- Quarto ou cliente com reserva no histórico **não pode ser excluído** (a chave estrangeira impede).
  O PHP confere antes e mostra uma mensagem clara.

---

## CRUD da Cama (o que o professor pediu)

**Um quarto tem várias camas. Uma cama tem várias características.**

```
quartos 1 ──── N camas N ──── N caracteristicas
                     └── cama_caracteristica ──┘   (tabela de ligação)
```

- **quartos → camas** é **1 para N**: a coluna `camas.quarto_id` aponta para o quarto.
- **camas ↔ caracteristicas** é **N para N**: uma cama tem várias características, e a mesma
  característica ("Perto da janela") aparece em várias camas. Por isso existe uma **terceira tabela**,
  `cama_caracteristica`, em que cada linha diz "a cama X tem a característica Y".

```sql
CREATE TABLE camas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quarto_id INT NOT NULL,
    numero INT NOT NULL,
    posicao VARCHAR(10) NOT NULL,                       -- Inferior / Superior / Solteiro
    situacao VARCHAR(15) NOT NULL DEFAULT 'Disponível', -- Disponível / Manutenção
    FOREIGN KEY (quarto_id) REFERENCES quartos(id),
    UNIQUE (quarto_id, numero)
);

CREATE TABLE caracteristicas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE cama_caracteristica (
    cama_id INT NOT NULL,
    caracteristica_id INT NOT NULL,
    PRIMARY KEY (cama_id, caracteristica_id),
    FOREIGN KEY (cama_id)           REFERENCES camas(id)           ON DELETE CASCADE,
    FOREIGN KEY (caracteristica_id) REFERENCES caracteristicas(id) ON DELETE CASCADE
);
```

Tabelas e dados de exemplo: `sql/camas.sql`. Se já importou o banco antes, rode só esse arquivo
na aba SQL do banco `albergue`. Ele apaga as versões antigas dessas 3 tabelas e cria de novo.

### Arquivos

| Operação | Tela | PHP (em `api/`) |
|---|---|---|
| Incluir cama | `incluirCama.html` | `IncluirCama.php` |
| Listar camas (filtro por quarto) | `listarCamas.html` | `ListarCamas.php` |
| Alterar cama | `alterarCama.html?id=...` | `BuscarCama.php` + `AlterarCama.php` |
| Excluir cama | botão em `listarCamas.html` | `ExcluirCama.php` |
| CRUD das características | `caracteristicas.html` | `ListarCaracteristicas.php`, `IncluirCaracteristica.php`, `AlterarCaracteristica.php`, `ExcluirCaracteristica.php` |

### Como as características vão da tela para o banco

1. **HTML:** uma caixinha para cada característica, todas com o **mesmo name terminado em `[]`**:
   ```html
   <input type="checkbox" name="caracteristicas[]" value="1"> Perto da janela
   <input type="checkbox" name="caracteristicas[]" value="3"> Luz de leitura
   ```
   O `FormData` envia só as marcadas. As caixinhas são criadas pelo JS (`carregarCaracteristicas()` em `js/selects.js`).
2. **PHP:** `$_POST["caracteristicas"]` chega como **array**: `[1, 3]`.
3. **Incluir:** grava a cama, pega o id gerado (`$conn->insert_id`) e grava uma linha
   em `cama_caracteristica` para cada característica marcada.
4. **Alterar:** atualiza a cama, **apaga todas as ligações dela** e grava de novo as que estão marcadas agora.
5. **Excluir:** apaga só a cama. As ligações somem sozinhas pelo `ON DELETE CASCADE`,
   e as características continuam cadastradas para as outras camas.
6. **Listar:** para cada cama, busca os nomes passando pela tabela de ligação:
   ```sql
   SELECT ca.nome
   FROM cama_caracteristica cc
   JOIN caracteristicas ca ON ca.id = cc.caracteristica_id
   WHERE cc.cama_id = ?
   ```

### Transação (cama + características juntas)

Incluir e alterar gravam em **duas tabelas**. Se a segunda parte falhar, a primeira não pode ficar
gravada sozinha. Para isso serve a transação:

```php
$conn->begin_transaction();
try {
    // INSERT/UPDATE na tabela camas
    // INSERT na tabela cama_caracteristica (uma linha por característica)
    $conn->commit();     // deu tudo certo: confirma
} catch (Exception $e) {
    $conn->rollback();   // deu erro: desfaz tudo
}
```

### Regras que o PHP confere

- o quarto existe, e não pode ter mais camas que a sua **capacidade**;
- o **número** da cama não se repete dentro do mesmo quarto;
- a posição e a situação são opções válidas;
- toda característica marcada existe (não dá para mandar um id inventado pelo F12);
- não há característica com nome repetido.

`bind_param` usados: cama INSERT `"iiss"`, cama UPDATE `"iissi"`, ligação `"ii"` (cama_id, caracteristica_id).

---

## Na prova: como fazer UM CRUD

O mais provável é o **CRUD de Quartos**, porque o enunciado diz literalmente "adicionar, remover e editar quartos".
É também o melhor modelo para qualquer outro.

Faça **uma operação de cada vez** e **teste antes de seguir**:

| # | O quê | Arquivos | Teste |
|---|---|---|---|
| 1 | Tabela | `CREATE TABLE` na aba SQL do phpMyAdmin | aparece na lista da esquerda |
| 2 | Conexão | `api/conexao.php` | `http://localhost/albergue/api/conexao.php` fica em branco |
| 3 | **Incluir** | `incluirQuarto.html` + `api/IncluirQuarto.php` | phpMyAdmin → Visualizar |
| 4 | **Listar** | `listarQuartos.html` + `api/ListarQuartos.php` | abrir o `.php` direto mostra o JSON |
| 5 | **Excluir** | botão na lista + `api/ExcluirQuarto.php` | a linha some |
| 6 | **Alterar** | `alterarQuarto.html?id=1` + `api/BuscarQuarto.php` + `api/AlterarQuarto.php` | o formulário vem preenchido e salva |

### Modelo mínimo de cada PHP

```php
<?php
require "conexao.php";

// INCLUIR
$nome = trim($_POST["nome"] ?? "");
$capacidade = (int) ($_POST["capacidade"] ?? 0);
if ($nome == "") responder(["sucesso" => false, "mensagem" => "Preencha o nome."]);

$stmt = preparar($conn, "INSERT INTO quartos (nome, capacidade) VALUES (?, ?)");
$stmt->bind_param("si", $nome, $capacidade);          // uma letra por ?
$stmt->execute();
responder(["sucesso" => true, "mensagem" => "Incluído!", "id" => $conn->insert_id]);

// LISTAR
$result = $conn->query("SELECT id, nome, capacidade FROM quartos ORDER BY nome");
responder(["sucesso" => true, "quartos" => $result->fetch_all(MYSQLI_ASSOC)]);

// BUSCAR UM
$stmt = preparar($conn, "SELECT * FROM quartos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$quarto = $stmt->get_result()->fetch_assoc();          // null se não achar

// ALTERAR
$stmt = preparar($conn, "UPDATE quartos SET nome = ?, capacidade = ? WHERE id = ?");
$stmt->bind_param("sii", $nome, $capacidade, $id);
$stmt->execute();

// EXCLUIR
$stmt = preparar($conn, "DELETE FROM quartos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
if ($stmt->affected_rows > 0) { /* excluiu */ }
?>
```

### Modelo mínimo do JavaScript

```js
let xmlhttp = new XMLHttpRequest();
xmlhttp.onreadystatechange = function () {
    if (this.readyState == 4 && this.status == 200) {
        let resposta = JSON.parse(this.responseText);
        // usar resposta.sucesso / resposta.mensagem / resposta.quartos
    }
};
xmlhttp.open("POST", "api/IncluirQuarto.php");
xmlhttp.send(new FormData(document.getElementById("frmQuarto")));   // campos -> $_POST, arquivos -> $_FILES

// GET: xmlhttp.open("GET", "api/BuscarQuarto.php?id=" + encodeURIComponent(id)); xmlhttp.send();
```

### `bind_param`: uma letra por `?`, na ordem

| Letra | Tipo | Exemplos no albergue |
|---|---|---|
| `s` | texto (**datas também**) | nome, e-mail, documento, `"2026-12-20"`, incidência solar |
| `i` | inteiro | id, capacidade, quantidade de camas, banheiro (0/1), nota |
| `d` | decimal | preço da cama, desconto, valor total, estorno |

Exemplo: `INSERT INTO quartos (nome, capacidade, banheiro_privativo, incidencia_solar, descricao, preco_cama, desconto_inteiro, foto)`
→ `bind_param("siissdds", ...)`

---

## As regras de negócio (o que diferencia uma nota boa)

Todas ficam em `api/funcoes.php`:

```php
// Vagas: camas já ocupadas no período (só reservas confirmadas)
// Duas reservas se cruzam quando: entrada_existente < saida_nova E saida_existente > entrada_nova
SELECT COALESCE(SUM(quantidade_camas), 0) FROM reservas
WHERE quarto_id = ? AND status = 'confirmada' AND data_entrada < ? AND data_saida > ?

// Preço
valor = diárias × camas × preço_cama − (quarto inteiro ? desconto : 0)

// Antecedência
mais de 7 dias  → pode alterar/cancelar, estorno 100%
3 a 7 dias      → pode alterar/cancelar, estorno 50%
menos de 3 dias → não pode
```

---

## Quando der erro

| O que aparece | Causa | Solução |
|---|---|---|
| Clico e nada acontece | O PHP devolveu erro em vez de JSON | F12 → Console mostra a "Resposta do PHP" |
| `Erro no SQL: ...` | Nome de tabela ou coluna diferente | Confira no phpMyAdmin |
| `Falha na conexão: Unknown database` | O banco não foi importado | Importe o `sql/banco.sql` |
| `Requisição falhou: 404` | Faltou o `api/` no caminho ou o nome está diferente | Maiúsculas e minúsculas contam |
| `Requisição falhou: 0` | A página foi aberta com dois cliques (`file:///`) | Use `http://localhost/...` |
| `405` | Live Server do VS Code | Use o Apache do XAMPP |
| `Number of variables doesn't match` | As letras do `bind_param` não batem com os `?` | Conte os `?` |
| Campo chega vazio no PHP | O `name` do input é diferente do `$_POST["..."]` | Deixe iguais |
| Foto não aparece | A pasta `uploads/` não existe ou o caminho está errado | `img.src = "uploads/" + nome` |
| Mudou o código e nada mudou | Cache do navegador | **Ctrl + F5** |

---

## Desafios para treinar

1. **Login do cliente:** `login.html` + `api/Login.php` com `password_verify` e `$_SESSION`.
   Na reserva, o cliente passa a vir da sessão, em vez do `<select>`.
2. **Minhas reservas:** o cliente logado vê só as reservas dele (`WHERE cliente_id = ?` com o id da sessão).
3. **Reagendamento pelo admin:** deixar o administrador alterar mesmo com menos de 3 dias.
4. **No-show:** botão "Não compareceu" que marca `status = 'no-show'`, sem estorno e mantendo a vaga ocupada.
5. **Várias fotos por quarto:** tabela `fotos_quarto (id, quarto_id, arquivo)`, com relação 1:N.
6. **Avaliação por estadia:** ligar a avaliação a uma reserva (`reserva_id`) e só deixar avaliar depois da saída.
