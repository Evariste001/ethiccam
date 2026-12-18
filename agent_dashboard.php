<?php
session_start();
require_once 'db.php';

// 1. SÉCURITÉ : Seul l'agent ou l'administrateur peut voir cette interface
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'administrateur')) {
    header("Location: login.php");
    exit();
}

$message = "";

// Traitement de la ronde virtuelle par l'agent
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['soumettre_ronde'])) {
    $verif_floutage = isset($_POST['verif_floutage']) ? "Conforme" : "Non vérifié";
    $verif_liaison = isset($_POST['verif_liaison']) ? "Stable" : "Instable";
    $observations = trim($_POST['observations']);
    
    // Enregistrement dans la table d'audit
    $stmt = $pdo->prepare("INSERT INTO logs_audit (utilisateur_id, action_effectuee, motif_action, adresse_ip_visiteur) VALUES (?, 'Ronde Virtuelle', ?, ?)");
    $details = "Ronde effectuée. Floutage IA: {$verif_floutage} | Réseau: {$verif_liaison}. Note: {$observations}";
    $stmt->execute([$_SESSION['user_id'], $details, $_SERVER['REMOTE_ADDR']]);
    
    $message = "<div class='alert success'>✔ Rapport de ronde virtuelle enregistré et transmis à l'administrateur !</div>";
}

// Récupération des caméras pour le mur vidéo
$cameras = $pdo->query("SELECT * FROM cameras ORDER BY id DESC")->fetchAll();
$total_cams = count($cameras);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EthicCam — Console de Surveillance Agent</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background-color: #0f172a; margin: 0; color: #f8fafc; display: flex; min-height: 100vh; }
        
        /* SIDEBAR AGENT */
        .sidebar { width: 260px; background-color: #1e293b; border-right: 1px solid #334155; padding: 25px 20px; display: flex; flex-direction: column; justify-content: space-between; position: fixed; height: 100vh; z-index: 100; }
        .sidebar-brand { font-size: 22px; font-weight: bold; color: #38bdf8; text-decoration: none; margin-bottom: 30px; display: block; text-align: center; }
        .sidebar-user { background: #334155; padding: 12px; border-radius: 6px; font-size: 13px; margin-bottom: 25px; text-align: center; border-left: 4px solid #34d399; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex-grow: 1; }
        .sidebar-item a { display: block; color: #94a3b8; padding: 12px 15px; text-decoration: none; border-radius: 6px; font-weight: 500; margin-bottom: 8px; transition: all 0.2s; cursor: pointer; }
        .sidebar-item a.active, .sidebar-item a:hover { background-color: #38bdf8; color: #0f172a; font-weight: bold; }
        .btn-logout { background-color: #ef4444; color: white; text-align: center; text-decoration: none; padding: 10px; border-radius: 6px; font-size: 13px; font-weight: bold; display: block; }

        /* CONTENU */
        .main-content { flex: 1; padding: 40px; margin-left: 260px; }
        .header-title { margin-top: 0; margin-bottom: 25px; font-size: 24px; color: #fff; }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        .layout-grid { display: grid; grid-template-columns: 1fr; gap: 30px; }
        @media (min-width: 1024px) { .layout-grid { grid-template-columns: 1.4fr 1fr; } }

        .card { background: #1e293b; padding: 25px; border-radius: 8px; border: 1px solid #334155; height: fit-content; margin-bottom: 25px; }
        .card h3 { margin-top: 0; margin-bottom: 15px; font-size: 16px; color: #38bdf8; text-transform: uppercase; border-bottom: 1px solid #334155; padding-bottom: 10px; }
        
        /* LE MUR DE CAMÉRAS */
        .admin-cam-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        @media (min-width: 768px) { .admin-cam-grid { grid-template-columns: repeat(2, 1fr); } }
        
        .cam-monitor-box { 
            background: #000; 
            height: 180px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; border-radius: 6px; border: 2px solid #334155; overflow: hidden; 
        }
        
        /* Image du flux vidéo */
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
        .net-status { position: absolute; bottom: 10px; left: 10px; font-size: 11px; font-weight: bold; padding: 3px 8px; border-radius: 4px; z-index: 5; background: #064e3b; color: #34d399; border: 1px solid #047857; }

        @keyframes scan { 0% { top: 0%; } 50% { top: 100%; } 100% { top: 0%; } }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }

        /* MODULE RONDE & FORMULAIRES */
        .check-item { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; background: #0f172a; padding: 10px; border-radius: 4px; border: 1px solid #334155; }
        .check-item input[type="checkbox"] { width: 18px; height: 18px; cursor: pointer; accent-color: #38bdf8; }
        .check-item label { color: #fff; cursor: pointer; font-size: 13px; }
        textarea { width: 100%; padding: 10px; border: 1px solid #334155; border-radius: 4px; background: #0f172a; color: white; resize: none; margin-top: 5px; }
        
        .btn-submit { width: 100%; padding: 12px; background-color: #38bdf8; color: #0f172a; border: none; font-weight: bold; border-radius: 4px; cursor: pointer; text-transform: uppercase; font-size: 13px; }
        .btn-submit:hover { background-color: #0ea5e9; }
        
        .alert { padding: 12px; border-radius: 6px; margin-bottom: 25px; font-size: 14px; background-color: #064e3b; color: #34d399; border: 1px solid #047857; }
        
        /* BOX QUIZ */
        .quiz-box { background: #0f172a; border: 1px solid #334155; padding: 15px; border-radius: 6px; margin-top: 10px; }
        .quiz-option { display: block; background: #1e293b; border: 1px solid #475569; padding: 10px; margin-top: 8px; border-radius: 4px; cursor: pointer; font-size: 13px; transition: 0.2s; }
        .quiz-option:hover { background: #334155; border-color: #38bdf8; }
        .score-display { font-size: 14px; font-weight: bold; color: #34d399; text-align: center; margin-top: 10px; background: #064e3b; padding: 6px; border-radius: 4px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div style="padding: 20px; text-align: center; border-bottom: 1px solid #334155; margin-bottom: 10px;">
    <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user_nom'] ?? 'Agent'); ?>&background=38bdf8&color=0f172a&size=128" 
         alt="Profil" style="width: 80px; height: 80px; border-radius: 50%; border: 3px solid #38bdf8; margin-bottom: 10px;">
    <div style="font-weight: bold; color: #fff;"><?= htmlspecialchars($_SESSION['user_nom'] ?? 'Agent'); ?></div>
    <div style="font-size: 11px; color: #94a3b8;">ID: #<?= $_SESSION['user_id'] ?? '000'; ?><div style="margin-top: auto; padding: 20px; text-align: center;">
    <a href="logout.php" style="color: #ef4444; font-weight: bold; text-decoration: none; padding: 10px; border: 1px solid #ef4444; border-radius: 5px; display: block;">
        Déconnexion
    </a>
</div></div>
</div>
            <a class="sidebar-brand" href="#">EthicCam Agent</a>
            <div class="sidebar-user">
                🟢 Opérateur en poste :<br><strong><?= htmlspecialchars($_SESSION['user_nom'] ?? 'Agent Terrain'); ?></strong>
            </div>
            <ul class="sidebar-menu">
                <li class="sidebar-item"><a id="link-mur" onclick="switchTab('mur')" class="active">📺 Mur de Surveillance (<?= $total_cams; ?>)</a></li>
                <li class="sidebar-item"><a id="link-quiz" onclick="switchTab('quiz')">🧠 Entraînement Éthique</a></li>
            </ul>
        </div>
       <a href="logout.php" style="color: #ef4444; text-decoration: none; display: block; margin-top: 10px; font-size: 14px;">
    🚪 Déconnexion
</a>
    </div>

    <div class="main-content">
        <h1 class="header-title">Poste de Contrôle des Flux</h1>
        
        <?= $message; ?>

        <div id="tab-mur" class="tab-content active">
            <div class="layout-grid">
                
                <div>
                    <div class="card">
                        <h3>📺 Écrans de Contrôle en Temps Réel</h3>
                        <div class="admin-cam-grid">
                            <?php if(empty($cameras)): ?>
                                <div style="color: #64748b; padding: 20px; grid-column: 1/-1; text-align: center;">Aucun périphérique réseau connecté.</div>
                            <?php else: ?>
                                <?php foreach($cameras as $cam): ?>
                                    <div style="background: #1a202c; border-radius: 6px; overflow: hidden; border: 1px solid #334155;">
                                        <div class="cam-monitor-box">
                                            <span class="live-badge">🔴 LIVE (🔒 RGPD)</span>
                                            <span class="net-status">ONLINE</span>
                                            
                                            <img src="http://<?= htmlspecialchars($cam['adresse_ip']); ?>:<?= $cam['port']; ?>/video" 
                                                 alt="Flux Perdu" 
                                                 class="live-stream-img" 
                                                 onerror="this.style.display='none';">
                                                 
                                            <div style="color: #38bdf8; font-size: 35px; margin-bottom: 8px; z-index: 2;">📷</div>
                                            <div style="font-family: monospace; font-size: 10px; color: #fff; z-index: 2; text-shadow: 1px 1px 2px #000;">IP: <?= htmlspecialchars($cam['adresse_ip']); ?></div>
                                        </div>
                                        <div style="padding: 12px; background: #1e293b;">
                                            <div style="font-weight: bold; font-size: 14px; color: #fff;"><?= htmlspecialchars($cam['nom']); ?></div>
                                            <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">📍 Location: <?= htmlspecialchars($cam['emplacement'] ?: 'Secteur public'); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="card" style="border: 2px solid #ef4444; background: #260a0a;">
    <h3 style="color: #ef4444; margin-top: 0;">📢 Signaler une Alerte</h3>
    <form action="traitement_incident.php" method="POST">
        <textarea name="message_alerte" rows="3" style="width:100%; background:#0f172a; color:white; border:1px solid #ef4444; padding:5px; margin-bottom:10px;" placeholder="Détaillez l'anomalie..." required></textarea>
        <button type="submit" style="width:100%; padding:10px; background:#ef4444; color:white; border:none; cursor:pointer; font-weight:bold; border-radius:4px;">
            🚨 Envoyer l'alerte
        </button>
    </form>
</div>
                            <div class="check-item">
                                <input type="checkbox" id="f2" name="verif_liaison" required>
                                <label for="f2">Les liaisons matérielles 4G/RTSP ne présentent aucune saccade.</label>
                            </div>
                            <div class="check-item">
                                <input type="checkbox" id="f3" required>
                                <label for="f3">Aucune anomalie ou comportement suspect dans le périmètre public.</label>
                            </div>
                            
                            <div style="margin-top: 15px; margin-bottom: 15px;">
                                <label style="display:block; font-size:12px; color:#94a3b8; margin-bottom:5px;">Rapport textuel d'observation :</label>
                                <textarea name="observations" rows="3" placeholder="Ex: RAS, flux fluides." required></textarea>
                            </div>
                            
                            <button type="submit" name="soumettre_ronde" class="btn-submit">Signer et transmettre la ronde</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        <div id="tab-quiz" class="tab-content">
            <div class="card" style="max-width: 650px; margin: 0 auto;">
                <h3>🧠 Test de Vigilance & Compétences Éthiques</h3>
                <p style="color: #94a3b8; font-size: 13px; margin-bottom: 20px;">Entraînez vos réflexes de sécurité publique et de respect de la vie privée pendant vos heures de veille.</p>
                
                <div class="quiz-box">
                    <div id="quiz-question" style="font-weight: bold; font-size: 15px; color: #fff; margin-bottom: 15px;">Chargement de la question...</div>
                    <div id="quiz-options"></div>
                    <div id="scoreBox" class="score-display">Score de vigilance : 0 XP</div>
                </div>
                <button type="button" class="btn-submit" style="margin-top: 15px; background-color: #475569; color: white;" onclick="chargerProchaineQuestion()">Question Suivante ➔</button>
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

    const questions = [
        {
            q: "Un officier de police vous demande de couper le floutage IA sans réquisition légale enregistrée. Que faites-vous ?",
            options: [
                { text: "Je refuse. Seul le Super Admin peut lever le floutage sous protocole légal conforme.", correct: true },
                { text: "Je coupe le floutage immédiatement pour coopérer.", correct: false }
            ]
        },
        {
            q: "Vous remarquez qu'un écran affiche 'TIMEOUT'. Quelle est votre action ?",
            options: [
                { text: "Je l'ignore et j'attends la fin de mon service.", correct: false },
                { text: "Je consigne l'incident dans mon rapport de ronde pour alerter la maintenance système.", correct: true }
            ]
        },
        {
            q: "Qu'est-ce que le floutage à la source dans EthicCam ?",
            options: [
                { text: "Le fait de flouter les visages directement sur le flux avant l'affichage pour protéger la vie privée.", correct: true },
                { text: "Une option facultative que l'on peut désactiver sans motif.", correct: false }
            ]
        }
    ];

    let indexActuel = 0;
    let score = 0;

    function chargerQuestion() {
        const qData = questions[indexActuel];
        document.getElementById('quiz-question').innerText = qData.q;
        const optionsDiv = document.getElementById('quiz-options');
        optionsDiv.innerHTML = "";
        
        qData.options.forEach(opt => {
            const btn = document.createElement('div');
            btn.className = "quiz-option";
            btn.innerText = opt.text;
            btn.onclick = () => verifierReponse(opt.correct, btn);
            optionsDiv.appendChild(btn);
        });
    }

    function verifierReponse(isCorrect, element) {
        if (isCorrect) {
            element.style.background = "#064e3b";
            element.style.borderColor = "#34d399";
            score += 50;
        } else {
            element.style.background = "#7f1d1d";
            element.style.borderColor = "#f87171";
        }
        document.getElementById('scoreBox').innerText = "Score de vigilance : " + score + " XP";
    }

    function chargerProchaineQuestion() {
        indexActuel = (indexActuel + 1) % questions.length;
        chargerQuestion();
    }

    // Lancement automatique
    chargerQuestion();
    </script>
    <footer style="
    background: #1e293b; 
    color: #94a3b8; 
    text-align: center; 
    padding: 10px; 
    font-size: 12px; 
    border-top: 1px solid #334155;
    position: fixed;
    bottom: 0;
    width: 100%;
">
    EthicCam v1.0 | © 2026 Système de Surveillance Éthique | <?= date('Y'); ?>
</footer><footer style="
    background: #1e293b; 
    color: #94a3b8; 
    text-align: center; 
    padding: 10px; 
    font-size: 12px; 
    border-top: 1px solid #334155;
    position: fixed;
    bottom: 0;
    width: 100%;
">
    EthicCam v1.0 | © 2026 Système de Surveillance Éthique | <?= date('Y'); ?>
</footer>
</body>
</html>