// =====================================================================
// comum.js - funções pequenas usadas por várias telas
// (as requisições XMLHttpRequest ficam em cada tela, para você ver o fluxo completo)
// =====================================================================

// Mostra a mensagem do PHP no <p id="msg">: verde se deu certo, vermelho se deu erro
function mostrarMensagem(resposta) {
    let msg = document.getElementById("msg");
    msg.textContent = resposta.mensagem || "";
    msg.className = resposta.sucesso ? "ok" : "erro";
}

// Converte o texto recebido em JSON. Se o PHP devolveu um erro (HTML), mostra o erro na tela.
function lerJSON(texto) {
    console.log("Resposta do PHP: " + texto);
    try {
        return JSON.parse(texto);
    } catch (e) {
        return { sucesso: false, mensagem: "O PHP não devolveu JSON: " + texto };
    }
}

// 1250.5 -> "R$ 1.250,50"
function formatarDinheiro(valor) {
    return Number(valor).toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
}

// "2026-12-20" -> "20/12/2026"
function formatarData(data) {
    let p = String(data).substring(0, 10).split("-");
    return p[2] + "/" + p[1] + "/" + p[0];
}

// Pega um parâmetro da URL: alterarQuarto.html?id=3 -> parametroURL("id") = "3"
function parametroURL(nome) {
    return new URLSearchParams(window.location.search).get(nome);
}

// Data de hoje no formato do <input type="date">
function hojeISO() {
    let d = new Date();
    return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0");
}
