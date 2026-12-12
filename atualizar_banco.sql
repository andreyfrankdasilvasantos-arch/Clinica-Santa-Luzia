USE clinica;

ALTER TABLE funcionarios
  ADD COLUMN tentativas_login TINYINT NOT NULL DEFAULT 0,
  ADD COLUMN bloqueado_ate DATETIME NULL,
  ADD COLUMN ultimo_acesso DATETIME NULL;

ALTER TABLE atendimentos
  MODIFY status ENUM('aguardando_triagem','aguardando_consulta','finalizado','cancelado')
  NOT NULL DEFAULT 'aguardando_triagem';
