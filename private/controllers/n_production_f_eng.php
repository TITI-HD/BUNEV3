<?php
// Démarrage du tampon pour capturer et éliminer tout affichage parasite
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
            // Sauvegarder l'état actuel du PDF (opacité, géométrie, etc.)
            $this->startTransform();
            
            // Fixation stricte de l'opacité à 15% (0.15)
            $this->setAlpha(0.15);
            
            // Taille agrandie et recentrée pour un format A4 (Largeur : 130mm)
            // Calcul du centrage : (Largeur page 210mm - Largeur logo 130mm) / 2 = 40mm pour X
            $this->Image($bg_logo, 40, 80, 130, 0, '', '', '', false, 300, '', false, false, 0, false, false, false);
            
            // Restaurer l'état initial pour le reste des éléments
            $this->stopTransform();
        }
    }
}

// 1. Initialisation de l'objet personnalisé CustomTCPDF
$pdf = new CustomTCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator('BUNEC-SYS');
$pdf->SetTitle('Birth Verification File'); 

// On active le Header pour dessiner le background, la mise en page textuelle reste manuelle
$pdf->setPrintHeader(true);
$pdf->setPrintFooter(false);
$pdf->SetAutoPageBreak(FALSE, 10); 

// 2. Récupération des données
$demand_id = $_GET['id'] ?? null;
$db = Database::getConnection();

$stmt = $db->prepare('
    SELECT d.*, dos.noms_demandeur, dos.id AS dossier_display_id, dos.contact, dos.address
    FROM demande_naisances d
    JOIN dossier dos ON d.dossier_id = dos.id
    WHERE d.id = :id LIMIT 1
');
$stmt->execute(['id' => $demand_id]);
$demand = $stmt->fetch();

if ($demand) {
    if (function_exists('log_actions')) {
        log_actions(
            $db, 
            'demande_naisances',                        
            $_SESSION['user_id'] ?? 0,                       
            'traitement_naissance_non_resultat',        
            $demand_id                                  
        );
    }

    $updateStmt = $db->prepare('
        UPDATE demande_naisances 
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
    ob_end_clean();
    die("Error: Birth request data cannot be found.");
} 

// ===================================================================
// LOGIQUE SIGNATAIRE ET SIGLE DE SERVICE DYNAMIQUE STRICT
// ===================================================================
$current_matricule = $_SESSION['matricule'] ?? null;
$current_type      = $_SESSION['type'] ?? null;
$signatory_data    = null;
$sigle_service     = null;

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



$session_user_id = $_SESSION['user_id'] ?? 'N/A';
$civilite = (strtoupper($demand['sexe'] ?? '') == 'M') ? "SIR" : "MADAM"; 

// -------------------------------------------------------------------
// CONFIGURATION DU LIEN DU QR CODE & STYLE
// -------------------------------------------------------------------
$filename  = "Birth_File_" . $demand['id'] . ".pdf";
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
// PAGE 1 : NOTIFICATION DE RÉSULTAT AU DEMANDEUR
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

// --- EN-TÊTE ---
$pdf->SetFont('times', '', 7);
$headerHTML = '
<table width="100%">
    <tr>
        <td width="35%" align="center">REPUBLIC OF CAMEROON<br><i>Peace - Work - Fatherland</i><br>********<br>NATIONAL CIVIL STATUS REGISTRATION OFFICE<br>********<br>GENERAL DIRECTORATE<br>********<br>INFORMATION SYSTEMS DIVISION<br>********<br></td>
        <td width="30%" align="center"></td>
        <td width="35%" align="center">REPUBLIQUE DU CAMEROUN<br><i>Paix - Travail - Patrie</i><br>********<br>BUREAU NATIONAL DE L\'ETAT CIVIL<br>********<br>DIRECTION GENERALE<br>********<br>DIVISION DES SYSTEMES D\'INFORMATION<br>********<br></td>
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
$pdf->Cell(0, 7, "Yaoundé, " . date('d/m/Y'), 0, 1, 'R');

$pdf->Ln(5);
$pdf->SetFont('times', 'B', 12);
$pdf->SetX(120);
$pdf->Cell(70, 6, "DIRECTOR GENERAL", 0, 1, 'R'); 

$pdf->SetX(95);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(70, 6, "TO", 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12); 
$pdf->SetTextColor(0, 0, 0);   
$pdf->Cell(70, 6, strtoupper($demand['noms_demandeur']), 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12);
$pdf->SetTextColor(0, 0, 0);       
$pdf->Cell(70, 6, ($demand['contact'] ?? 'Contact not specified'), 0, 1, 'R');


// --- OBJET ---
$pdf->Ln(10);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(18, 7, "Subject:", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Issuance of an attestation of existence of a birth certificate counterfoil.", 0, 1, 'L');


// --- CORPS DU TEXTE ---
$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, ($civilite ?? 'Madam / Sir') . ",", 0, 1, 'L');

$pdf->Ln(5);
$nomEnfant = strtoupper(($demand['nom_enfant'] ?? '') . ' ' . ($demand['prenom_enfant'] ?? ''));
$dateNais = ($demand['date_naissance']) ? date('d/m/Y', strtotime($demand['date_naissance'])) : "N/A";

$lettreBody = "          Following your correspondence dated " . date('d/m/Y', strtotime($demand['date_heur'])) . ", regarding the verification and authentication against the digital counterfoil of the birth certificate of " . $nomEnfant . ", born on " . $dateNais . " at " . ($demand['lieux_naissance'] ?? 'N/A') . ",\n\n";
$lettreBody .= "          I have the honor to inform you that following investigations carried out by the competent services of the National Civil Status Registration Office, it was not possible to find the counterfoil of the targeted birth certificate.\n\n";
$lettreBody .= "          Please accept, " . ($civilite ?? 'Madam / Sir') . ", the assurance of my highest consideration.\n\n";
$pdf->MultiCell(0, 7, $lettreBody, 0, 'J');

// --- SIGNATURE ET QR CODE CÔTE À CÔTE ---
$pdf->SetY(250);
$currentY_P1 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,Q', 20, $currentY_P1, 24, 24, $qrStyle, 'N');

$pdf->SetTextColor(0, 0, 0);
$pdf->SetY($currentY_P1);

$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, $final_name, 0, 1, 'R');



// ==========================================
// PAGE 2 : NOTE INTERNE (VARIANTE NÉGATIVE)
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
$pdf->Cell(0, 7, "MEMO N° " . str_pad($demand['number'] ?? 0, 6, '0', STR_PAD_LEFT) . $referencePath , 0, 1, 'C');
$pdf->MultiCell(0, 7, "FOR THE KIND ATTENTION OF THE DIRECTOR GENERAL OF THE\nNATIONAL CIVIL STATUS REGISTRATION OFFICE", 0, 'C');

$pdf->Ln(5);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Ref: N°" . $demand['dossier_display_id'], 0, 1, 'L');
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(18, 7, "Subject:", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Request for an attestation of existence of a birth certificate counterfoil.", 0, 1, 'L');

$pdf->Ln(8);
$dateSaisie = date('d/m/Y', strtotime($demand['date_heur']));
$nomDemandeur = strtoupper($demand['noms_demandeur'] ?? '');
$genreEnfant = (strtoupper($demand['sexe'] ?? '') == 'M') ? "his son" : "her daughter";

$body = "          I have the honor to inform you that on " . $dateSaisie . ", you were approached by " . ($civilite ?? 'Madam / Sir') . " " . $nomDemandeur . " regarding the verification of the counterfoil of the birth certificate of " . $genreEnfant . " " . $nomEnfant . " established at " . ($demand['cec'] ?? 'N/A') . ".\n\n";
$body .= "          Following verification within the BUNEC national database, it appears that the targeted birth certificate counterfoil has not been found.\n\n";
$body .= "          Therefore, the corresponding draft non-existence notification letter is hereby submitted for your high signature.\n\n";

$pdf->SetFont('times', '', 12);
$pdf->MultiCell(0, 7, $body, 0, 'J');

// --- PIÈCES JOINTES ---
$pdf->Ln(10);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "Encl: 01", 0, 1, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(10); $pdf->Cell(0, 6, "- Draft notification letter to the applicant.", 0, 1, 'L');

// --- SIGNATURE AGENT ET QR CODE CÔTE À CÔTE ---
$pdf->SetY(250);
$currentY_P2 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P2, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P2);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Yaoundé, " . date('d/m/Y'), 0, 1, 'R');
$pdf->Ln(2);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "DIRECTOR GENERAL", 0, 1, 'R');






// ==========================================
// PAGE 3 : SCAN DE LA DEMANDE
// ==========================================
$img_path = $demand['chemin_scan'] ?? '';
$img_absolute_path = realpath($_SERVER['DOCUMENT_ROOT'] . $img_path);

if ($img_path && file_exists($img_absolute_path)) {
    $pdf->AddPage();
    $pdf->SetMargins(10, 10, 10);
    
    $pdf->SetFont('times', 'B', 14);
    $pdf->Cell(0, 15, "SCAN OF THE REQUEST FROM: " . strtoupper($demand['noms_demandeur']), 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->Image($img_absolute_path, 10, 30, 190, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
    
    $pdf->SetY(275);
    $pdf->SetFont('times', 'I', 8);
    $pdf->Cell(0, 10, "Digitally archived document - ID: " . $demand['id'], 0, 0, 'C');
} 

// ==========================================
// LOGIQUE DE STOCKAGE ET REMPLACEMENT
// ==========================================
$baseDir = realpath(__DIR__ . '/../../'); 
$uploadDir = $baseDir . '/archives/';
$fullPath = $uploadDir . $filename;

// Nettoyage de l'ancien fichier s'il existe
$checkStmt = $db->prepare('SELECT chemin_pdf FROM productions_naissances WHERE demande_id = :id LIMIT 1');
$checkStmt->execute(['id' => $demand['id']]);
$existingRecord = $checkStmt->fetch();

if ($existingRecord && !empty($existingRecord['chemin_pdf'])) {
    $oldFilePath = $baseDir . '/' . $existingRecord['chemin_pdf'];
    if (file_exists($oldFilePath)) {
        @unlink($oldFilePath); 
    }
} elseif (file_exists($fullPath)) {
    @unlink($fullPath);
}

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Synchronisation de la base de données (Insert ou Update)
if ($existingRecord) {
    $updateProd = $db->prepare('
        UPDATE productions_naissances 
        SET chemin_pdf = :chemin, date_heur = CURRENT_TIMESTAMP 
        WHERE demande_id = :id
    ');
    $updateProd->execute([
        'chemin' => $relativeDBPath,
        'id'     => $demand['id']
    ]);
} else {
    $insertProd = $db->prepare('
        INSERT INTO productions_naissances (demande_id, chemin_pdf) 
        VALUES (:id, :chemin)
    ');
    $insertProd->execute([
        'id'     => $demand['id'],
        'chemin' => $relativeDBPath
    ]);
}

// Nettoyage final du buffer PHP pour éviter toute corruption binaire
ob_end_clean();

// Sauvegarde locale + Rendu immédiat à l'écran via l'action 'FI'
$pdf->Output($fullPath, 'FI');
exit;