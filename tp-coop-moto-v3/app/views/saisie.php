<?php ob_start(); ?>
<section><h1>Nouvelle tournée</h1>
  <form class="ligne" method="post" action="<?= url('/tournee') ?>">
    <label>Moto <select name="id_moto"><?php foreach ($motos as $m): ?><option value="<?= e($m['id_moto']) ?>"><?= e($m['immatriculation']) ?></option><?php endforeach; ?></select></label>
    <label>Livreur <select name="id_livreur"><?php foreach ($livreurs as $l): ?><option value="<?= e($l['id_livreur']) ?>"><?= e($l['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Trajet (dépôt → zone) <select name="id_trajet"><?php foreach ($trajets as $t): ?>
      <option value="<?= e($t['id_trajet']) ?>"><?= e($t['depot']) ?> → <?= e($t['zone']) ?> (<?= e($t['distance_km']) ?> km)</option><?php endforeach; ?></select></label>
    <label>Début <input type="datetime-local" name="date_debut" required></label>
    <label>Fin <input type="datetime-local" name="date_fin" required></label>
    <label>Recette (Ar) <input type="number" name="recette" min="0" step="1" required></label>
    <label>Carburant (Ar) <input type="number" name="carburant" min="0" step="1" required></label>
    <button>Enregistrer</button>
  </form>
</section>
<?php $titre = 'Nouvelle tournée'; $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
