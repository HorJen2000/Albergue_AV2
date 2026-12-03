
-- CRUD DA CAMA
--   quartos 1 ── N camas          (um quarto tem várias camas)
--   camas   N ── N caracteristicas (uma cama tem várias características,

USE albergue;

-- Apaga as versões antigas, se existirem (a ordem importa por causa das chaves estrangeiras)
DROP TABLE IF EXISTS cama_caracteristica;
DROP TABLE IF EXISTS caracteristicas;
DROP TABLE IF EXISTS camas;

-- CAMAS: cada cama pertence a UM quarto

CREATE TABLE camas (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    quarto_id INT         NOT NULL,
    numero    INT         NOT NULL,                        
    posicao   VARCHAR(10) NOT NULL,                        
    situacao  VARCHAR(15) NOT NULL DEFAULT 'Disponível',   
    FOREIGN KEY (quarto_id) REFERENCES quartos(id),
    UNIQUE (quarto_id, numero)                             
);

-- CARACTERÍSTICAS: a lista de características possíveis (cadastrada uma vez)

CREATE TABLE caracteristicas (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL UNIQUE
);

-- CAMA_CARACTERISTICA: tabela de ligação (muitos-para-muitos)
-- Cada linha diz: "a cama X tem a característica Y".
-- ON DELETE CASCADE: apagou a cama (ou a característica), as ligações somem junto.

CREATE TABLE cama_caracteristica (
    cama_id           INT NOT NULL,
    caracteristica_id INT NOT NULL,
    PRIMARY KEY (cama_id, caracteristica_id),             -- a mesma ligação não se repete
    FOREIGN KEY (cama_id)           REFERENCES camas(id)           ON DELETE CASCADE,
    FOREIGN KEY (caracteristica_id) REFERENCES caracteristicas(id) ON DELETE CASCADE
);

-- DADOS DE EXEMPLO

INSERT INTO caracteristicas (nome) VALUES
('Perto da janela'),
('Tomada individual'),
('Luz de leitura'),
('Cortina de privacidade'),
('Armário com cadeado'),
('Colchão ortopédico');

INSERT INTO camas (quarto_id, numero, posicao, situacao) VALUES
(1, 1, 'Inferior', 'Disponível'),
(1, 2, 'Superior', 'Disponível'),
(1, 3, 'Inferior', 'Disponível'),
(1, 4, 'Superior', 'Manutenção'),
(4, 1, 'Inferior', 'Disponível'),
(4, 2, 'Superior', 'Disponível');

INSERT INTO cama_caracteristica (cama_id, caracteristica_id) VALUES
(1, 1), (1, 2), (1, 4),        -- cama 1 do Quarto 1: janela, tomada, cortina
(2, 1), (2, 3),                -- cama 2 do Quarto 1: janela, luz de leitura
(3, 2), (3, 5),                -- cama 3 do Quarto 1: tomada, armário
(5, 2), (5, 3), (5, 4), (5, 6);  -- cama 1 do Quarto 4: tomada, luz, cortina, colchão ortopédico
