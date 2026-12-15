<?php ob_start(); ?>
<section>
  <h1>Liste du jour</h1>
  <form class="ligne" method="get" action="<?= url('/') ?>">
    <label>Jour <input type="date" name="date" value="<?= e($jour) ?>"></label>
    <button>Afficher</button>
  </form>
</section>
<section>
  <?php if (!$lignes): ?><p class="vide">Aucune tournée ce jour-là.</p><?php else: ?>
  <table>
    <tr><th>Moto</th><th>Livreur</th><th class="n">Km effectués</th><th class="n">Recette (Ar)</th><th class="n">Carburant (Ar)</th></tr>
    <?php foreach ($lignes as $l): ?>
    <tr><td><?= e($l['moto']) ?></td><td><?= e($l['livreur']) ?></td>
        <td class="n"><?= number_format((float) $l['km'], 2, ',', ' ') ?></td>
        <td class="n"><?= number_format((float) $l['recette'], 0, ',', ' ') ?></td>
        <td class="n"><?= number_format((float) $l['carburant'], 0, ',', ' ') ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</section>
<?php $titre = 'Liste du jour'; $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
