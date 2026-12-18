<?php
/**
 * Page unique de la cantine (fournie dans le projet de départ).
 *
 * Variables attendues :
 *   $reservations : liste des réservations (tableaux associatifs)
 *   $menus        : liste des menus (code, libelle, prix)
 *   $message      : texte à afficher après une action (ou null)
 *   $type         : 'succes' ou 'erreur' (ou null)
 *   $saisie       : valeurs à remettre dans le formulaire (ou [])
 *   $dateJour     : date du jour passée en paramètre (AAAA-MM-JJ)
 */
$e = static fn ($valeur): string => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$ariary = static fn ($n): string => number_format((int) $n, 0, '', ' ') . ' Ar';
$message = $message ?? null;
$type = $type ?? 'succes';
$saisie = $saisie ?? [];
$dateJour = $dateJour ?? '2026-03-02';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cantine Tsara Sakafo</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 62rem; margin: 1.5rem auto; padding: 0 1rem; color: #222; }
        h1 { color: #222E76; margin-bottom: 0.2rem; }
        h2 { color: #222E76; border-bottom: 3px solid #76B729; padding-bottom: 0.2rem; }
        .sous-titre { color: #555; margin-top: 0; }
        form.reserver { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: 0.8rem; }
        label { display: flex; flex-direction: column; font-size: 0.9rem; gap: 0.2rem; }
        input, select, button { font: inherit; padding: 0.4rem; }
        button { background: #222E76; color: #fff; border: 0; border-radius: 4px; cursor: pointer; }
        button:hover { background: #76B729; }
        table { border-collapse: collapse; width: 100%; font-size: 0.9rem; }
        th, td { border: 1px solid #ccc; padding: 0.35rem 0.5rem; text-align: left; }
        th { background: #eef0fa; }
        td.nombre { text-align: right; white-space: nowrap; }
        .message { padding: 0.7rem 1rem; border-radius: 4px; margin: 1rem 0; }
        .message.succes { background: #e8f5d8; border-left: 5px solid #76B729; }
        .message.erreur { background: #fde8e8; border-left: 5px solid #c0392b; }
        .annulee { color: #888; background: #f6f6f6; }
        form.annuler { display: flex; gap: 0.3rem; }
        form.annuler input { width: 8.5rem; padding: 0.2rem; }
        form.annuler button { padding: 0.2rem 0.6rem; }
    </style>
</head>
<body>
    <h1>Cantine Tsara Sakafo</h1>
    <p class="sous-titre">Réservation de repas pour groupes · Antananarivo · prix en Ariary (Ar)</p>

    <?php if ($message !== null): ?>
        <div class="message <?= $e($type) ?>"><?= $e($message) ?></div>
    <?php endif; ?>

    <h2>Réserver des repas</h2>
    <form class="reserver" method="post" action="/reserver">
        <label>Nom du client
            <input type="text" name="client" value="<?= $e($saisie['client'] ?? '') ?>">
        </label>
        <label>Menu
            <select name="menu">
                <?php foreach ($menus as $menu): ?>
                    <option value="<?= $e($menu['code']) ?>" <?= ($saisie['menu'] ?? '') === $menu['code'] ? 'selected' : '' ?>>
                        <?= $e($menu['libelle']) ?> (<?= $ariary($menu['prix']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Couverts par jour
            <input type="text" name="couverts" value="<?= $e($saisie['couverts'] ?? '') ?>">
        </label>
        <label>Premier jour (AAAA-MM-JJ)
            <input type="text" name="date_debut" value="<?= $e($saisie['date_debut'] ?? '') ?>" placeholder="2026-04-10">
        </label>
        <label>Dernier jour (AAAA-MM-JJ)
            <input type="text" name="date_fin" value="<?= $e($saisie['date_fin'] ?? '') ?>" placeholder="2026-04-10">
        </label>
        <label>Date du jour (paramètre de test)
            <input type="text" name="date_jour" value="<?= $e($dateJour) ?>">
        </label>
        <label>&nbsp;
            <button type="submit">Réserver</button>
        </label>
    </form>

    <h2>Réservations</h2>
    <table>
        <thead>
            <tr>
                <th>N°</th><th>Client</th><th>Menu</th><th>Couverts / jour</th>
                <th>Période</th><th>Montant</th><th>Statut</th><th>Remboursé</th><th>Annuler</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $r): ?>
                <tr class="<?= $r['statut'] === 'annulee' ? 'annulee' : '' ?>">
                    <td><?= $e($r['id']) ?></td>
                    <td><?= $e($r['client']) ?></td>
                    <td><?= $e($r['menu']) ?></td>
                    <td class="nombre"><?= $e($r['couverts']) ?></td>
                    <td><?= $e($r['date_debut']) ?> → <?= $e($r['date_fin']) ?></td>
                    <td class="nombre"><?= $ariary($r['montant']) ?></td>
                    <td><?= $e($r['statut']) ?></td>
                    <td class="nombre"><?= $r['statut'] === 'annulee' ? $ariary($r['remboursement']) : '' ?></td>
                    <td>
                        <?php if ($r['statut'] === 'confirmee'): ?>
                            <form class="annuler" method="post" action="/annuler/<?= $e($r['id']) ?>">
                                <input type="text" name="date_jour" value="<?= $e($dateJour) ?>" aria-label="Date du jour">
                                <button type="submit">Annuler</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
