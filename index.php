<?php
session_start();
require_once 'db.php'; 

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['mot_de_passe']);

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_role'] = $user['role'];

            if ($user['role'] == 'administrateur') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: agent_dashboard.php");
            }
            exit();
        } else {
            $erreur = "Identifiants incorrects.";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EthicCam - Connexion Sécurisée</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { 
            background-color: #121212; 
            color: #ffffff; 
            height: 100vh; 
            margin: 0;
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }
        .card { 
            background-color: #1e1e1e; 
            border: 1px solid #333; 
            border-radius: 10px; 
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.5);
        }
        .text-center { text-align: center; }
        .text-info { color: #00adb5; margin-bottom: 5px; font-size: 28px; }
        .text-muted { color: #888; font-size: 14px; margin-top: 0; margin-bottom: 25px; }
        .small { font-size: 13px; color: #ccc; }
        .mb-3 { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; }
        .form-control { 
            width: 100%; 
            padding: 10px; 
            background-color: #252525; 
            border: 1px solid #444; 
            border-radius: 5px; 
            color: white;
            font-size: 15px;
        }
        .form-control:focus {
            border-color: #00adb5;
            outline: none;
        }
        .btn-primary { 
            width: 100%;
            padding: 12px;
            background-color: #00adb5; 
            border: none; 
            color: white;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
        }
        .btn-primary:hover { background-color: #007a80; }
        .alert {
            background-color: #ff4a5a;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="card">
        <h3 class="text-center text-info">EthicCam</h3>
        <p class="text-center text-muted">Système de Surveillance Responsable</p>
        
        <?php if(!empty($erreur)): ?>
            <div class="alert text-center"><?= $erreur; ?></div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div class="mb-3">
                <label class="form-label small">Adresse Email</label>
                <input type="email" name="email" class="form-control" placeholder="exemple@ethiccam.com" required>
            </div>
            <div class="mb-3">
                <label class="form-label small">Mot de passe</label>
                <input type="password" name="mot_de_passe" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary">Se connecter</button>
        </form>
    </div>
</div>

</body>
</html>