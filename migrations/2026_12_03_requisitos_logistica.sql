-- =====================================================================
-- Adequações aos requisitos da Logística
-- Execute este script UMA VEZ no banco de dados do sistema.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1) Centros de custo por setor + centro de custo geral
--    Setores conforme a aba TOT (Saída por Departamento) da planilha.
-- ---------------------------------------------------------------------
ALTER TABLE `centros_de_custo`
  ADD COLUMN `sigla` varchar(20) DEFAULT NULL AFTER `nome`,
  ADD UNIQUE KEY `sigla` (`sigla`);

INSERT INTO `centros_de_custo` (`nome`, `sigla`) VALUES
  ('Geral', 'GERAL'),
  ('Contas a Pagar', 'CTPG'),
  ('Cobrança', 'COB'),
  ('Departamento Pessoal', 'DP'),
  ('Recursos Humanos', 'RH'),
  ('Tecnologia da Informação', 'TI'),
  ('Logística', 'LOG'),
  ('Condomínio', 'COND'),
  ('Filial', 'FILIAL'),
  ('Locação', 'LOC'),
  ('Contabilidade', 'CONT'),
  ('Outros', 'OUTROS')
ON DUPLICATE KEY UPDATE `sigla` = VALUES(`sigla`);

-- ---------------------------------------------------------------------
-- 2) Exclusão (desativação) de itens
--    O item deixa de aparecer nas listas e nas requisições, mas continua
--    disponível no histórico de requisições/saídas já registradas.
-- ---------------------------------------------------------------------
ALTER TABLE `itens`
  ADD COLUMN `ativo` tinyint(1) NOT NULL DEFAULT 1 AFTER `quantidade`,
  ADD KEY `ativo` (`ativo`);

-- ---------------------------------------------------------------------
-- 3) Quantidade efetivamente liberada em cada item da requisição
-- ---------------------------------------------------------------------
ALTER TABLE `requisicao_itens`
  ADD COLUMN `quantidade_liberada` int(11) DEFAULT NULL AFTER `quantidade`;
