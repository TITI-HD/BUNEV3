<?php
// No need for require_once here if your index.php already loads them!
use App\Database;

$statusMessage = "";

if (!function_exists('generate_unique_id')) {
    function generate_unique_id() {
        return bin2hex(random_bytes(16)); 
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricule      = trim($_POST['matricule'] ?? '');
    $plain_password = $_POST['password'] ?? '';
    
    $nom       = !empty($_POST['nom']) ? strtoupper(trim($_POST['nom'])) : 'ADMIN';
    $prenom    = !empty($_POST['prenom']) ? ucfirst(trim($_POST['prenom'])) : 'SYSTEM';
    $structure = !empty($_POST['structure']) ? trim($_POST['structure']) : 'DIRECTION GENERALE';
    $sexe      = $_POST['sexe'] ?? 'M';
    $commune   = !empty($_POST['commune']) ? trim($_POST['commune']) : 'Yaoundé';

    if (empty($matricule) || empty($plain_password)) {
        $statusMessage = "<div class='alert alert-danger'>❌ Matricule and Password are required.</div>";
    } else {
        try {
            $db = Database::getConnection();
            
            $check = $db->prepare('SELECT id FROM users WHERE matricule = :m');
            $check->execute(['m' => $matricule]);
            
            if ($check->fetch()) {
                $statusMessage = "<div class='alert alert-warning'>ℹ️ User '$matricule' already exists.</div>";
            } else {
                $db->beginTransaction();
                
                $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
                $userId = generate_unique_id();

                $stmtUser = $db->prepare('INSERT INTO users (id, matricule, password, type, statues) VALUES (:id, :m, :p, :t, :s)');
                $stmtUser->execute([
                    'id' => $userId,
                    'm'  => $matricule,
                    'p'  => $hashed_password,
                    't'  => 'super_agent', 
                    's'  => 'disconnected'
                ]);

                $stmtProfile = $db->prepare('INSERT INTO super_agent (id, matricule, structure, nom, prenom, sexe, commune) VALUES (:id, :m, :str, :n, :pr, :sx, :com)');
                $stmtProfile->execute([
                    'id'  => $userId,
                    'm'   => $matricule,
                    'str' => $structure,
                    'n'   => $nom,
                    'pr'  => $prenom,
                    'sx'  => $sexe, 
                    'com' => $commune
                ]);

                $db->commit();
                $statusMessage = "<div class='alert alert-success'>✅ Success! User <strong>$matricule</strong> created.</div>";
            }
        } catch (\Exception $e) {
            if (isset($db) && $db->inTransaction()) { 
                $db->rollBack(); 
            }
            $statusMessage = "<div class='alert alert-danger'>❌ <strong>SQL Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BUNEC System Registration</title>
    <style>
        :root {
            --primary: #1e3a8a;
            --primary-hover: #1d4ed8;
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #10b981;
            --success-bg: #ecfdf5;
            --warning: #f59e0b;
            --warning-bg: #fffbeb;
            --danger: #ef4444;
            --danger-bg: #fef2f2;
        }

        body { 
            font-family: 'Inter', system-ui, -apple-system, sans-serif; 
            background: var(--bg-body); 
            color: var(--text-main);
            display: flex; 
            justify-content: center; 
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px; 
        }

        .card { 
            background: var(--bg-card); 
            padding: 2.5rem; 
            border-radius: 16px; 
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05); 
            width: 100%; 
            max-width: 850px; /* Élargi pour accueillir les colonnes */
            box-sizing: border-box;
        }

        h2 {
            margin-top: 0;
            margin-bottom: 0.5rem;
            color: var(--primary);
            font-size: 1.75rem;
            font-weight: 700;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 2rem;
        }

        /* Conteneur en grille pour aligner horizontalement */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr); /* 2 colonnes égales */
            gap: 1.25rem; /* Espace entre les champs */
        }

        .section-title {
            grid-column: span 2; /* Prend toute la largeur */
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin: 1.5rem 0 0.5rem 0;
            display: flex;
            align-items: center;
        }

        .section-title::after {
            content: "";
            flex: 1;
            margin-left: 10px;
            height: 1px;
            background: var(--border);
        }

        /* S'assure que le bouton prend toute la largeur de la grille */
        .form-actions {
            grid-column: span 2;
            margin-top: 1rem;
        }

        /* Alertes Messages */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            border: 1px solid transparent;
        }
        .alert-success { background: var(--success-bg); color: #065f46; border-color: #a7f3d0; }
        .alert-warning { background: var(--warning-bg); color: #92400e; border-color: #fde68a; }
        .alert-danger { background: var(--danger-bg); color: #991b1b; border-color: #fca5a5; }

        /* Formulaire */
        .form-group {
            display: flex;
            flex-direction: column;
        }

        label { 
            font-size: 0.85rem; 
            color: var(--text-main); 
            font-weight: 600; 
            margin-bottom: 0.5rem;
        }

        input, select { 
            width: 100%; 
            padding: 12px 14px; 
            border: 1px solid var(--border); 
            border-radius: 8px; 
            box-sizing: border-box; 
            font-size: 0.95rem;
            background: #fafafa;
            color: var(--text-main);
            transition: all 0.2s ease;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(30, 58, 138, 0.1);
        }

        button { 
            width: 100%; 
            padding: 14px; 
            background: var(--primary); 
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: 600; 
            font-size: 1rem;
            transition: background-color 0.2s ease, transform 0.1s ease;
        }

        button:hover { 
            background: var(--primary-hover); 
        }

        button:active {
            transform: scale(0.98);
        }

        /* Responsive : repasse sur une seule colonne sur mobile */
        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            .section-title, .form-actions {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>Enregistrer un Agent</h2>
        <p class="subtitle">Formulaire de création de compte Super Agent (BUNEC)</p>
        
        <?php echo $statusMessage; ?>
        
        <form method="POST" action="">
            <div class="form-grid">
                
                <div class="form-group">
                    <label for="matricule">Matricule *</label>
                    <input type="text" id="matricule" name="matricule" required placeholder="Ex: SU3000">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe *</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>
                
                <div class="section-title">Informations Complémentaires</div>
                
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="ADMIN">
                </div>
                
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" placeholder="SYSTEM">
                </div>
                
                <div class="form-group">
                    <label for="structure">Structure</label>
                    <input type="text" id="structure" name="structure" placeholder="DIRECTION GENERALE">
                </div>
                
                <div class="form-group">
                    <label for="sexe">Sexe</label>
                    <select id="sexe" name="sexe">
                        <option value="M">Masculin</option>
                        <option value="F">Féminin</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit">Créer le compte</button>
                </div>
                
            </div>
        </form>
    </div>
</body>
</html>