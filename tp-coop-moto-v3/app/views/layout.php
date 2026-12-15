<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre ?? 'Coopérative moto') ?> · Coopérative moto</title>
<style>
  :root { --fond:#f6f7f9; --carte:#fff; --texte:#1c2430; --gris:#6b7685; --bord:#dde2e8; --accent:#1f6f8b; --ok:#e6f4ea; --ko:#fdeaea; }
  * { box-sizing: border-box; }
  body { margin:0; font:15px/1.5 system-ui, sans-serif; background:var(--fond); color:var(--texte); }
  nav { background:var(--accent); padding:0 16px; display:flex; flex-wrap:wrap; gap:4px; }
  nav a { color:#fff; text-decoration:none; padding:12px 14px; opacity:.85; }
  nav a:hover { opacity:1; background:rgba(255,255,255,.12); }
  main { max-width:1000px; margin:20px auto; padding:0 16px; }
  section { background:var(--carte); border:1px solid var(--bord); border-radius:8px; padding:16px; margin-bottom:18px; overflow-x:auto; }
  h1 { font-size:22px; margin:0 0 14px; } h2 { font-size:17px; margin:0 0 10px; }
  table { border-collapse:collapse; width:100%; } th, td { text-align:left; padding:7px 10px; border-bottom:1px solid var(--bord); }
  th { color:var(--gris); font-weight:600; font-size:13px; } td.n, th.n { text-align:right; font-variant-numeric:tabular-nums; }
  form.ligne { display:flex; flex-wrap:wrap; gap:10px; align-items:end; }
  label { display:flex; flex-direction:column; font-size:13px; color:var(--gris); gap:3px; }
  input, select, button { font:inherit; padding:7px 9px; border:1px solid var(--bord); border-radius:6px; background:#fff; }
  button { background:var(--accent); color:#fff; border-color:var(--accent); cursor:pointer; }
  .msg, .err { padding:10px 14px; border-radius:6px; margin-bottom:14px; } .msg { background:var(--ok); } .err { background:var(--ko); }
  .vide { color:var(--gris); font-style:italic; }
</style>
</head>
<body>
<nav>
  <a href="<?= url('/') ?>">Liste du jour</a><a href="<?= url('/benefices') ?>">Bénéfices</a><a href="<?= url('/pannes') ?>">Pannes</a>
  <a href="<?= url('/salaires') ?>">Salaires</a><a href="<?= url('/saisie') ?>">+ Tournée</a>
</nav>
<main>
  <?php if (!empty($_GET['msg'])): ?><div class="msg"><?= e($_GET['msg']) ?></div><?php endif; ?>
  <?php if (!empty($_GET['err'])): ?><div class="err"><?= e($_GET['err']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
</body>
</html>
