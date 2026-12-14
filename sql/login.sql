-- Executar UMA vez no phpMyAdmin / Workbench, na base de dados do projeto

-- Password dos clientes (fica NULL nos clientes que ainda não criaram conta)
ALTER TABLE Customers ADD COLUMN password_hash VARCHAR(255) NULL;

-- Códigos da verificação em dois passos
CREATE TABLE Login_Codes (
    email VARCHAR(150) NOT NULL PRIMARY KEY,
    code_hash VARCHAR(255) NOT NULL,
    expires_at INT NOT NULL,
    sent_at INT NOT NULL,
    attempts INT NOT NULL DEFAULT 0
);
