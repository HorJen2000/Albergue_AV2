-- =====================================================================
-- ALBERGUE DO SR. ALMEIDA - banco de dados
-- Importe no phpMyAdmin: aba "Importar" -> este arquivo -> "Executar"
-- =====================================================================

CREATE DATABASE IF NOT EXISTS albergue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE albergue;

-- ---------------------------------------------------------------------
-- QUARTOS (Gestão de Quartos: adicionar, remover, editar)
-- O preço fica no quarto para o administrador poder mudar no futuro.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quartos (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    nome               VARCHAR(50)   NOT NULL UNIQUE,
    capacidade         INT           NOT NULL,             -- total de camas
    banheiro_privativo TINYINT(1)    NOT NULL DEFAULT 0,   -- 1 = sim, 0 = banheiro no corredor
    incidencia_solar   VARCHAR(20)   NOT NULL,             -- 'Manhã', 'Tarde', 'Sombra'
    descricao          TEXT,
    preco_cama         DECIMAL(10,2) NOT NULL,             -- valor por cama por diária
    desconto_inteiro   DECIMAL(10,2) NOT NULL DEFAULT 0,   -- desconto fixo ao fechar o quarto inteiro
    foto               VARCHAR(100)                        -- nome do arquivo em uploads/
);

-- ---------------------------------------------------------------------
-- CLIENTES (hóspedes, nacionais ou estrangeiros)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS clientes (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    nome                VARCHAR(100) NOT NULL,
    email               VARCHAR(150) NOT NULL UNIQUE,
    tipo_documento      VARCHAR(10)  NOT NULL,             -- 'CPF' ou 'PASSAPORTE'
    documento           VARCHAR(20)  NOT NULL UNIQUE,
    senha               VARCHAR(255) NOT NULL,             -- hash do password_hash()
    pref_cama           VARCHAR(20)  NOT NULL DEFAULT 'Indiferente',  -- 'Superior', 'Inferior', 'Indiferente'
    pref_sol            VARCHAR(20)  NOT NULL DEFAULT 'Indiferente'   -- 'Manhã', 'Tarde', 'Sombra', 'Indiferente'
);

-- ---------------------------------------------------------------------
-- RESERVAS
-- Não apagamos reserva: cancelar muda o status e guarda o estorno.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservas (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id       INT           NOT NULL,
    quarto_id        INT           NOT NULL,
    data_entrada     DATE          NOT NULL,
    data_saida       DATE          NOT NULL,
    quantidade_camas INT           NOT NULL,
    quarto_inteiro   TINYINT(1)    NOT NULL DEFAULT 0,
    valor_total      DECIMAL(10,2) NOT NULL,
    forma_pagamento  VARCHAR(10)   NOT NULL,               -- 'PIX', 'Débito', 'Crédito' (nunca o número do cartão!)
    status           VARCHAR(12)   NOT NULL DEFAULT 'confirmada',   -- 'confirmada' ou 'cancelada'
    valor_estorno    DECIMAL(10,2) NOT NULL DEFAULT 0,
    criado_em        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (quarto_id)  REFERENCES quartos(id)
);

-- ---------------------------------------------------------------------
-- AVALIAÇÕES (moderação: o admin pode ocultar)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS avaliacoes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT          NOT NULL,
    nota       INT          NOT NULL,                       -- 1 a 5
    comentario VARCHAR(500) NOT NULL,
    visivel    TINYINT(1)   NOT NULL DEFAULT 1,             -- 0 = oculta do site
    criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- DADOS INICIAIS: os 9 quartos do enunciado
-- ---------------------------------------------------------------------
INSERT INTO quartos (nome, capacidade, banheiro_privativo, incidencia_solar, descricao, preco_cama, desconto_inteiro) VALUES
('Quarto 1',  4, 0, 'Manhã',  'Quarto de 4 camas (2 beliches). Banheiro compartilhado no corredor.', 100.00, 50.00),
('Quarto 2',  4, 0, 'Tarde',  'Quarto de 4 camas (2 beliches). Banheiro compartilhado no corredor.', 100.00, 50.00),
('Quarto 3',  4, 0, 'Sombra', 'Quarto de 4 camas (2 beliches). Banheiro compartilhado no corredor.', 100.00, 50.00),
('Quarto 4',  8, 1, 'Manhã',  'Quarto de 8 camas com banheiro privativo.',  125.00, 100.00),
('Quarto 5',  8, 1, 'Tarde',  'Quarto de 8 camas com banheiro privativo.',  125.00, 100.00),
('Quarto 6',  8, 1, 'Sombra', 'Quarto de 8 camas com banheiro privativo.',  125.00, 100.00),
('Quarto 7', 16, 1, 'Manhã',  'Quarto de 16 camas com banheiro privativo.', 125.00, 200.00),
('Quarto 8', 16, 1, 'Tarde',  'Quarto de 16 camas com banheiro privativo.', 125.00, 200.00),
('Quarto 9', 16, 1, 'Sombra', 'Quarto de 16 camas com banheiro privativo.', 125.00, 200.00);

-- Clientes de teste (senha de todos: 123456)
INSERT INTO clientes (nome, email, tipo_documento, documento, senha, pref_cama, pref_sol) VALUES
('Ana Souza',   'ana@email.com',   'CPF',        '123.456.789-09', '$2y$10$PDOWzIEL1hicoBrLH8SpmuUmVtkxWsLBLk7Ei3u8lKa/1VsjdPUU6', 'Inferior', 'Manhã'),
('Bruno Lima',  'bruno@email.com', 'CPF',        '529.982.247-25', '$2y$10$PDOWzIEL1hicoBrLH8SpmuUmVtkxWsLBLk7Ei3u8lKa/1VsjdPUU6', 'Superior', 'Indiferente'),
('John Smith',  'john@email.com',  'PASSAPORTE', 'X1234567',       '$2y$10$PDOWzIEL1hicoBrLH8SpmuUmVtkxWsLBLk7Ei3u8lKa/1VsjdPUU6', 'Indiferente', 'Tarde');

-- Reservas de exemplo (algumas passadas, para o relatório; outras futuras)
INSERT INTO reservas (cliente_id, quarto_id, data_entrada, data_saida, quantidade_camas, quarto_inteiro, valor_total, forma_pagamento, status, valor_estorno, criado_em) VALUES
(1, 1, '2026-10-10', '2026-10-12',  2, 0,  400.00, 'PIX',     'confirmada', 0,      '2026-09-20 10:00:00'),
(2, 4, '2026-10-20', '2026-10-23',  8, 1, 2900.00, 'Crédito', 'confirmada', 0,      '2026-10-01 14:00:00'),
(3, 7, '2026-11-05', '2026-11-08',  1, 0,  375.00, 'Débito',  'confirmada', 0,      '2026-10-25 09:30:00'),
(1, 2, '2026-11-15', '2026-11-17',  4, 1,  750.00, 'PIX',     'cancelada',  750.00, '2026-10-30 18:00:00'),
(2, 1, '2026-12-20', '2026-12-23',  2, 0,  600.00, 'PIX',     'confirmada', 0,      '2026-11-20 11:00:00'),
(3, 7, '2026-12-26', '2027-01-02', 16, 1, 13800.00,'Crédito', 'confirmada', 0,      '2026-11-25 16:00:00');

INSERT INTO avaliacoes (cliente_id, nota, comentario, visivel) VALUES
(1, 5, 'Lugar limpo e equipe muito atenciosa. Voltarei!', 1),
(3, 4, 'Great location, the room with morning sun was lovely.', 1),
(2, 1, 'O banheiro do corredor estava sujo.', 0);

-- =====================================================================
-- CRUD DA CAMA (o mesmo conteúdo de sql/camas.sql)
-- =====================================================================
-- ---------------------------------------------------------------------
-- CAMAS: cada cama pertence a UM quarto
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS camas (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    quarto_id INT         NOT NULL,
    numero    INT         NOT NULL,                        -- número da cama dentro do quarto
    posicao   VARCHAR(10) NOT NULL,                        -- 'Inferior', 'Superior' (beliche) ou 'Solteiro'
    situacao  VARCHAR(15) NOT NULL DEFAULT 'Disponível',   -- 'Disponível' ou 'Manutenção'
    FOREIGN KEY (quarto_id) REFERENCES quartos(id),
    UNIQUE (quarto_id, numero)                             -- não repete o número dentro do mesmo quarto
);

-- ---------------------------------------------------------------------
-- CARACTERÍSTICAS: a lista de características possíveis (cadastrada uma vez)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS caracteristicas (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL UNIQUE
);

-- ---------------------------------------------------------------------
-- CAMA_CARACTERISTICA: tabela de ligação (muitos-para-muitos)
-- Cada linha diz: "a cama X tem a característica Y".
-- ON DELETE CASCADE: apagou a cama (ou a característica), as ligações somem junto.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cama_caracteristica (
    cama_id           INT NOT NULL,
    caracteristica_id INT NOT NULL,
    PRIMARY KEY (cama_id, caracteristica_id),             -- a mesma ligação não se repete
    FOREIGN KEY (cama_id)           REFERENCES camas(id)           ON DELETE CASCADE,
    FOREIGN KEY (caracteristica_id) REFERENCES caracteristicas(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- DADOS DE EXEMPLO
-- ---------------------------------------------------------------------
INSERT INTO caracteristicas (nome) VALUES
('Perto da porta'),
('Perto da janela'),
('Sol da manhã'),
('Não pega sol'),
('Tomada individual'),
('Luz de leitura');

INSERT INTO camas (quarto_id, numero, posicao, situacao) VALUES
(1, 1, 'Inferior', 'Disponível'),
(1, 2, 'Superior', 'Disponível'),
(1, 3, 'Inferior', 'Disponível'),
(1, 4, 'Superior', 'Manutenção'),
(4, 1, 'Inferior', 'Disponível'),
(4, 2, 'Superior', 'Disponível');

INSERT INTO cama_caracteristica (cama_id, caracteristica_id) VALUES
(1, 1), (1, 4),                -- cama 1 do Quarto 1: perto da porta, não pega sol
(2, 1), (2, 5),                -- cama 2 do Quarto 1: perto da porta, tomada
(3, 2), (3, 3), (3, 6),        -- cama 3 do Quarto 1: janela, sol da manhã, luz de leitura
(5, 2), (5, 3), (5, 5), (5, 6);  -- cama 1 do Quarto 4: janela, sol da manhã, tomada, luz de leitura
