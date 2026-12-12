<?php

include("acesso.php");

$nomeadm = isset($_POST['nomeadm']) ? trim($_POST['nomeadm']) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Painel administrativo | Clínica Santa Luzia</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <aside class="lateral">
   <div class="marca">
     <span class="marca-icone" aria-hidden="true">
       <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 4v16M4 12h16"/></svg>
     </span>
     <span class="marca-nome">Clínica Santa Luzia</span>
   </div>

    <div class="lateral-texto">
     <h1>Seja bem vindo ao Painel Administrativo <?php echo htmlspecialchars($nomeadm); ?></h1>
     <p>Preencha os dados do funcionários para cadastrar. Campos com <span class="obrig">*</span> são obrigatórios.</p>
    </div>

  <ul class="etapas">
   <li><a href="cadastro.html">Cadastro de funcionários</a></li>
   <li><a href="cagos.html">Cargos e tabelas auxiliares</a></li>
   <li><a href="status.html">Status dos funcionários</a></li>
  </ul>
  </aside>

  <form>
   <div class="campo">

   </div>
  </form>
</body>
</html>
