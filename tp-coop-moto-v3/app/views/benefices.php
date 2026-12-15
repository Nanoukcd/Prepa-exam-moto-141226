<?php ob_start(); ?>
<section><h1>Bénéfice (recette − carburant)</h1>
  <h2>Total par moto</h2>
  <table><tr><th>Moto</th><th class="n">Bénéfice (Ar)</th></tr>
  <?php foreach ($parMoto as $l): ?>
    <tr><td><?= e($l['moto']) ?></td><td class="n"><?= number_format((float) $l['benefice'], 0, ',', ' ') ?></td></tr>
  <?php endforeach; ?></table>
</section>
<section><h2>Total par jour</h2>
  <?php if (!$parJour): ?><p class="vide">Aucune donnée.</p><?php else: ?>
  <table><tr><th>Jour</th><th class="n">Bénéfice (Ar)</th></tr>
  <?php foreach ($parJour as $l): ?>
    <tr><td><?= e($l['jour']) ?></td><td class="n"><?= number_format((float) $l['benefice'], 0, ',', ' ') ?></td></tr>
  <?php endforeach; ?></table><?php endif; ?>
</section>
<section><h2>Tournées les plus rentables de chaque jour</h2>
  <?php if (!$rentables): ?><p class="vide">Aucune donnée.</p><?php else: ?>
  <table><tr><th>Jour</th><th>Tournée n°</th><th>Moto</th><th>Livreur</th><th class="n">Bénéfice (Ar)</th></tr>
  <?php foreach ($rentables as $l): ?>
    <tr><td><?= e($l['jour']) ?></td><td><?= e($l['id_tournee']) ?></td><td><?= e($l['moto']) ?></td><td><?= e($l['livreur']) ?></td>
        <td class="n"><?= number_format((float) $l['benefice'], 0, ',', ' ') ?></td></tr>
  <?php endforeach; ?></table><?php endif; ?>
</section>
<?php $titre = 'Bénéfices'; $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
