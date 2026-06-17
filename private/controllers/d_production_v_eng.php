<?php
// 1. Démarrage du tampon pour éviter les erreurs "Headers already sent"
ob_start();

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

// 1. Get Parameters
$demand_id = $_GET['id'] ?? null;
$acte_id = $_GET['acte_id'] ?? null;

if (!$demand_id || !$acte_id) {
    die("Missing parameters.");
}

$db = Database::getConnection();

// --- FETCH LOCAL DEMAND DATA ---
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
        'demande_deces',   // Target table
        $_SESSION['user_id'] ?? 0,         // The ID of the agent viewing the file
        'tratement_deces_resultat',    // Action type
        $demand_id         // The ID of the record being viewed
    );

    $updateStmt = $db->prepare('
        UPDATE demande_deces
        SET status = :status 
        WHERE id = :id
    ');
    $updateStmt->execute([
        'status' => 'traiter_trouver',
        'id'     => $demand_id
    ]);
}

if (!$demand) die("Request data not found.");

// --- FETCH API DATA (Source of Truth - Actes Décès) ---
$supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_deces?id=eq.' . $acte_id;
$anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $supabaseUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["apikey: $anonKey", "Authorization: Bearer $anonKey"]);
$response = curl_exec($ch);
$data = json_decode($response, true);
curl_close($ch);

if (empty($data)) die("Death certificate not found in register.");
$acte = $data[0];

$session_user_id  = $_SESSION['user_id'] ?? 'N/A';
$civilite = (strtoupper($demand['sexe'] ?? '') == 'M') ? "SIR" : "MADAM";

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



// Helper function to format dates into English text
function dateToEnglishText($dateStr) {
    if(!$dateStr) return "................";
    $months = [
        "01"=>"JANUARY", "02"=>"FEBRUARY", "03"=>"MARCH", "04"=>"APRIL", 
        "05"=>"MAY", "06"=>"JUNE", "07"=>"JULY", "08"=>"AUGUST", 
        "09"=>"SEPTEMBER", "10"=>"OCTOBER", "11"=>"NOVEMBER", "12"=>"DECEMBER"
    ];
    $d = date('d', strtotime($dateStr));
    $m = date('m', strtotime($dateStr));
    $y = date('Y', strtotime($dateStr));
    
    return $months[$m] . " " . $d . ", " . $y;
}

// -------------------------------------------------------------------
// CONFIGURATION DYNAMIQUE DU LIEN DU QR CODE & STYLE
// -------------------------------------------------------------------
$filename = "Death_File_" . $demand['id'] . ".pdf";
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

// 3. Initialize CustomTCPDF
$pdf = new CustomTCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetTitle('DEATH CERTIFICATE - ' . $acte['acte_de_deces_no']);
$pdf->setPrintHeader(true); // Activé pour appliquer le filigrane dynamiquement sur chaque page
$pdf->setPrintFooter(false);
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(false);

// ==========================================
// PAGE 1 : COPIE DE L'ACTE DE DECES
// ==========================================
$pdf->AddPage();

// --- B. TOP HEADER ---
$pdf->SetY(15);
$pdf->SetFont('times', 'B', 7);
$htmlHeader = '
<table width="100%">
    <tr>
        <td width="35%" style="line-height: 1.4;">
            REGION / PROVINCE: <span style="font-size:10pt; color:#1e3a8a;">' . strtoupper($acte['province'] ?? '........') . '</span><br>
            DIVISION / DEPARTEMENT: <span style="font-size:10pt; color:#1e3a8a;">' . strtoupper($acte['departement'] ?? '........') . '</span><br>
            SUBDIVISION / ARRONDISSEMENT: <span style="font-size:10pt; color:#1e3a8a;">' . strtoupper($acte['arrondissement'] ?? '........') . '</span>
        </td>
        <td width="30%" align="center"></td>
        <td width="35%" align="center">
            <b style="font-size:10pt;">REPUBLIC OF CAMEROON</b><br>
            <i style="font-size:7pt;">Peace - Work - Fatherland</i><br>
            <b style="font-size:10pt;">REPUBLIQUE DU CAMEROUN</b><br>
            <i style="font-size:7pt;">Paix - Travail - Patrie</i>
        </td>
    </tr>
</table>';
$pdf->writeHTML($htmlHeader, true, false, true, false, '');

if (file_exists('static/logo.jfif')) {
    $pdf->Image('static/logo.jfif', 93, 12, 24, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
}

// --- C. CENTRE D'ETAT CIVIL ---
$pdf->Ln(25);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 5, "CIVIL STATUS REGISTRATION CENTRE", 0, 1, 'C');
$pdf->SetFont('times', 'BI', 8);
$pdf->Cell(0, 4, "CENTRE D'ETAT CIVIL", 0, 1, 'C');
$pdf->SetFont('times', 'B', 11);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 8, "of - de : " . strtoupper($acte['centre_etat_civil'] ?? '................'), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);

// --- D. TITLE & ACTE NUMBER ---
$pdf->Ln(2);
$pdf->SetLineWidth(0.8);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->SetFont('times', 'B', 20);
$pdf->Cell(120, 10, "DEATH CERTIFICATE", 0, 0, 'L');
$pdf->SetFont('times', 'B', 16);
$pdf->Cell(0, 10, "N° " . ($acte['acte_de_deces_no'] ?? '........'), 0, 1, 'R');
$pdf->SetFont('times', 'BI', 10);
$pdf->Cell(0, 5, "ACTE DE DECES", 0, 1, 'L');
$pdf->Ln(1);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());

// --- E. DATA ROWS ---
$pdf->Ln(6);
$rows = [
    ['Name of the deceased', 'Nom du décédé(e)', $acte['nom_du_decede'] ?? ''],
    ['On the (Date of death)', 'Le (Date de décès)', isset($acte['date_deces']) ? date('d . m . Y', strtotime($acte['date_deces'])) : ''],
    ['Passed away at', 'Est décédé (e) à', $acte['lieu_deces'] ?? ''],
    ['Aged', 'Âgé(e) de', ($acte['age_du_decede'] ?? '..') . ' years / ans'],
    ['Born on / at', 'Né le / à', (isset($acte['date_naissance']) ? date('d . m . Y', strtotime($acte['date_naissance'])) : '..') . ' at ' . ($acte['lieu_naissance'] ?? '..')],
    ['Occupation', 'Profession', $acte['profession'] ?? ''],
    ['Resident at', 'Domicilié à', $acte['domicile_decede'] ?? ''],
    ['Son / Daughter of', 'Fils / Fille de', $acte['nom_parent_1'] ?? ''],
    ['Parent 1 residence', 'Domicilié à', $acte['domicile_parent_1'] ?? ''],
    ['And of (Parent 2)', 'Et de', $acte['nom_parent_2'] ?? ''],
    ['Parent 2 residence', 'Domiciliée à', $acte['domicile_parent_2'] ?? ''],
    ['On the declaration of', 'Sur déclaration de', $acte['nom_declarant'] ?? '']
];

foreach ($rows as $r) {
    $pdf->SetFont('times', 'B', 7);
    $pdf->MultiCell(50, 8.5, strtoupper($r[0]) . "\n" . $r[1], 0, 'L', false, 0);
    
    $pdf->SetFont('courier', 'B', 11);
    $pdf->SetTextColor(30, 58, 138); 
    
    $val = !empty(trim($r[2])) ? strtoupper($r[2]) : '';
    $dashed_style = array('width' => 0.2, 'cap' => 'butt', 'join' => 'miter', 'dash' => '1,2', 'color' => array(150, 150, 150));
    
    $currentX = $pdf->GetX();
    $currentY = $pdf->GetY();
    
    $pdf->Cell(0, 8.5, $val, 0, 1, 'L');
    $pdf->Line($currentX, $currentY + 8, 200, $currentY + 8, $dashed_style);
    
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(0.5);
}

// --- F. LOWER SECTION ---
$pdf->Ln(3);
$sections = [
    ['DRAWN UP ON / DRESSÉ LE', isset($acte['date_dressage']) ? date('d . m . Y', strtotime($acte['date_dressage'])) : ''],
    ['BY US, / PAR NOUS,', $acte['nom_officier_signataire'] ?? ''],
    ['REGISTRAR FOR / OFFICIER D\'ETAT CIVIL DE', $acte['officier_etat_civil_centre'] ?? ''],
    ['IN THE PRESENCE OF / ASSISTÉ DE', $acte['nom_assistant'] ?? '']
];

foreach ($sections as $s) {
    $pdf->SetFont('times', 'B', 8);
    $pdf->Cell(70, 6, $s[0], 0, 0, 'L');
    
    $pdf->SetFont('courier', 'B', 11);
    $pdf->SetTextColor(30, 58, 138);
    
    $valeur = !empty($s[1]) ? strtoupper($s[1]) : '';
    $dashed_style = array('width' => 0.2, 'cap' => 'butt', 'join' => 'miter', 'dash' => '1,2', 'color' => array(150, 150, 150));
    
    $currentX = $pdf->GetX();
    $currentY = $pdf->GetY();
    
    $pdf->Cell(0, 6, $valeur, 0, 1, 'L');
    $pdf->Line($currentX, $currentY + 5.5, 200, $currentY + 5.5, $dashed_style);
    
    $pdf->SetTextColor(0, 0, 0);
}

// --- G. FOOTER ---
$pdf->Ln(40);
$currentY = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,Q', 15, $currentY, 24, 24, $qrStyle, 'N');

$pdf->SetY($currentY + 2); 
$pdf->SetFont('times', 'B', 9);
$pdf->SetX(55); 
$pdf->Cell(70, 5, "THE SECRETARY / ASSISTANT", 0, 0, 'C');
$pdf->Cell(70, 5, "THE REGISTRAR / OFFICIER", 0, 1, 'C');

$pdf->SetX(55);
$pdf->SetFont('times', 'I', 7);
$pdf->Cell(70, 4, "Le Secrétaire / Assistant", 0, 0, 'C');
$pdf->Cell(70, 4, "L'Officier", 0, 1, 'C');




// ==========================================
// PAGE 2 : ATTESTATION D'EXISTENCE
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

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

$pdf->Ln(40);
$pdf->SetFont('times', '', 12);

$pdf->Cell(0, 5, "ATTESTATION N° ____________________ " . $referencePath, 0, 1, 'C');
$pdf->Ln(8);
$pdf->SetFont('times', 'B', 12);
$pdf->MultiCell(0, 6, "ATTESTATION OF EXISTENCE OF COUNTERFOIL\nOF A DEATH CERTIFICATE", 0, 'C');

$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Write(7, "I, the undersigned, Director General of the National Civil Status Registration Office (BUNEC),\n\n");
$pdf->Write(7, "Hereby certify the existence, within the central archive database maintained by BUNEC, of the counterfoil for the death certificate N° " . $acte['acte_de_deces_no'] . "\n");

$pdf->Ln(5);
$details = [
    ["Established at the Civil Status Registration Centre of ", strtoupper($acte['centre_etat_civil'])],
    ["Drawn up on ", strtoupper(dateToEnglishText($acte['date_dressage']))],
    ["Concerning the deceased ", strtoupper($acte['nom_du_decede'])],
    ["Passed away on ", strtoupper(dateToEnglishText($acte['date_deces']))],
    ["Place of death ", strtoupper($acte['lieu_deces'] ?? 'NOT SPECIFIED')],
    ["Aged ", ($acte['age_du_decede'] ?? '..') . " YEARS OLD"],
    ["Son or daughter of ", strtoupper($acte['nom_parent_1'] ?? '................')],
    ["And of ", strtoupper($acte['nom_parent_2'] ?? '................')],
];

foreach ($details as $row) {
    $pdf->SetX(30);
    $pdf->SetFont('times', '', 12);
    $row_content_0 = isset($row[0]) ? $row[0] : '';
    $pdf->Write(8, $row_content_0);
    $pdf->SetFont('times', 'B', 12);
    $row_content_1 = isset($row[1]) ? $row[1] : '';
    $pdf->Write(8, $row_content_1);
    $pdf->Ln();
}

$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Write(7, "In witness whereof, this attestation is issued to serve and prevail where necessary.");

// --- BLOC SIGNATURE + QR CODE (PAGE 2) ---
$pdf->SetY(250);
$currentY_P2 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P2, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P2);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "Done at Yaoundé, on .....................", 0, 1, 'R');
$pdf->Ln(2);
$pdf->Cell(0, 7, "DIRECTOR GENERAL", 0, 1, 'R');




// ==========================================
// PAGE 3 : NOTE À LA HAUTE ATTENTION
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
$pdf->Cell(0, 7, "Request for an attestation of existence of a death certificate counterfoil.", 0, 1, 'L');

$pdf->Ln(8);
$dateSaisie = date('F d, Y', strtotime($demand['date_heur']));
$demandeur = strtoupper($demand['noms_demandeur']); 
$nomDefunt = strtoupper($demand['noms_decede'] . ' ' . ($demand['prenom_decede'] ?? ''));

$body = "          I have the honor to inform you that on " . $dateSaisie . ", you were approached by " . $civilite . " " . $demandeur . " regarding the verification of the counterfoil of the death certificate of the late " . $nomDefunt . ", established at the civil status registration centre of " . ($demand['centre_etat'] ?? '................') . ".\n\n";
$body .= "          Following verification in the central archive database of BUNEC, it appears that the death certificate counterfoil in question has been found.\n\n";
$body .= "          Consequently, the draft attestation of existence of the death certificate counterfoil is hereby submitted for your high signature.\n\n";
$body .= "          We await your high instructions.\n\n";

$pdf->SetFont('times', '', 12);
$pdf->MultiCell(0, 7, $body, 0, 'J');

$pdf->Ln(15);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "Encl: 02", 0, 1, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(10); $pdf->Cell(0, 6, "- attestation of existence of counterfoil;", 0, 1, 'L');
$pdf->Cell(10); $pdf->Cell(0, 6, "- the death certificate counterfoil copy.", 0, 1, 'L');

// --- BLOC SIGNATURE + QR CODE (PAGE 3) ---
$pdf->SetY(250);
$currentY_P3 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P3, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P3);
$pdf->SetFont('times', 'B', 12);
 

$pdf->SetFont('times', 'B', 11);
$pdf->Cell(0, 7, $final_name, 0, 1, 'R');




// ==========================================
// PAGE 4 : LETTRE DE NOTIFICATION AU DEMANDEUR
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

$pdf->SetFont('times', '', 7);
$pdf->writeHTML($headerHTML, true, false, true, false, '');

if (file_exists('static/logo.jfif')) {
    $pdf->Image('static/logo.jfif', 93, 12, 24, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
}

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
$pdf->Cell(70, 6, strtoupper($demand['noms_demandeur']), 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(70, 6, ($demand['contact'] ?? 'Contact not specified'), 0, 1, 'R');

$pdf->Ln(10);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(18, 7, "Subject:", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Issuance of an attestation of existence of the counterfoil of a death certificate.", 0, 1, 'L');

$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, $civilite . ",", 0, 1, 'L');

$pdf->Ln(5);
$dateDemande = date('F d, Y', strtotime($demand['date_heur']));
$nomDefunt = strtoupper($demand['noms_decede'] . ' ' . ($demand['prenom_decede'] ?? ''));

$lettreBody = "          Following your correspondence dated " . $dateDemande . ", regarding the verification and authentication against the digital counterfoil of the death certificate of the late " . $nomDefunt . ", who passed away on " . date('d/m/Y', strtotime($demand['date_deces'])) . " at " . ($demand['lieu_deces'] ?? 'unspecified location') . ",\n\n";
$lettreBody .= "          I have the honor to inform you that following the investigations carried out by the competent services of the National Civil Status Registration Office, the counterfoil of the said death certificate has been found.\n\n";
$lettreBody .= "          Please accept, Sir/Madam, the assurance of my highest consideration.\n\n";

$pdf->MultiCell(0, 7, $lettreBody, 0, 'J');

// --- BLOC SIGNATURE + QR CODE (PAGE 4) ---
$pdf->SetY(250);
$currentY_P4 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P4, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P4);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "DIRECTOR GENERAL", 0, 1, 'R');




// ==========================================
// PAGE 5 : SCAN DE LA DEMANDE
// ==========================================
$img_absolute_path = realpath($_SERVER['DOCUMENT_ROOT'] . $demand['chemin_scan']);

if ($img_absolute_path && file_exists($img_absolute_path)) {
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


// --- FILE STORAGE & REPLACEMENT LOGIC ---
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