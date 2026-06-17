<?php
// Démarrage du tampon pour éviter les erreurs "Headers already sent"
ob_start();

use App\Database;

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// ===================================================================
// EXTENSION DE TCPDF POUR LES EN-TÊTES ET L'ARRIÈRE-PLAN (FILIGRANE)
// ===================================================================
class CustomTCPDF extends TCPDF {
    // Redéfinition de la méthode Header pour gérer le filigrane sur CHAQUE page
    public function Header() {
        // Chemin vers le logo d'arrière-plan
        $bg_logo = 'static/logo_2.jfif'; 
        
        if (file_exists($bg_logo)) {
            // Sauvegarder l'état actuel du PDF
            $this->startTransform();
            
            // Fixation stricte de l'opacité à 15% (0.15)
            $this->setAlpha(0.15);
            
            // Taille configurée à 130mm de large et centrée pour un format A4
            // Calcul du centrage horizontal : (210mm - 130mm) / 2 = 40mm
            $this->Image($bg_logo, 40, 80, 130, 0, '', '', '', false, 300, '', false, false, 0, false, false, false);
            
            // Restaurer l'état initial pour le reste des éléments
            $this->stopTransform();
        }
    }
}

// 1. Initialisation de l'objet CustomTCPDF
$pdf = new CustomTCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator('BUNEC-SYS');
$pdf->SetTitle('Dossier Verification Mariage'); 
$pdf->setPrintHeader(true); // Activé pour dessiner le filigrane via la classe héritée
$pdf->setPrintFooter(false);
$pdf->SetAutoPageBreak(FALSE, 10); // Contrôle précis des fins de page

// 2. Récupération des données
$demand_id = $_GET['id'] ?? null;
$db = Database::getConnection();

$stmt = $db->prepare('
    SELECT dm.*, 
           dos.noms_demandeur, 
           dos.id AS dossier_display_id, 
           dos.contact, 
           dos.address
    FROM demande_mariage dm
    JOIN dossier dos ON dm.dossier_id = dos.id
    WHERE dm.id = :id LIMIT 1
');
$stmt->execute(['id' => $demand_id]);
$demand = $stmt->fetch();

if ($demand) {
    log_actions(
        $db, 
        'demande_mariage',                     
        $_SESSION['user_id'] ?? 0,                  
        'tratement_mariage_non_resultat',      
        $demand_id                             
    );

    $updateStmt = $db->prepare('
        UPDATE demande_mariage 
        SET status = :status 
        WHERE id = :id
    ');
    $updateStmt->execute([
        'status' => 'traiter_non_trouver',
        'id'     => $demand_id
    ]);
}

// Sécurité : Si la demande n'existe pas
if (!$demand) {
    die("Erreur : La demande d'ID " . htmlspecialchars($demand_id) . " est introuvable.");
}

$current_matricule = $_SESSION['matricule'] ?? null;
$current_type      = $_SESSION['type'] ?? null;
$signatory_data    = null;

// ===================================================================
// LOGIQUE SIGNATAIRE ET RÉFÉRENCE DYNAMIQUE
// ===================================================================
$referencePath = "/L/BUNEC/DG/SERVICE/SS/SIGLE/"; // Valeur par défaut

if ($current_matricule) {
    // Jointure pour récupérer les infos de hiérarchie
    $stmt_info = $db->prepare('
        SELECT 
            a.nom, a.prenom, a.sigle, 
            s.nom_service, 
            ss.nom_sous_service 
        FROM agent a
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN sub_services ss ON a.sub_service_id = ss.id
        WHERE a.matricule = :m LIMIT 1
    ');
    $stmt_info->execute(['m' => $current_matricule]);
    $signatory_data = $stmt_info->fetch(PDO::FETCH_ASSOC);

    if ($signatory_data) {
        $svc = strtoupper($signatory_data['nom_service'] ?? 'SERVICE');
        $sub = strtoupper($signatory_data['nom_sous_service'] ?? 'SS');
        $sig = strtoupper($signatory_data['sigle'] ?? 'XXX');
        
        $referencePath = "/L/BUNEC/DG/" . $svc . "/" . $sub . "/" . $sig ;
        $final_name = $signatory_data['nom'] . ' ' . $signatory_data['prenom'];
    }
}
$final_name = $final_name ?? 'Signature Agent';



// 4. Préparation des variables et formatage
$session_user_id = $_SESSION['user_id'] ?? 'N/A';
$civilite = (strtoupper($demand['sexe'] ?? '') == 'M') ? "MONSIEUR" : "MADAME";
$dateSaisie = ($demand['date_heur']) ? date('d/m/Y', strtotime($demand['date_heur'])) : date('d/m/Y');
$dateMariage = ($demand['date_mariage']) ? date('d/m/Y', strtotime($demand['date_mariage'])) : "N/A";
$dateActe = ($demand['date_acte']) ? date('d/m/Y', strtotime($demand['date_acte'])) : "N/A";
$conjoints = strtoupper($demand['noms_epoux'] ?? '') . " et " . strtoupper($demand['noms_epouse'] ?? '');

// -------------------------------------------------------------------
// CONFIGURATION DYNAMIQUE DU LIEN DU QR CODE & STYLE
// -------------------------------------------------------------------
$filename  = "Dossier_Mariage_" . $demand['id'] . ".pdf";
$relativeDBPath = 'archives/' . $filename;

$baseUrl = 'https://sitebunec.gamer.free/'; 
$qrUrl   = $baseUrl . $relativeDBPath; 

$qrStyle = [
    'border'        => false,
    'vpadding'      => 0,
    'hpadding'      => 0,
    'fgcolor'       => [0, 0, 0], 
    'bgcolor'       => false,
    'module_width'  => 1,
    'module_height' => 1,
];


// ==========================================
// PAGE 1 : NOTIFICATION DE RÉSULTAT (REJET)
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

// --- EN-TÊTE ---
$pdf->SetFont('times', '', 7);
$headerHTML = '
<table width="100%">
    <tr>
        <td width="35%" align="center">REPUBLIQUE DU CAMEROUN<br><i>Paix - Travail - Patrie</i><br>********<br>BUREAU NATIONAL DE L\'ETAT CIVIL<br>********<br>DIRECTION GENERALE<br>********<br>DIVISION DES SYSTEMES D\'INFORMATION<br>********<br></td>
        <td width="30%" align="center"></td>
        <td width="35%" align="center">REPUBLIC OF CAMEROON<br><i>Peace - Work - Fatherland</i><br>********<br>NATIONAL CIVIL STATUS REGISTRATION OFFICE<br>********<br>GENERAL DIRECTORATE<br>********<br>INFORMATION SYSTEMS DIVISION<br>********<br></td>
    </tr>
</table>';
$pdf->writeHTML($headerHTML, true, false, true, false, '');

if (file_exists('static/logo.jfif')) {
    $pdf->Image('static/logo.jfif', 93, 12, 24, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
}

// --- RÉFÉRENCES ET DESTINATAIRE ---
$pdf->Ln(40);
$pdf->SetFont('times', '', 12);
$pdf->Cell(50, 7, "N° ..................... " . $referencePath , 0, 0, 'L');
$pdf->Cell(0, 7, "Yaoundé, le " . date('d/m/Y'), 0, 1, 'R');

$pdf->Ln(5);
$pdf->SetFont('times', 'B', 12);
$pdf->SetX(120);
$pdf->Cell(70, 6, "LE DIRECTEUR GENERAL", 0, 1, 'R');

$pdf->SetX(95);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(70, 6, "À", 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12); 
$pdf->SetTextColor(0, 0, 0);   
$pdf->Cell(70, 6, strtoupper($demand['noms_demandeur']), 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12);
$pdf->SetTextColor(0, 0, 0);       
$pdf->Cell(70, 6, ($demand['contact'] ?? 'Contact non spécifié'), 0, 1, 'R');


// --- OBJET ---
$pdf->Ln(10);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(15, 7, "Objet :", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "délivrance d'une attestation d'existence de la souche d'acte de mariage.", 0, 1, 'L');

// --- CORPS DU TEXTE ---
$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, $civilite . ",", 0, 1, 'L');

$pdf->Ln(5);
$lettreBody = "          Comme suite à votre correspondance datant du " . $dateSaisie . ", relative à la vérification et l'authentification à la souche numérique de l'acte de mariage n° " . ($demand['numero_acte'] ?? 'N/A') . " dressé le " . $dateActe . " à " . ($demand['centre_etat'] ?? 'N/A') . " liant les nommés " . $conjoints . ",\n\n";
$lettreBody .= "          J'ai l'honneur de vous faire connaître qu'à l'issue des recherches effectuées par les services compétents du Bureau National de l'Etat Civil, il n'a pas été possible de trouver la souche de l'acte de mariage visé.\n\n";
$lettreBody .= "          Veuillez agréer, " . $civilite . ", l'expression de ma considération distinguée.\n\n";
$pdf->MultiCell(0, 7, $lettreBody, 0, 'J');

// --- SIGNATURE ET QR CODE CÔTE À CÔTE (PAGE 1) ---
$pdf->SetY(250);
$currentY_P1 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,Q', 20, $currentY_P1, 24, 24, $qrStyle, 'N');

$pdf->SetY($currentY_P1 + 25);
$pdf->SetX(15);
$pdf->SetTextColor(0, 0, 0);

$pdf->SetY($currentY_P1);


$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, $final_name, 0, 1, 'R');


// ==========================================
// PAGE 2 : NOTE INTERNE (NÉGATIVE)
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

$pdf->SetFont('times', '', 7);
$pdf->writeHTML($headerHTML, true, false, true, false, '');

if (file_exists('static/logo.jfif')) {
    $pdf->Image('static/logo.jfif', 93, 12, 24, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
}

$pdf->Ln(40);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "NOTE N° " . str_pad($demand['number'] ?? 0, 6, '0', STR_PAD_LEFT) . $referencePath , 0, 1, 'C');
$pdf->MultiCell(0, 7, "À LA HAUTE ATTENTION DE MONSIEUR LE DIRECTEUR GENERAL DU\nBUREAU NATIONAL DE L'ETAT CIVIL", 0, 'C');

$pdf->Ln(5);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Ref : N°" . $demand['dossier_display_id'], 0, 1, 'L');
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(15, 7, "Objet :", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "demande d'attestation de souche d'acte de mariage.", 0, 1, 'L');

$pdf->Ln(8);
$bodyNote = "           L'usager " . strtoupper($demand['noms_demandeur']) . " a sollicité la vérification de l'acte de mariage liant M. " . strtoupper($demand['noms_epoux'] ?? '') . " et Mme " . strtoupper($demand['noms_epouse'] ?? '') . ", acte n° " . ($demand['numero_acte'] ?? 'N/A') . ".\n\n";
$bodyNote .= "          Après vérification dans la base de données nationale du BUNEC, il en ressort que la souche en question n'a pas été retrouvée.\n\n";
$bodyNote .= "          C'est ainsi qu'est soumis à votre haute signature le projet d'attestation de souche d'acte de mariage y afférent.\n\n";
$bodyNote .= "          Vos hautes instructions nous obligeraient.\n\n";

$pdf->SetFont('times', '', 12);
$pdf->MultiCell(0, 7, $bodyNote, 0, 'J');

// --- SIGNATURE AGENT ET QR CODE CÔTE À CÔTE (PAGE 2) ---
$pdf->SetY(250);
$currentY_P2 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P2, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P2);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Yaoundé, le " . date('d/m/Y'), 0, 1, 'R');
$pdf->Ln(2);


$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "DIRECTEUR GENERAL", 0, 1, 'R');



// ==========================================
// PAGE 3 : SCAN DE LA DEMANDE
// ==========================================
$img_path = $demand['chemin_scan'] ?? '';
$img_absolute_path = realpath($_SERVER['DOCUMENT_ROOT'] . $img_path);

if ($img_path && file_exists($img_absolute_path)) {
    $pdf->AddPage();
    $pdf->SetMargins(10, 10, 10);
    
    $pdf->SetFont('times', 'B', 14);
    $pdf->Cell(0, 15, "SCAN DE LA DEMANDE DE : " . strtoupper($demand['noms_demandeur']), 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->Image($img_absolute_path, 10, 30, 190, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
} 


// --- LOGIQUE DE STOCKAGE ET REMPLACEMENT ---
$baseDir = realpath(__DIR__ . '/../../'); 
$uploadDir = $baseDir . '/archives/';
$fullPath = $uploadDir . $filename;

// Vérification de l'existence d'une ancienne production
$checkStmt = $db->prepare('SELECT chemin_pdf FROM productions_mariage WHERE demande_id = :id LIMIT 1');
$checkStmt->execute(['id' => $demand['id']]);
$existingRecord = $checkStmt->fetch();

if ($existingRecord && !empty($existingRecord['chemin_pdf'])) {
    $oldFilePath = $baseDir . '/' . $existingRecord['chemin_pdf'];
    if (file_exists($oldFilePath)) {
        unlink($oldFilePath); 
    }
} elseif (file_exists($fullPath)) {
    unlink($fullPath);
}

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Enregistrement du fichier PDF physique
$pdf->Output($fullPath, 'F');

// Synchronisation base de données (Insert ou Update)
if ($existingRecord) {
    $updateProd = $db->prepare('
        UPDATE productions_mariage 
        SET chemin_pdf = :chemin, date_heur = CURRENT_TIMESTAMP 
        WHERE demande_id = :id
    ');
    $updateProd->execute([
        'chemin' => $relativeDBPath,
        'id'     => $demand['id']
    ]);
} else {
    $insertProd = $db->prepare('
        INSERT INTO productions_mariage (demande_id, chemin_pdf) 
        VALUES (:id, :chemin)
    ');
    $insertProd->execute([
        'id'     => $demand['id'],
        'chemin' => $relativeDBPath
    ]);
}

// Envoi immédiat au navigateur web
$pdf->Output($filename, 'I');
exit;