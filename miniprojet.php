<?php
/* =====================
   INITIALISATION
===================== */
$file = "tasks.json";

if (!file_exists($file)) {
    file_put_contents($file, json_encode([]));
}

$tasks = json_decode(file_get_contents($file), true);
if (!is_array($tasks)) $tasks = [];

$today = date("Y-m-d");

/* =====================
   AJOUT D'UNE TÂCHE
===================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter"])) {

    $tasks[] = [
        "id" => time(),
        "titre" => htmlspecialchars($_POST["titre"]),
        "description" => htmlspecialchars($_POST["description"]),
        "priorite" => $_POST["priorite"],
        "statut" => "a_faire",
        "date_creation" => date("Y-m-d"),
        "date_limite" => $_POST["date_limite"]
    ];

    file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT));
    header("Location: miniprojet.php");
    exit;
}

/* =====================
   ACTIONS
===================== */
if (isset($_GET["action"], $_GET["id"])) {
    $id = $_GET["id"];

    foreach ($tasks as $key => &$task) {
        if ($task["id"] == $id) {

            if ($_GET["action"] === "statut") {
                if ($task["statut"] === "a_faire") $task["statut"] = "en_cours";
                elseif ($task["statut"] === "en_cours") $task["statut"] = "terminee";
            }

            if ($_GET["action"] === "supprimer") {
                unset($tasks[$key]);
            }
            break;
        }
    }

    file_put_contents($file, json_encode(array_values($tasks), JSON_PRETTY_PRINT));
    header("Location: miniprojet.php");
    exit;
}

/* =====================
   RECHERCHE & FILTRES
===================== */
$search = strtolower($_POST["search"] ?? "");
$statut = $_GET["statut"] ?? "";
$priorite = $_GET["priorite"] ?? "";

$tasksFiltres = array_filter($tasks, function ($t) use ($search, $statut, $priorite) {

    if ($search) {
        $contenu = strtolower($t["titre"] . " " . $t["description"]);
        if (strpos($contenu, $search) === false) return false;
    }

    if ($statut && $t["statut"] !== $statut) return false;
    if ($priorite && $t["priorite"] !== $priorite) return false;

    return true;
});

/* =====================
   STATISTIQUES
===================== */
$total = count($tasks);
$terminees = 0;
$retard = 0;

foreach ($tasks as $t) {
    if ($t["statut"] === "terminee") $terminees++;
    if ($t["statut"] !== "terminee" && $t["date_limite"] < $today) $retard++;
}

$pourcentage = $total > 0 ? round(($terminees / $total) * 100, 2) : 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Mini Projet PHP</title>
<link href="bootstrap.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

<h3 class="text-center mb-4">📌 Gestion des tâches</h3>

<!-- AJOUT -->
<div class="card mb-3">
<div class="card-body">
<form method="post" class="row g-2">
    <div class="col-md-3">
        <input class="form-control" name="titre" placeholder="Titre" required>
    </div>
    <div class="col-md-3">
        <input class="form-control" name="description" placeholder="Description">
    </div>
    <div class="col-md-2">
        <select class="form-select" name="priorite">
            <option value="basse">Basse</option>
            <option value="moyenne">Moyenne</option>
            <option value="haute">Haute</option>
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" class="form-control" name="date_limite" required>
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary w-100" name="ajouter">Ajouter</button>
    </div>
</form>
</div>
</div>

<!-- FILTRES -->
<form method="get" class="row g-2 mb-3">
    <div class="col-md-4">
        <input class="form-control" name="search" placeholder="Recherche">
    </div>
    <div class="col-md-3">
        <select class="form-select" name="statut">
            <option value="">Tous statuts</option>
            <option value="a_faire">À faire</option>
            <option value="en_cours">En cours</option>
            <option value="terminee">Terminée</option>
        </select>
    </div>
    <div class="col-md-3">
        <select class="form-select" name="priorite">
            <option value="">Toutes priorités</option>
            <option value="basse">Basse</option>
            <option value="moyenne">Moyenne</option>
            <option value="haute">Haute</option>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-secondary w-100">Filtrer</button>
    </div>
</form>

<!-- TABLE -->
<table class="table table-bordered table-hover bg-white">
<thead class="table-dark">
<tr>
<th>Titre</th>
<th>Priorité</th>
<th>Statut</th>
<th>Date limite</th>
<th>Actions</th>
</tr>
</thead>

<tbody>
<?php foreach ($tasksFiltres as $t): ?>
<tr class="<?= ($t["statut"] !== "terminee" && $t["date_limite"] < $today) ? 'table-danger' : '' ?>">
<td><?= $t["titre"] ?></td>
<td><?= ucfirst($t["priorite"]) ?></td>
<td><?= str_replace("_", " ", $t["statut"]) ?></td>
<td><?= $t["date_limite"] ?></td>
<td>
<a class="btn btn-sm btn-info" href="?action=statut&id=<?= $t["id"] ?>">Statut</a>
<a class="btn btn-sm btn-danger" href="?action=supprimer&id=<?= $t["id"] ?>">Supprimer</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<!-- STATS -->
<div class="alert alert-info mt-3">
Total : <b><?= $total ?></b> |
Terminées : <b><?= $terminees ?></b> |
Pourcentage : <b><?= $pourcentage ?>%</b> |
En retard : <b><?= $retard ?></b>
</div>

</div>
</body>
</html>
