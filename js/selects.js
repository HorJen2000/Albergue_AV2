// Carrega os <select> de cliente e de quarto (incluirReserva.html, alterarReserva.html, incluirAvaliacao.html).
// "depois" é chamada quando todos os selects pedidos estiverem prontos.
// O caminho "api/..." conta a partir da PÁGINA que carregou este script (que está na raiz).
function carregarSelects(quais, depois) {
    let faltam = quais.length;

    function pronto() {
        faltam--;
        if (faltam == 0 && depois) depois();
    }

    if (quais.includes("cliente")) {
        let xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function () {
            if (this.readyState == 4 && this.status == 200) {
                let resposta = lerJSON(this.responseText);
                let select = document.getElementById("cliente_id");
                select.innerHTML = '<option value="">Selecione o cliente...</option>';
                for (let c of resposta.clientes || []) {
                    let op = document.createElement("option");
                    op.value = c.id;
                    op.textContent = c.nome + " (" + c.documento + ")";
                    select.appendChild(op);
                }
                pronto();
            }
        };
        xhr.open("GET", "api/ListarClientes.php");
        xhr.send();
    }

    if (quais.includes("quarto")) {
        let xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function () {
            if (this.readyState == 4 && this.status == 200) {
                let resposta = lerJSON(this.responseText);
                let select = document.getElementById("quarto_id");
                select.innerHTML = '<option value="">Selecione o quarto...</option>';
                for (let q of resposta.quartos || []) {
                    let op = document.createElement("option");
                    op.value = q.id;
                    op.dataset.capacidade = q.capacidade;   // guardado para limitar o nº de camas
                    op.textContent = q.nome + " - " + q.capacidade + " camas - " +
                                     (q.banheiro_privativo == 1 ? "com banheiro" : "banheiro no corredor") +
                                     " - " + formatarDinheiro(q.preco_cama) + "/cama";
                    select.appendChild(op);
                }
                pronto();
            }
        };
        xhr.open("GET", "api/ListarQuartos.php");
        xhr.send();
    }
}

// Quando marca "quarto inteiro", o número de camas vira a capacidade do quarto e fica travado
function ajustarCamas() {
    let select  = document.getElementById("quarto_id");
    let inteiro = document.getElementById("quarto_inteiro").checked;
    let campo   = document.getElementById("quantidade_camas");
    let opcao   = select.options[select.selectedIndex];
    let capacidade = opcao && opcao.dataset.capacidade ? Number(opcao.dataset.capacidade) : null;

    if (capacidade) campo.max = capacidade;
    if (inteiro && capacidade) campo.value = capacidade;
    campo.readOnly = inteiro;
}

// Mostra o resumo do cálculo devolvido pelo PHP
function mostrarResumo(calculo) {
    let div = document.getElementById("resumo");
    div.style.display = "block";
    div.innerHTML = "";
    let linhas = [
        calculo.diarias + " diária(s) x " + calculo.camas + " cama(s) = " + formatarDinheiro(calculo.subtotal),
        "Desconto quarto inteiro: " + formatarDinheiro(calculo.desconto),
        "TOTAL: " + formatarDinheiro(calculo.total)
    ];
    for (let l of linhas) {
        let p = document.createElement("p");
        p.textContent = l;
        div.appendChild(p);
    }
    div.lastChild.style.fontWeight = "bold";
}

// Cria uma caixinha (checkbox) para cada característica cadastrada, dentro de <div id="listaCaracteristicas">.
// name="caracteristicas[]" -> no PHP chega como array com os ids marcados.
// "marcadas" = array de ids que já devem vir marcados (usado na tela de alterar).
function carregarCaracteristicas(marcadas, depois) {
    let xhr = new XMLHttpRequest();
    xhr.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            let resposta = lerJSON(this.responseText);
            let div = document.getElementById("listaCaracteristicas");
            div.innerHTML = "";

            for (let c of resposta.caracteristicas || []) {
                let label = document.createElement("label");
                label.className = "checkbox";

                let caixa = document.createElement("input");
                caixa.type  = "checkbox";
                caixa.name  = "caracteristicas[]";
                caixa.value = c.id;
                caixa.checked = (marcadas || []).includes(Number(c.id));

                label.appendChild(caixa);
                label.appendChild(document.createTextNode(" " + c.nome));
                div.appendChild(label);
            }

            if ((resposta.caracteristicas || []).length == 0) {
                div.textContent = "Nenhuma característica cadastrada.";
            }
            if (depois) depois();
        }
    };
    xhr.open("GET", "api/ListarCaracteristicas.php");
    xhr.send();
}
