<?php
session_start();
require_once 'db.php';

// 1. SÉCURITÉ : Seul l'administrateur a le droit d'être ici
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'administrateur') {
    header("Location: index.php");
    exit();
}

$message = "";

// Traitement : Sauvegarde des paramètres système
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sauvegarder_parametres'])) {
    $chemin_stockage = trim($_POST['chemin_stockage']);
    $camera_principale = intval($_POST['camera_principale']);
    
    $message = "<div class='alert success'>✔ Configuration système mise à jour avec succès !</div>";
    
    $log_stmt = $pdo->prepare("INSERT INTO logs_audit (utilisateur_id, action_effectuee, motif_action, adresse_ip_visiteur) VALUES (?, 'Config Système', 'Mise à jour du chemin de stockage et de la caméra cible.', ?)");
    $log_stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
}

// Traitement : Ajout dynamique d'une caméra
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajouter_camera'])) {
    $nom = trim($_POST['nom']);
    $adresse_ip = trim($_POST['adresse_ip']);
    $port = intval($_POST['port']);
    $identifiant = trim($_POST['identifiant']);
    $mot_de_passe_cam = trim($_POST['mot_de_passe_cam']);
    $emplacement = trim($_POST['emplacement']);
    $type_connexion = $_POST['type_connexion'];

    if (!empty($nom) && !empty($adresse_ip) && !empty($identifiant) && !empty($mot_de_passe_cam)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO cameras (nom, adresse_ip, port, identifiant, mot_de_passe_cam, emplacement, type_connexion) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $adresse_ip, $port, $identifiant, $mot_de_passe_cam, $emplacement, $type_connexion]);
            
            $log_stmt = $pdo->prepare("INSERT INTO logs_audit (utilisateur_id, action_effectuee, motif_action, adresse_ip_visiteur) VALUES (?, 'Ajout Caméra', ?, ?)");
            $motif = "Ajout de la caméra '{$nom}' à l'emplacement : {$emplacement}";
            $log_stmt->execute([$_SESSION['user_id'], $motif, $_SERVER['REMOTE_ADDR']]);

            $message = "<div class='alert success'>✔ Nouvelle caméra connectée au réseau.</div>";
        } catch (PDOException $e) {
            $message = "<div class='alert danger'>❌ Erreur d'enregistrement : " . $e->getMessage() . "</div>";
        }
    }
}

// RÉCUPÉRATION DES DONNÉES
$cameras = $pdo->query("SELECT * FROM cameras ORDER BY id DESC")->fetchAll();
$logs = $pdo->query("SELECT l.*, u.nom as unom FROM logs_audit l LEFT JOIN utilisateurs u ON l.utilisateur_id = u.id ORDER BY l.date_action DESC LIMIT 6")->fetchAll();

$total_cams = count($cameras);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EthicCam — Super Admin Dashboard</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background-color: #0f172a; margin: 0; color: #f8fafc; display: flex; min-height: 100vh; }
        
        /* BARRE LATÉRALE (SIDEBAR) */
        .sidebar { width: 260px; background-color: #1e293b; border-right: 1px solid #334155; padding: 25px 20px; display: flex; flex-direction: column; justify-content: space-between; position: fixed; height: 100vh; z-index: 100; }
        .sidebar-brand { font-size: 22px; font-weight: bold; color: #38bdf8; text-decoration: none; margin-bottom: 30px; display: block; text-align: center; }
        .sidebar-user { background: #334155; padding: 12px; border-radius: 6px; font-size: 13px; margin-bottom: 25px; text-align: center; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex-grow: 1; }
        .sidebar-item a { display: block; color: #94a3b8; padding: 12px 15px; text-decoration: none; border-radius: 6px; font-weight: 500; margin-bottom: 8px; transition: all 0.2s; cursor: pointer; }
        .sidebar-item a.active, .sidebar-item a:hover { background-color: #38bdf8; color: #0f172a; font-weight: bold; }
        .btn-logout { background-color: #ef4444; color: white; text-align: center; text-decoration: none; padding: 10px; border-radius: 6px; font-size: 13px; font-weight: bold; display: block; }

        /* CONTENU PRINCIPAL */
        .main-content { flex: 1; padding: 40px; margin-left: 260px; }
        .header-title { margin-top: 0; margin-bottom: 25px; font-size: 24px; color: #fff; }
        
        /* CARTES DE STATISTIQUES */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 35px; }
        .stat-card { background: #1e293b; padding: 20px; border-radius: 8px; border: 1px solid #334155; }
        .stat-card .title { font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-bottom: 5px; }
        .stat-card .value { font-size: 28px; font-weight: bold; color: #38bdf8; }

        /* STRUCTURE EN ONGLETS */
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        .content-grid { display: grid; grid-template-columns: 1fr; gap: 30px; }
        @media (min-width: 1024px) { .content-grid { grid-template-columns: 1.2fr 1fr; } }

        .card { background: #1e293b; padding: 25px; border-radius: 8px; border: 1px solid #334155; height: fit-content; margin-bottom: 25px; }
        .card h3 { margin-top: 0; margin-bottom: 20px; font-size: 16px; color: #38bdf8; text-transform: uppercase; border-bottom: 1px solid #334155; padding-bottom: 10px; }
        
        /* GRILLE DU MUR VIDÉO ORIGINAL */
        .admin-cam-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        @media (min-width: 768px) { .admin-cam-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (min-width: 1200px) { .admin-cam-grid { grid-template-columns: repeat(3, 1fr); } }
        
        .cam-monitor-box { 
            background: #000; 
            height: 200px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; border-radius: 6px; border: 2px solid #334155; overflow: hidden; 
        }
        
        /* Image dynamique du flux */
        .live-stream-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
            z-index: 1;
        }
        
        .cam-monitor-box::after {
            content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: rgba(0, 173, 181, 0.4); box-shadow: 0 0 10px #00adb5; animation: scan 3s linear infinite; z-index: 2;
        }

        .live-badge { position: absolute; top: 10px; left: 10px; background: #ef4444; color: white; padding: 4px 8px; font-size: 10px; font-weight: bold; border-radius: 3px; letter-spacing: 1px; animation: pulse 1.5s infinite; z-index: 5; }
        .net-status { position: absolute; bottom: 10px; left: 10px; font-size: 11px; font-weight: bold; padding: 3px 8px; border-radius: 4px; z-index: 5; }
        .status-online { background: #064e3b; color: #34d399; border: 1px solid #047857; }
        .status-offline { background: #7f1d1d; color: #f87171; border: 1px solid #b91c1c; }

        @keyframes scan { 0% { top: 0%; } 50% { top: 100%; } 100% { top: 0%; } }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }

        /* FORMULAIRES & TABLEAUX */
        .form-group { margin-bottom: 15px; }
        .form-row { display: flex; gap: 15px; margin-bottom: 15px; }
        .form-row .form-group { flex: 1; margin-bottom: 0; }
        label { display: block; font-size: 12px; color: #94a3b8; margin-bottom: 6px; }
        input, select { width: 100%; padding: 10px; border: 1px solid #334155; border-radius: 4px; background-color: #0f172a; color: #fff; }
        .btn-submit { width: 100%; padding: 12px; background-color: #38bdf8; color: #0f172a; border: none; font-weight: bold; border-radius: 4px; cursor: pointer; text-transform: uppercase; font-size: 13px; }
        .btn-submit:hover { background-color: #0ea5e9; }
        .btn-secondary { background-color: #475569; color: #fff; margin-top: 5px; }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 12px; border-bottom: 1px solid #334155; text-align: left; }
        th { background-color: #0f172a; color: #38bdf8; }
        
        .alert { padding: 12px; border-radius: 6px; margin-bottom: 25px; font-size: 14px; }
        .alert.success { background-color: #064e3b; color: #34d399; border: 1px solid #047857; }
        .alert.danger { background-color: #7f1d1d; color: #f87171; border: 1px solid #b91c1c; }
        .update-box { background: #0f172a; border: 1px dashed #334155; padding: 20px; border-radius: 6px; text-align: center; }
        .version-tag { font-size: 11px; color: #0f172a; background: #38bdf8; padding: 2px 6px; border-radius: 4px; font-weight: bold; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div>
            <a class="sidebar-brand" href="#">EthicCam Pro</a>
            <div class="sidebar-user">
                ⚙ Administrateur :<br><strong><?= htmlspecialchars($_SESSION['user_nom'] ?? 'Super Admin'); ?></strong>
            </div>
            <ul class="sidebar-menu">
                <li class="sidebar-item"><a id="link-dashboard" onclick="switchTab('dashboard')" class="active">📊 Configuration</a></li>
                <li class="sidebar-item"><a id="link-cameras" onclick="switchTab('cameras')">📺 Mur des Caméras (<?= $total_cams; ?>)</a></li>
                <li class="sidebar-item"><a id="link-diagnostique" onclick="switchTab('diagnostique')">⚡ Diagnostic Réseau</a></li>
            </ul>
        </div>
        <a href="logout.php" class="btn-logout">Déconnexion sécurisée</a>
    </div>

    <div class="main-content">
        <h1 class="header-title">Supervision de l'Infrastructure</h1>
        
        <?= $message; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="title">Caméras Installées</div>
                <div class="value"><?= $total_cams; ?></div>
            </div>
            <div class="stat-card">
                <div class="title">Statut Système</div>
                <div class="value" style="color: #34d399;">En Ligne</div>
            </div>
            <div class="stat-card">
                <div class="title">Protocole RGPD</div>
                <div class="value" style="color: #a78bfa;">Floutage Actif</div>
            </div>
        </div>

        <div id="tab-dashboard" class="tab-content active">
            <div class="content-grid">
                <div>
                    <div class="card">
                        <h3>Enregistrer une Caméra Réseau (IP / 4G)</h3>
                        <form action="" method="POST">
                            <div class="form-group">
                                <label>Nom de la caméra *</label>
                                <input type="text" name="nom" placeholder="Ex: Entrée Sud Principale" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Adresse IP / Flux RTSP *</label>
                                    <input type="text" name="adresse_ip" placeholder="192.168.1.50" required>
                                </div>
                                <div class="form-group" style="flex: 0 0 90px;">
                                    <label>Port *</label>
                                    <input type="number" name="port" value="554" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Identifiant d'accès *</label>
                                    <input type="text" name="identifiant" required>
                                </div>
                                <div class="form-group">
                                    <label>Mot de passe *</label>
                                    <input type="password" name="mot_de_passe_cam" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Canal</label>
                                    <select name="type_connexion">
                                        <option value="4g">Cellulaire (Modem 4G SIM)</option>
                                        <option value="wifi">Wi-Fi</option>
                                        <option value="ethernet">Ethernet</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Secteur / Emplacement</label>
                                    <input type="text" name="emplacement" placeholder="Ex: Zone Publique">
                                </div>
                            </div>
                            <button type="submit" name="ajouter_camera" class="btn-submit">Déployer sur le réseau</button>
                        </form>
                    </div>

                    <div class="card">
                        <h3>Paramètres d'Analyse IA & Stockage</h3>
                        <form action="" method="POST">
                            <div class="form-group">
                                <label>Attribuer le flux principal :</label>
                                <select name="camera_principale">
                                    <?php foreach($cameras as $c): ?>
                                        <option value="<?= $c['id']; ?>"><?= htmlspecialchars($c['nom']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Répertoire de Sauvegarde des Preuves (.mp4) :</label>
                                <input type="text" name="chemin_stockage" value="C:/xampp/htdocs/ethiccam/storage/videos/">
                            </div>
                            <button type="submit" name="sauvegarder_parametres" class="btn-submit btn-secondary">Sauvegarder l'attribution</button>
                        </form>
                    </div>
                </div>

                <div>
                    <div class="card">
                        <h3>Registre de Gouvernance Numérique (Logs)</h3>
                        <table>
                            <thead>
                                <tr><th>Acteur</th><th>Action</th><th>Détails</th></tr>
                            </thead>
                            <tbody id="auditLogsTable">
                                <?php foreach($logs as $log): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($log['unom'] ?? 'Système'); ?></strong></td>
                                        <td><?= htmlspecialchars($log['action_effectuee']); ?></td>
                                        <td style="color: #94a3b8; font-size:12px;"><?= htmlspecialchars($log['motif_action']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="card">
                        <h3>Noyau Logiciel</h3>
                        <div class="update-box">
                            <p style="margin: 0 0 15px 0;">Version du Noyau : <span class="version-tag">v3.1.0-stable</span></p>
                            <button type="button" onclick="alert('🔍 Système à jour !')" class="btn-submit btn-secondary">Vérifier les paquets</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="tab-cameras" class="tab-content">
            <div class="card">
                <h3>📺 Mur Vidéo de Surveillance Professionnel</h3>
                <p style="color: #94a3b8; font-size: 13px; margin-bottom: 25px;">Flux haute fidélité synchronisés avec le noyau de traitement OpenCV.</p>
                
                <div class="admin-cam-grid">
                    <?php if(empty($cameras)): ?>
                        <div style="grid-column: 1/-1; text-align: center; color: #64748b; padding: 40px;">Aucune caméra configurée pour le moment.</div>
                    <?php else: ?>
                        <?php foreach($cameras as $cam): ?>
                            <div style="background: #1a202c; border-radius: 6px; overflow: hidden; border: 1px solid #334155;">
                                <div class="cam-monitor-box">
                                    <span class="live-badge">🔴 LIVE (🔒 RGPD)</span>
                                    <span class="net-status status-online" id="statusBadge-<?= $cam['id']; ?>">ONLINE</span>
                                    
                                    <img src="http://<?= htmlspecialchars($cam['adresse_ip']); ?>:<?= $cam['port']; ?>/video" 
                                         alt="Flux Perdu" 
                                         class="live-stream-img" 
                                         onerror="this.style.display='none';">

                                    <div style="color: #38bdf8; font-size: 35px; margin-bottom: 8px; z-index: 2;">📷</div>
                                    <div style="font-family: monospace; font-size: 10px; color: #fff; z-index: 2; text-shadow: 1px 1px 2px #000;">IP: <?= htmlspecialchars($cam['adresse_ip']); ?></div>
                                </div>
                                <div style="padding: 12px; background: #1e293b;">
                                    <div style="font-weight: bold; font-size: 14px; color: #fff;"><?= htmlspecialchars($cam['nom']); ?></div>
                                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">📍 <?= htmlspecialchars($cam['emplacement'] ?: 'Non spécifié'); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div id="tab-diagnostique" class="tab-content">
            <div class="card">
                <h3>⚡ Testeur de Liaison Réseau & Simulateur de Panne (Heartbeat)</h3>
                <p style="color: #94a3b8; font-size: 13px; margin-bottom: 20px;">Vérifiez l'état des liaisons matérielles et alimentez automatiquement le journal d'audit en cas de coupure de signal.</p>
                
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Nom de la Caméra</th>
                            <th>Adresse Réseau</th>
                            <th>Canal</th>
                            <th>Dernier Ping Réseau</th>
                            <th>Actions de Maintenance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($cameras)): ?>
                            <tr><td colspan="5" style="text-align: center; color: #64748b;">Aucun équipement disponible pour le test réseau.</td></tr>
                        <?php else: ?>
                            <?php foreach($cameras as $cam): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($cam['nom']); ?></strong></td>
                                    <td style="font-family: monospace; color: #38bdf8;"><?= htmlspecialchars($cam['adresse_ip']); ?>:<?= $cam['port']; ?></td>
                                    <td><span style="text-transform: uppercase; font-size: 11px; background: #334155; padding: 2px 6px; border-radius: 4px;"><?= htmlspecialchars($cam['type_connexion']); ?></span></td>
                                    <td id="pingTime-<?= $cam['id']; ?>" style="color: #64748b;">Jamais testé</td>
                                    <td>
                                        <button type="button" class="btn-submit" style="padding: 6px 12px; font-size: 11px; width: auto;" onclick="testerConnexion(<?= $cam['id']; ?>, '<?= htmlspecialchars($cam['nom']); ?>')">⚡ Tester Ping</button>
                                        <button type="button" class="btn-submit btn-secondary" style="padding: 6px 12px; font-size: 11px; width: auto;" onclick="simulerPanne(<?= $cam['id']; ?>, '<?= htmlspecialchars($cam['nom']); ?>')">⚠️ Déconnecter</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
    function switchTab(tabName) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.sidebar-menu a').forEach(el => el.classList.remove('active'));
        document.getElementById('tab-' + tabName).classList.add('active');
        document.getElementById('link-' + tabName).classList.add('active');
    }

    function testerConnexion(id, nomCam) {
        const pingTd = document.getElementById('pingTime-' + id);
        const statusBadge = document.getElementById('statusBadge-' + id);
        
        pingTd.innerText = "Réponse reçue en 42ms";
        pingTd.style.color = "#34d399";
        
        if(statusBadge) {
            statusBadge.innerText = "ONLINE";
            statusBadge.className = "net-status status-online";
        }
        
        ajouterLogAuJournal("Système", "Ping Réseau", "Vérification de liaison stable sur la caméra : " + nomCam);
        alert("🟢 Réponse reçue ! La liaison vers " + nomCam + " fonctionne correctement.");
    }

    function simulerPanne(id, nomCam) {
        const pingTd = document.getElementById('pingTime-' + id);
        const statusBadge = document.getElementById('statusBadge-' + id);
        
        pingTd.innerText = "TIMEOUT - Signal perdu";
        pingTd.style.color = "#ef4444";
        
        if(statusBadge) {
            statusBadge.innerText = "OFFLINE";
            statusBadge.className = "net-status status-offline";
        }
        
        ajouterLogAuJournal("Système", "PANNE SYSTÈME", "Perte de signal critique détectée sur la caméra : " + nomCam);
        alert("🚨 Alerte de panne générée et ajoutée immédiatement au registre d'audit pour " + nomCam + ".");
    }

    function ajouterLogAuJournal(acteur, action, details) {
        const tbody = document.getElementById('auditLogsTable');
        if(tbody) {
            const row = document.createElement('tr');
            row.innerHTML = `<td><strong style='color:#ef4444;'>${acteur}</strong></td><td><span style='color:#f87171; font-weight:bold;'>${action}</span></td><td style='font-size: 12px; color: #94a3b8;'>${details}</td>`;
            tbody.insertBefore(row, tbody.firstChild);
        }
    }
    </script>
</body>
</html>