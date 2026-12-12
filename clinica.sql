CREATE DATABASE IF NOT EXISTS clinica CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE clinica;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS consultas, triagens, atendimentos, pacientes, funcionarios, cidades, estados, ecivil, risco, cargo;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE cargo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE risco (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE ecivil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(30) NOT NULL UNIQUE
);

CREATE TABLE estados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE cidades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  estado_id INT NOT NULL,
  UNIQUE (nome, estado_id),
  FOREIGN KEY (estado_id) REFERENCES estados(id)
);

CREATE TABLE funcionarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(50) NOT NULL,
  sobrenome VARCHAR(50) NOT NULL,
  data_nascimento DATE NOT NULL,
  genero VARCHAR(20) NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  cargo_id INT NOT NULL,
  orgao VARCHAR(15) NOT NULL,
  estado_id INT NULL,
  numero_conselho VARCHAR(20) NOT NULL,
  cns CHAR(15) NOT NULL,
  celular VARCHAR(15) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  status ENUM('Ativo','Inativo') NOT NULL DEFAULT 'Ativo',
  data_cadastro DATE NOT NULL,
  tentativas_login TINYINT NOT NULL DEFAULT 0,
  bloqueado_ate DATETIME NULL,
  ultimo_acesso DATETIME NULL,
  FOREIGN KEY (cargo_id) REFERENCES cargo(id),
  FOREIGN KEY (estado_id) REFERENCES estados(id)
);

CREATE TABLE pacientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  cns CHAR(15) NOT NULL UNIQUE,
  data_nascimento DATE NOT NULL,
  genero VARCHAR(20) NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  endereco VARCHAR(150) NOT NULL,
  ecivil_id INT NOT NULL,
  telefone VARCHAR(15) NOT NULL,
  email VARCHAR(100) NOT NULL,
  cidade_id INT NOT NULL,
  nome_da_mae VARCHAR(100) NOT NULL,
  escolaridade VARCHAR(30) NULL,
  nome_do_responsavel VARCHAR(100) NULL,
  FOREIGN KEY (ecivil_id) REFERENCES ecivil(id),
  FOREIGN KEY (cidade_id) REFERENCES cidades(id)
);

CREATE TABLE atendimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  paciente_id INT NOT NULL,
  recepcionista_id INT NOT NULL,
  data_abertura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('aguardando_triagem','aguardando_consulta','finalizado','cancelado') NOT NULL DEFAULT 'aguardando_triagem',
  FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
  FOREIGN KEY (recepcionista_id) REFERENCES funcionarios(id)
);

CREATE TABLE triagens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT NOT NULL UNIQUE,
  enfermeiro_id INT NOT NULL,
  temperatura DECIMAL(4,1) NOT NULL,
  pressao VARCHAR(10) NOT NULL,
  freq_cardiaca INT NOT NULL,
  freq_respiratoria INT NOT NULL,
  glicemia INT NOT NULL,
  peso DECIMAL(5,2) NOT NULL,
  altura DECIMAL(3,2) NOT NULL,
  imc DECIMAL(5,2) NOT NULL,
  alergias VARCHAR(255) NOT NULL,
  comorbidades VARCHAR(255) NOT NULL,
  observacoes VARCHAR(500) NOT NULL,
  risco_id INT NOT NULL,
  FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
  FOREIGN KEY (enfermeiro_id) REFERENCES funcionarios(id),
  FOREIGN KEY (risco_id) REFERENCES risco(id)
);

CREATE TABLE consultas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT NOT NULL UNIQUE,
  medico_id INT NOT NULL,
  queixa VARCHAR(255) NOT NULL,
  anamnese TEXT NOT NULL,
  cid VARCHAR(10) NOT NULL,
  diagnostico VARCHAR(255) NOT NULL,
  relato TEXT NOT NULL,
  medicamento VARCHAR(255) NOT NULL,
  data_atendimento DATE NOT NULL,
  horario_final TIME NOT NULL,
  FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
  FOREIGN KEY (medico_id) REFERENCES funcionarios(id)
);

INSERT INTO cargo (nome) VALUES
  ('Administrador'),
  ('Recepcionista'),
  ('Enfermeiro(a)'),
  ('Médico(a)');

INSERT INTO risco (nome) VALUES
  ('POUCO URGENTE'),
  ('URGENTE'),
  ('EMERGÊNCIA');

INSERT INTO ecivil (nome) VALUES
  ('Solteiro(a)'),
  ('Casado(a)'),
  ('União estável'),
  ('Divorciado(a)'),
  ('Viúvo(a)');

INSERT INTO estados (nome) VALUES
  ('Acre'), ('Alagoas'), ('Amapá'), ('Amazonas'), ('Bahia'), ('Ceará'),
  ('Distrito Federal'), ('Espírito Santo'), ('Goiás'), ('Maranhão'),
  ('Mato Grosso'), ('Mato Grosso do Sul'), ('Minas Gerais'), ('Pará'),
  ('Paraíba'), ('Paraná'), ('Pernambuco'), ('Piauí'), ('Rio de Janeiro'),
  ('Rio Grande do Norte'), ('Rio Grande do Sul'), ('Rondônia'), ('Roraima'),
  ('Santa Catarina'), ('São Paulo'), ('Sergipe'), ('Tocantins');

INSERT INTO cidades (nome, estado_id) VALUES
  ('Fortaleza', 6),
  ('Cedro', 6),
  ('Juazeiro do Norte', 6),
  ('Sobral', 6),
  ('Crato', 6),
  ('Iguatu', 6);

INSERT INTO funcionarios (nome, sobrenome, data_nascimento, genero, cpf, cargo_id, orgao, estado_id, numero_conselho, cns, celular, email, senha, status, data_cadastro)
VALUES ('Admin', 'Sistema', '1990-01-01', 'Outro', '00000000000', 1, 'Nenhum', 6, '0', '000000000000000', '88900000000', 'admin@clinica.com', '$2b$12$4faEGzfVQC918pJimdV1p.YC81yIFGz4d9hyjVyxnUTTPErHtkL/W', 'Ativo', CURDATE());
