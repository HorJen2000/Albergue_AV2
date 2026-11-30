function mostrarMensagem(resposta) {
    let msg = document.getElementById("msg");
    msg.textContent = resposta.mensagem || "";
    msg.className = resposta.sucesso ? "ok" : "erro";
}

function lerJSON(texto) {
    console.log("Resposta do PHP: " + texto);
    try {
        return JSON.parse(texto);
    } catch (e) {
        return { sucesso: false, mensagem: "O PHP não devolveu JSON: " + texto };
    }
}

function formatarDinheiro(valor) {
    return Number(valor).toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
}

function formatarData(data) {
    let p = String(data).substring(0, 10).split("-");
    return p[2] + "/" + p[1] + "/" + p[0];
}

function parametroURL(nome) {
    return new URLSearchParams(window.location.search).get(nome);
}

function hojeISO() {
    let d = new Date();
    return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0");
}
