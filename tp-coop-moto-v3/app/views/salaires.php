<?php ob_start(); ?>
<section><h1>Salaires journaliers</h1>
  <form class="ligne" method="get" action="<?= url('/salaires') ?>">
    <label>Du <input type="date" name="du" value="<?= e($du) ?>"></label>
    <label>Au <input type="date" name="au" value="<?= e($au) ?>"></label><button>Filtrer</button>
  </form>
</section>
<section>
  <?php if (!$salaires): ?><p class="vide">Aucune donnée.</p><?php else: ?>
  <table><tr><th>Jour</th><th>Livreur</th><th>Moto</th><th class="n">Versement</th><th class="n">Minimum</th><th class="n">Taux</th><th class="n">Salaire (Ar)</th></tr>
  <?php foreach ($salaires as $l): ?>
    <tr><td><?= e($l['jour']) ?></td><td><?= e($l['livreur']) ?></td><td><?= e($l['moto']) ?></td>
      <td class="n"><?= number_format((float) $l['versement'], 0, ',', ' ') ?></td>
      <td class="n"><?= $l['minimum'] === null ? '—' : number_format((float) $l['minimum'], 0, ',', ' ') ?></td>
      <td class="n"><?= $l['taux'] === null ? '—' : e(rtrim(rtrim(number_format((float) $l['taux'] * 100, 2, ',', ''), '0'), ',')) . ' %' ?></td>
      <td class="n"><?= $l['salaire'] === null ? '<span class="vide">minimum non défini</span>' : number_format((float) $l['salaire'], 0, ',', ' ') ?></td></tr>
  <?php endforeach; ?></table><?php endif; ?>
</section>
<section><h2>Versement minimum par moto</h2>
  <form class="ligne" method="post" action="<?= url('/versement-min') ?>">
    <label>Moto <select name="id_moto"><?php foreach ($motos as $m): ?><option value="<?= e($m['id_moto']) ?>"><?= e($m['immatriculation']) ?></option><?php endforeach; ?></select></label>
    <label>Valable à partir du <input type="date" name="date_debut" required></label>
    <label>Montant (Ar) <input type="number" name="montant" min="0" step="1" required></label><button>Enregistrer</button>
  </form>
  <table><tr><th>Moto</th><th>Depuis le</th><th class="n">Montant (Ar)</th></tr>
  <?php foreach ($minimums as $v): ?>
    <tr><td><?= e($v['moto']) ?></td><td><?= e($v['date_debut']) ?></td><td class="n"><?= number_format((float) $v['montant'], 0, ',', ' ') ?></td></tr>
  <?php endforeach; ?></table>
</section>
<section><h2>Pourcentages du salaire</h2>
  <form class="ligne" method="post" action="<?= url('/taux') ?>">
    <label>Valable à partir du <input type="date" name="date_debut" required></label>
    <label>Si versement ≥ minimum (%) <input type="number" name="taux_haut" min="0" max="100" step="0.01" value="25" required></label>
    <label>Sinon (%) <input type="number" name="taux_bas" min="0" max="100" step="0.01" value="8" required></label><button>Enregistrer</button>
  </form>
  <table><tr><th>Depuis le</th><th class="n">≥ minimum</th><th class="n">&lt; minimum</th></tr>
  <?php foreach ($taux as $t): ?>
    <tr><td><?= e($t['date_debut']) ?></td><td class="n"><?= e((float) $t['taux_haut'] * 100) ?> %</td><td class="n"><?= e((float) $t['taux_bas'] * 100) ?> %</td></tr>
  <?php endforeach; ?></table>
</section>
<?php $titre = 'Salaires'; $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
