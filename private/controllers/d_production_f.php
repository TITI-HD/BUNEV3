<?php
use App\Database;

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// ===================================================================
// EXTENSION DE TCPDF POUR LES EN-TÊTES ET L'ARRIÈRE-PLAN (FILIGRANE)
// ===================================================================
class CustomTCPDF extends TCPDF {
    // Redéfinition de la méthode Header pour intégrer le filigrane sur CHAQUE page
    public function Header() {
        // Chemin vers le logo d'arrière-plan (Filigrane)
        $bg_logo = 'static/logo_2.jfif'; 
        
        if (file_exists($bg_logo)) {
            // Sauvegarder l'état actuel du PDF
            $this->startTransform();
            
            // Fixation stricte de l'opacité à 15% (0.15)
            $this->setAlpha(0.15);
            
            // Taille configurée à 130mm de large et centrée horizontalement sur un format A4
            // Calcul du centrage horizontal : (210mm - 130mm) / 2 = 40mm
            $this->Image($bg_logo, 40, 80, 130, 0, '', '', '', false, 300, '', false, false, 0, false, false, false);
            
            // Restaurer l'état initial pour le reste des éléments graphiques
            $this->stopTransform();
        }
    }
}

// 1. Initialisation de l'objet CustomTCPDF
$pdf = new CustomTCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator('BUNEC-SYS');
$pdf->SetTitle('Dossier Verification Deces');
$pdf->setPrintHeader(true); // Activé pour appliquer le filigrane dynamiquement sur chaque page
$pdf->setPrintFooter(false);
$pdf->SetAutoPageBreak(TRUE, 10);

// 2. Récupération des données DECES
$demand_id = $_GET['id'] ?? null;
$db = Database::getConnection();

$stmt = $db->prepare('
    SELECT d.*, dos.noms_demandeur, dos.id AS dossier_display_id, dos.contact, dos.address
    FROM demande_deces d
    JOIN dossier dos ON d.dossier_id = dos.id
    WHERE d.id = :id LIMIT 1
');
$stmt->execute(['id' => $demand_id]);

$demand = $stmt->fetch();

if ($demand) {
    log_actions(
        $db, 
        'demande_deces',
        $_SESSION['user_id'],
        'tratement_deces_non_resultat',
        $demand_id
    );

    $updateStmt = $db->prepare('
        UPDATE demande_deces
        SET status = :status 
        WHERE id = :id
    ');
    $updateStmt->execute([
        'status' => 'traiter_non_trouver',
        'id'     => $demand_id
    ]);
}

if (!$demand) { die("Erreur : Demande de décès introuvable."); }

$session_user_id = $_SESSION['user_id'] ?? 'N/A';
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

// -------------------------------------------------------------------
// CONFIGURATION DU LIEN DU QR CODE & STYLE
// -------------------------------------------------------------------
$filename  = "Dossier_Deces_" . $demand['id'] . ".pdf";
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

$nomDecede = strtoupper($demand['noms_decede'] . ' ' . $demand['prenom_decede']);
$dateDeces = date('d/m/Y', strtotime($demand['date_deces']));

// ==========================================
// PAGE 1 : LETTRE DE NOTIFICATION (DÉCÈS)
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

// --- A. EN-TÊTE ---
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

// --- B. RÉFÉRENCES ET DESTINATAIRE ---
$pdf->Ln(50);
$pdf->SetFont('times', '', 12);



//$txt_reference = "N° ..................... /BUNEC/DG/DSI/CRM/";
$txt_reference = "N° ..................... " . $referencePath;

$pdf->Cell(50, 7, $txt_reference, 0, 0, 'L');
$pdf->Cell(0, 7, "Yaoundé, le " . date('d/m/Y'), 0, 1, 'R');

$civilite = (strtoupper($demand['sexe'] ?? '') == 'M') ? "MONSIEUR" : "MADAME";
$pdf->Ln(5);
$pdf->SetFont('times', 'B', 12);
$pdf->SetX(120);
$pdf->Cell(70, 6, "LE DIRECTEUR GENERAL", 0, 1, 'R');

$pdf->SetX(95);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(70, 6, "À", 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12); 
$pdf->Cell(70, 6, strtoupper($demand['noms_demandeur']), 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(70, 6, ($demand['contact'] ?? 'Contact non spécifié'), 0, 1, 'R');

// --- C. OBJET ---
$pdf->Ln(10);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(15, 7, "Objet :", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "délivrance d'une attestation d'existence de la souche d'acte de décès.", 0, 1, 'L');

// --- D. CORPS DU TEXTE ---
$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, $civilite . ",", 0, 1, 'L');

$pdf->Ln(5);
$lettreBody = "              Comme suite à votre correspondance datant du " . date('d/m/Y', strtotime($demand['date_heur'])) . ", relative à la vérification et l'authentification à la souche numérique de l'acte de décès de feu(e) " . $nomDecede . ", décédé(e) le " . $dateDeces . " à " . ($demand['lieu_deces'] ?? 'non spécifié') . ",\n\n";

$soucheTrouvee = false; 
if ($soucheTrouvee) {
    $lettreBody .= "          J'ai l'honneur de vous faire connaître qu'à l'issue des recherches effectuées par les services compétents du Bureau Bureau National de l'Etat Civil, la souche dudit acte de décès a été retrouvée.";
} else {
    $lettreBody .= "          J'ai l'honneur de vous faire connaître qu'à l'issue des recherches effectuées par les services compétents du Bureau National de l'Etat Civil, il n'a pas été possible de trouver la souche de l'acte de décès visé dans le Registre National.\n\n";
    $lettreBody .= "            Veuillez agréer, l'expression de ma considération distinguée.\n\n  ";
}

$pdf->MultiCell(0, 7, $lettreBody, 0, 'J');

// --- E. SIGNATURE + QR CODE (PAGE 1) ---
$pdf->SetY(250);
$currentY_P1 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,Q', 20, $currentY_P1, 24, 24, $qrStyle, 'N');

$pdf->SetTextColor(0, 0, 0);
$pdf->SetY($currentY_P1);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "DIRECTEUR GENERAL", 0, 1, 'R');




// ==========================================
// PAGE 2 : NOTE INTERNE (CAS DÉCÈS)
// ==========================================
$pdf->AddPage();

$pdf->SetFont('times', '', 7);
$pdf->writeHTML($headerHTML, true, false, true, false, '');

if (file_exists('static/logo.jfif')) {
    $pdf->Image('static/logo.jfif', 93, 12, 24, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
}

$pdf->Ln(50);
$pdf->SetFont('times', 'B', 12);
//$pdf->Cell(0, 7, "NOTE N° " . str_pad($demand['number'], 6, '0', STR_PAD_LEFT) . "/BUNEC/DG/DSI/CRM/" , 0, 1, 'C');
$pdf->Cell(0, 7, "NOTE N° " . str_pad($demand['number'], 6, '0', STR_PAD_LEFT) . " " . $referencePath , 0, 1, 'C');
$pdf->SetFont('times', 'B', 12);
$pdf->MultiCell(0, 7, "À LA HAUTE ATTENTION DE MONSIEUR LE DIRECTEUR GENERAL DU\nBUREAU NATIONAL DE L'ETAT CIVIL", 0, 'C');

$pdf->Ln(5);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Ref : Dossier N°" . $demand['dossier_display_id'], 0, 1, 'L');
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(15, 7, "Objet :", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "vérification de souche d'acte de décès.", 0, 1, 'L');

$pdf->Ln(8);
$bodyNote = "          J'ai l'honneur de vous faire connaître qu'en date du " . date('d/m/Y', strtotime($demand['date_heur'])) . ", vous avez été saisi(e) par  ".$civilite." " . strtoupper($demand['noms_demandeur']) . " relativement à la vérification de la souche de l'acte de décès de feu(e) " . $nomDecede . " établi(e) au centre d'état civil de " . $demand['centre_etat'] . ".\n\n";
$bodyNote .= "          Après vérification dans la base de données centrale du BUNEC, il en ressort que la souche d'acte de décès en question est introuvable.\n\n";
$bodyNote .= "          C'est ainsi qu'est soumis à votre haute signature le projet d'attestation de souche d'acte de décès.\n\n";
$bodyNote .= "          Vos hautes instructions nous obligeraient.\n\n";

$pdf->SetFont('times', '', 12);
$pdf->MultiCell(0, 7, $bodyNote, 0, 'J');

// --- SIGNATURE AGENT + QR CODE (PAGE 2) ---
$pdf->SetY(250);
$currentY_P2 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P2, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P2);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Yaoundé, le " . date('d/m/Y'), 0, 1, 'R');
$pdf->Ln(2);
 

$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, $final_name, 0, 1, 'R');




// ==========================================
// PAGE 3 : SCAN DE LA DEMANDE DÉCÈS
// ==========================================
$img_path = realpath(__DIR__ . $demand['chemin_scan']);

if ($img_path && file_exists($img_path)) {
    // Récupérer l'extension du fichier
    $extension = strtolower(pathinfo($img_path, PATHINFO_EXTENSION));
    
    // On n'exécute le bloc d'image que si c'est un format supporté par TCPDF
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
        $pdf->AddPage();
        $pdf->SetFont('times', 'B', 12);
        $pdf->Cell(0, 15, "ATTACHMENT: SCAN OF THE REQUEST (DEATH)", 0, 1, 'C');
        $pdf->Image($img_path, 10, 35, 190, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
    } else {
        // Optionnel : Si c'est un PDF, vous pouvez ajouter une page blanche textuelle 
        // ou simplement ne rien faire pour éviter le crash.
        $pdf->AddPage();
        $pdf->SetFont('times', 'B', 12);
        $pdf->Cell(0, 15, "ATTACHMENT: DOCUMENT ATTACHED (PDF FORMAT)", 0, 1, 'C');
        $pdf->SetFont('times', '', 11);
        $pdf->Ln(10);
        $pdf->MultiCell(0, 7, "The attached document is a PDF file and cannot be previewed inline. Please check the source file in the archives folder.", 0, 'L');
    }
}

// --- LOGIQUE DE STOCKAGE ET REMPLACEMENT DU FICHIER ---
$baseDir = realpath(__DIR__ . '/../../'); 
$uploadDir = $baseDir . '/archives/';
$fullPath = $uploadDir . $filename;

$checkStmt = $db->prepare('SELECT chemin_pdf FROM productions_deces WHERE demande_id = :id LIMIT 1');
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

$pdf->Output($fullPath, 'F');

if ($existingRecord) {
    $updateProd = $db->prepare('
        UPDATE productions_deces 
        SET chemin_pdf = :chemin, date_heur = CURRENT_TIMESTAMP 
        WHERE demande_id = :id
    ');
    $updateProd->execute([
        'chemin' => $relativeDBPath,
        'id'     => $demand['id']
    ]);
} else {
    $insertProd = $db->prepare('
        INSERT INTO productions_deces (demande_id, chemin_pdf) 
        VALUES (:id, :chemin)
    ');
    $insertProd->execute([
        'id'     => $demand['id'],
        'chemin' => $relativeDBPath
    ]);
}

$pdf->Output($filename, 'I');
exit;