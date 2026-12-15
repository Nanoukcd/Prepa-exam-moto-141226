<?php ob_start(); ?>
<section><h1>Pannes</h1>
  <h2>Motos disponibles à une date</h2>
  <form class="ligne" method="get" action="<?= url('/pannes') ?>">
    <label>Date <input type="date" name="date" value="<?= e($date) ?>"></label>
    <input type="hidden" name="mois" value="<?= e($mois) ?>"><button>Afficher</button>
  </form>
  <p><?= $disponibles ? e(implode(', ', array_column($disponibles, 'moto'))) : '<span class="vide">Aucune moto disponible.</span>' ?></p>
</section>
<section><h2>Taux de pannes du mois (base : 25 jours de travail)</h2>
  <form class="ligne" method="get" action="<?= url('/pannes') ?>">
    <label>Mois <input type="month" name="mois" value="<?= e($mois) ?>"></label>
    <input type="hidden" name="date" value="<?= e($date) ?>"><button>Afficher</button>
  </form>
  <table><tr><th>Moto</th><th class="n">Taux de pannes</th></tr>
  <?php foreach ($taux as $l): ?>
    <tr><td><?= e($l['moto']) ?></td><td class="n"><?= number_format((float) $l['taux'], 1, ',', ' ') ?> %</td></tr>
  <?php endforeach; ?></table>
</section>
<section><h2>Déclarer une panne</h2>
  <form class="ligne" method="post" action="<?= url('/panne') ?>">
    <label>Moto <select name="id_moto"><?php foreach ($motos as $m): ?><option value="<?= e($m['id_moto']) ?>"><?= e($m['immatriculation']) ?></option><?php endforeach; ?></select></label>
    <label>Début <input type="date" name="date_debut" required></label>
    <label>Fin (vide = en cours) <input type="date" name="date_fin"></label>
    <button>Enregistrer</button>
  </form>
</section>
<section><h2>Pannes enregistrées</h2>
  <?php if (!$pannes): ?><p class="vide">Aucune panne.</p><?php else: ?>
  <table><tr><th>Moto</th><th>Début</th><th>Fin</th><th></th></tr>
  <?php foreach ($pannes as $p): ?>
    <tr><td><?= e($p['moto']) ?></td><td><?= e($p['date_debut']) ?></td>
      <td><?php if ($p['date_fin']): ?><?= e($p['date_fin']) ?><?php else: ?>
        <form class="ligne" method="post" action="<?= url('/panne/fin') ?>"><input type="hidden" name="id_panne" value="<?= e($p['id_panne']) ?>">
          <input type="date" name="date_fin" required><button>Terminer</button></form><?php endif; ?></td><td></td></tr>
  <?php endforeach; ?></table><?php endif; ?>
</section>
<?php $titre = 'Pannes'; $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
