<?php
// 0. Initialisation de la session (Indispensable pour $_SESSION['user_id'])
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

use App\Database;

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

// 1. Récupération des paramètres
$demand_id = $_GET['id'] ?? null;
$acte_id = $_GET['acte_id'] ?? null;

if (!$demand_id || !$acte_id) {
    die("Missing parameters.");
}

// 2. Connexion Base de données locale (Dossier/Demande)
$db = Database::getConnection();

$stmt = $db->prepare('
    SELECT dm.*, dos.noms_demandeur, dos.id AS dossier_display_id, dos.contact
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
        'traitement_mariage_resultat',      
        $demand_id           
    );

    $updateStmt = $db->prepare('
        UPDATE demande_mariage 
        SET status = :status 
        WHERE id = :id
    ');
    $updateStmt->execute([
        'status' => 'traiter_trouver',
        'id'     => $demand_id
    ]);
}

if (!$demand) die("Request data cannot be found.");

// ===================================================================
// LOGIQUE SIGNATAIRE ET SIGLE STRICT CORRIGÉE
// ===================================================================
$civilite = (strtoupper($demand['sexe'] ?? '') == 'M') ? "SIR" : "MADAM";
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



// 3. Récupération des données API (Source de Vérité - Acte de Mariage)
$supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_mariage?id=eq.' . urlencode($acte_id);
$anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $supabaseUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["apikey: $anonKey", "Authorization: Bearer $anonKey"]);
$response = curl_exec($ch);
$data = json_decode($response, true);
curl_close($ch);

if (empty($data)) die("Marriage certificate cannot be found in the national registry.");
$acte = $data[0];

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
// CONFIGURATION DYNAMIQUE DU LIEN DU QR CODE & STYLE ADAPTÉ (BLEU)
// -------------------------------------------------------------------
$filename = "Marriage_File_" . $demand['id'] . ".pdf";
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

// --- INITIALISATION CUSTOMTCPDF ---
$pdf = new CustomTCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetTitle('MARRIAGE CERTIFICATE - ' . $acte['numero_acte']);
$pdf->setPrintHeader(true); // Activé pour dessiner le filigrane via la classe héritée
$pdf->setPrintFooter(false);
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(false);

// Structure globale de l'en-tête BUNEC partagée
$headerBUNEC = '
<table width="100%">
    <tr>
        <td width="35%" align="center">REPUBLIC OF CAMEROON<br><i>Peace - Work - Fatherland</i><br>********<br>NATIONAL CIVIL STATUS REGISTRATION OFFICE<br>********<br>GENERAL DIRECTORATE<br>********<br>INFORMATION SYSTEMS DIVISION<br>********<br></td>
        <td width="30%" align="center"></td>
        <td width="35%" align="center">REPUBLIQUE DU CAMEROUN<br><i>Paix - Travail - Patrie</i><br>********<br>BUREAU NATIONAL DE L\'ETAT CIVIL<br>********<br>DIRECTION GENERALE<br>********<br>DIVISION DES SYSTEMES D\'INFORMATION<br>********<br></td>
    </tr>
</table>';

// ==========================================
// PAGE 1 : COPIE DE L'ACTE DE MARIAGE
// ==========================================
$pdf->AddPage();

// --- A. WATERMARK ---
$pdf->SetFont('times', 'B', 60);
$pdf->SetTextColor(245, 245, 245);
$pdf->StartTransform();
$pdf->Rotate(45, 100, 150);
$pdf->Text(30, 140, "MARRIAGE COPY");
$pdf->StopTransform();
$pdf->SetTextColor(0, 0, 0);

// --- B. EN-TÊTE ADMINISTRATIF ---
$pdf->SetY(15);
$pdf->SetFont('times', 'B', 8);
$htmlHeader = '
<table width="100%">
    <tr>
        <td width="35%" style="line-height: 1.4;">
            REGION: <span style="font-size:10pt; color:#1e3a8a;">' . strtoupper($acte['region'] ?? '........') . '</span><br>
            DIVISION: <span style="font-size:10pt; color:#1e3a8a;">' . strtoupper($acte['departement'] ?? '........') . '</span><br>
            SUBDIVISION: <span style="font-size:10pt; color:#1e3a8a;">' . strtoupper($acte['arrondissement'] ?? '........') . '</span>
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
$pdf->SetFont('times', 'B', 12);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 8, "of - de : " . strtoupper($acte['centre_etat_civil'] ?? '................'), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);

// --- D. TITRE ET NUMÉRO ---
$pdf->Ln(2);
$pdf->SetLineWidth(0.8);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->SetFont('times', 'B', 20);
$pdf->Cell(120, 10, "MARRIAGE CERTIFICATE", 0, 0, 'L');
$pdf->SetFont('times', 'B', 16);
$pdf->Cell(0, 10, "N° " . ($acte['numero_acte'] ?? '........'), 0, 1, 'R');
$pdf->SetFont('times', 'BI', 10);
$pdf->Cell(0, 5, "ACTE DE MARIAGE", 0, 1, 'L');
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());

// --- E. CORPS DE L'ACTE (DONNÉES ÉPOUX & ÉPOUSE) ---
$pdf->Ln(5);
$rows = [
    ['Date du Mariage', 'Date of Marriage', isset($acte['date_mariage']) ? date('d/m/Y', strtotime($acte['date_mariage'])) : ''],
    ['NOM DE L\'ÉPOUX', 'Groom\'s Name', $acte['nom_epoux']],
    ['Né le / à', 'Born on / at', ($acte['date_naissance_epoux'] ? date('d/m/Y', strtotime($acte['date_naissance_epoux'])) : '') . ' à ' . ($acte['lieu_naissance_epoux'] ?? '')],
    ['Fils de', 'Son of', ($acte['pere_epoux'] ?? '.......') . ' and of ' . ($acte['mere_epoux'] ?? '.......')],
    ['Nationalité / Prof.', 'Nationality / Occ.', ($acte['nationalite_epoux'] ?? '') . ' - ' . ($acte['profession_epoux'] ?? '')],
    ['---', '---', '---'], 
    ['NOM DE L\'ÉPOUSE', 'Bride\'s Name', $acte['nom_epouse']],
    ['Née le / à', 'Born on / at', ($acte['date_naissance_epouse'] ? date('d/m/Y', strtotime($acte['date_naissance_epouse'])) : '') . ' à ' . ($acte['lieu_naissance_epouse'] ?? '')],
    ['Fille de', 'Daughter of', ($acte['pere_epouse'] ?? '.......') . ' and of ' . ($acte['mere_epouse'] ?? '.......')],
    ['Nationalité / Prof.', 'Nationality / Occ.', ($acte['nationalite_epouse'] ?? '') . ' - ' . ($acte['profession_epouse'] ?? '')],
    ['---', '---', '---'],
    ['Régime des Biens', 'Property Regime', $acte['regime_biens'] ?? '................'],
    ['Système Matrimonial', 'Matrimonial System', $acte['systeme_matrimonial'] ?? '................'],
    ['Témoins', 'Witnesses', ($acte['temoin_epoux'] ?? '...') . ' / ' . ($acte['temoin_epouse'] ?? '...')]
];

foreach ($rows as $r) {
    $pdf->SetFont('times', 'B', 7);
    $pdf->MultiCell(50, 9, strtoupper($r[0]) . "\n" . $r[1], 0, 'L', false, 0);
    
    $pdf->SetFont('courier', 'B', 12);
    $pdf->SetTextColor(30, 58, 138); 
    
    $val = !empty(trim($r[2])) ? strtoupper($r[2]) : '';
    $dashed_style = array('width' => 0.2, 'cap' => 'butt', 'join' => 'miter', 'dash' => '1,2', 'color' => array(150, 150, 150));
    
    $currentX = $pdf->GetX();
    $currentY = $pdf->GetY();
    
    $pdf->Cell(0, 9, $val, 0, 1, 'L');
    $pdf->Line($currentX, $currentY + 8.5, 200, $currentY + 8.5, $dashed_style);
    
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(0.5);
}

// --- F. AUTORITÉS ---
$pdf->Ln(5);
$sections = [
    ['CÉLÉBRÉ PAR / CELEBRATED BY', $acte['officier_etat_civil'] ?? ''],
    ['ASSISTÉ DE / ASSISTED BY', $acte['secretaire_etat_civil'] ?? ''],
    ['LIEU DE SIGNATURE / PLACE', $acte['lieu_signature'] ?? ''],
    ['DATE DE SIGNATURE / DATE', isset($acte['date_signature']) ? date('d/m/Y', strtotime($acte['date_signature'])) : '']
];

foreach ($sections as $s) {
    $pdf->SetFont('times', 'B', 8);
    $pdf->Cell(70, 6, $s[0], 0, 0, 'L');
    $pdf->SetFont('courier', 'B', 11);
    $pdf->SetTextColor(30, 58, 138);
    
    $val_sec = !empty(trim($s[1])) ? strtoupper($s[1]) : '';
    $dashed_style = array('width' => 0.2, 'cap' => 'butt', 'join' => 'miter', 'dash' => '1,2', 'color' => array(150, 150, 150));
    
    $currentX = $pdf->GetX();
    $currentY = $pdf->GetY();
    
    $pdf->Cell(0, 6, $val_sec, 0, 1, 'L');
    $pdf->Line($currentX, $currentY + 5.5, 200, $currentY + 5.5, $dashed_style);
    
    $pdf->SetTextColor(0, 0, 0);
}

// --- G. QR CODE ROYAL ET SIGNATURES ---
$pdf->Ln(25);
$currentY = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,Q', 15, $currentY, 24, 24, $qrStyle, 'N');

$pdf->SetY($currentY + 2);
$pdf->SetFont('times', 'B', 9);
$pdf->SetX(55); 
$pdf->Cell(70, 5, "THE SECRETARY", 0, 0, 'C');
$pdf->Cell(70, 5, "THE CIVIL STATUS OFFICER", 0, 1, 'C');

$pdf->SetX(55);
$pdf->SetFont('times', 'I', 7);
$pdf->Cell(70, 4, "Le Secrétaire", 0, 0, 'C');
$pdf->Cell(70, 4, "L'Officier d'État Civil", 0, 1, 'C');




// ==========================================
// PAGE 2 : ATTESTATION D'EXISTENCE
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

$pdf->SetFont('times', '', 7);
$pdf->writeHTML($headerBUNEC, true, false, true, false, '');

if (file_exists('static/logo.jfif')) {
    $pdf->Image('static/logo.jfif', 93, 12, 24, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
}

$pdf->Ln(40);
$pdf->SetFont('times', '', 12);

$pdf->Cell(0, 5, "ATTESTATION N° ____________________ " . $referencePath, 0, 1, 'C');
$pdf->Ln(8);
$pdf->SetFont('times', 'B', 12);
$pdf->MultiCell(0, 6, "ATTESTATION OF EXISTENCE OF MARRIAGE\nCERTIFICATE COUNTERFOIL", 0, 'C');

$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Write(7, "I, the undersigned, Director General of the National Civil Status Registration Office (BUNEC),\n\n");
$pdf->Write(7, "Hereby certify the existence, within the digital archive databases held by BUNEC, of the counterfoil of the marriage certificate N° " . ($acte['numero_acte'] ?? '........') . "\n");

$pdf->Ln(5);
$details = [
    ["Celebrated at the Civil Status Registration Centre of ", strtoupper($acte['centre_etat_civil'] ?? '........')],
    ["On the date of ", strtoupper(dateToEnglishText($acte['date_mariage'] ?? null))],
    ["Between Mr. ", strtoupper($acte['nom_epoux'] ?? '........')],
    ["And Mrs. ", strtoupper($acte['nom_epouse'] ?? '........')],
    ["Property regime ", strtoupper($acte['regime_biens'] ?? 'NOT SPECIFIED')],
    ["Matrimonial system ", strtoupper($acte['systeme_matrimonial'] ?? 'NOT SPECIFIED')],
    ["Drawn up on (Signature) ", strtoupper(dateToEnglishText($acte['date_signature'] ?? null))],
    ["Civil status officer ", strtoupper($acte['officier_etat_civil'] ?? '........')],
];

foreach ($details as $row) {
    $pdf->SetX(30);
    $pdf->SetFont('times', '', 10.5);
    $pdf->Write(8, $row[0] . ": ");
    $pdf->SetFont('times', 'B', 10.5);
    $pdf->Write(8, $row[1]);
    $pdf->Ln();
}

$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Write(7, "In witness whereof, this attestation is issued to serve and prevail where necessary.");

// --- BLOC SIGNATURE + QR CODE OPTIMISÉ CÔTE À CÔTE ---
$pdf->SetY(250);
$currentY_P2 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P2, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P2);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "Done at Yaoundé, " . date('d/m/Y'), 0, 1, 'R');
$pdf->Ln(2);
$pdf->Cell(0, 7, "DIRECTOR GENERAL", 0, 1, 'R');




// ==========================================
// PAGE 3 : NOTE À LA HAUTE ATTENTION
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

$pdf->SetFont('times', '', 7);
$pdf->writeHTML($headerBUNEC, true, false, true, false, '');

if (file_exists('static/logo.jfif')) {
    $pdf->Image('static/logo.jfif', 93, 12, 24, 0, '', '', 'T', false, 300, '', false, false, 0, false, false, false);
}

$pdf->Ln(40);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "MEMO N° " . str_pad($demand['number'] ?? 0, 6, '0', STR_PAD_LEFT) . $referencePath , 0, 1, 'C');
$pdf->MultiCell(0, 7, "FOR THE KIND ATTENTION OF THE DIRECTOR GENERAL OF THE\nNATIONAL CIVIL STATUS REGISTRATION OFFICE", 0, 'C');

$pdf->Ln(5);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Ref: File N°" . $demand['dossier_id'], 0, 1, 'L');
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(18, 7, "Subject:", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Request for an attestation of existence of a marriage certificate counterfoil.", 0, 1, 'L');

$pdf->Ln(8);
$dateSaisie = date('F d, Y', strtotime($demand['date_creation'] ?? $demand['date_heur'] ?? 'now'));
$demandeur = strtoupper($demand['noms_demandeur']); 

$epoux = strtoupper($acte['nom_epoux'] ?? '........');
$epouse = strtoupper($acte['nom_epouse'] ?? '........');
$centre = $acte['centre_etat_civil'] ?? '........';

$body = "           I have the honor to inform you that on " . $dateSaisie . ", you were approached by Mr/Mrs " . $demandeur . " regarding the verification of the counterfoil of marriage certificate N° " . ($acte['numero_acte'] ?? '........') . ".\n\n";
$body .= "          The said certificate establishes the union between Mr. " . $epoux . " and Mrs. " . $epouse . ", celebrated at the Civil Status Registration Centre of " . $centre . ".\n\n";
$body .= "          Following verification within the BUNEC national database, it appears that the targeted marriage certificate counterfoil has been successfully found.\n\n";
$body .= "          Therefore, the corresponding draft attestation of existence of the marriage certificate counterfoil is hereby submitted for your high signature.\n\n";
$body .= "          We await your high instructions.\n\n";

$pdf->SetFont('times', '', 12);
$pdf->MultiCell(0, 7, $body, 0, 'J');

$pdf->Ln(10);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "Encl: 02", 0, 1, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(10); $pdf->Cell(0, 6, "- Attestation of existence of the marriage counterfoil;", 0, 1, 'L');
$pdf->Cell(10); $pdf->Cell(0, 6, "- Technical copy of the digital counterfoil.", 0, 1, 'L');

// --- BLOC SIGNATURE + QR CODE DE LA NOTE ---
$pdf->SetY(250);
$currentY_P3 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P3, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P3);
 



$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 7, "DIRECTOR GENERAL", 0, 1, 'R');



// ==========================================
// PAGE 4 : LETTRE DE NOTIFICATION AU DEMANDEUR
// ==========================================
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

$pdf->SetFont('times', '', 7);
$pdf->writeHTML($headerBUNEC, true, false, true, false, '');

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
$pdf->SetTextColor(0, 0, 0);   
$pdf->Cell(70, 6, strtoupper($demand['noms_demandeur']), 0, 1, 'R');

$pdf->SetX(100);
$pdf->SetFont('times', 'B', 12);
$pdf->SetTextColor(0, 0, 0);       
$pdf->Cell(70, 6, ($demand['contact'] ?? 'Contact not specified'), 0, 1, 'R');

$pdf->Ln(10);
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(18, 7, "Subject:", 0, 0, 'L');
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, "Issuance of an attestation of existence of a marriage certificate counterfoil.", 0, 1, 'L');

$pdf->Ln(10);
$pdf->SetFont('times', '', 12);
$pdf->Cell(0, 7, $civilite . ",", 0, 1, 'L');

$pdf->Ln(5);
$dateDemande = date('F d, Y', strtotime($demand['date_creation'] ?? $demand['date_heur'] ?? 'now'));

$lettreBody = "           Following your correspondence dated " . $dateDemande . ", regarding the verification and authentication against the digital counterfoil of marriage certificate N° " . ($acte['numero_acte'] ?? '........') . ",\n\n";
$lettreBody .= "          The said certificate concerns the marriage contracted between Mr. " . $epoux . " and Mrs. " . $epouse . ".\n\n";
$lettreBody .= "          I have the honor to inform you that following investigations carried out by the competent services of the National Civil Status Registration Office, the counterfoil of the said marriage certificate has been successfully found.\n\n";
$lettreBody .= "          Consequently, you will find enclosed the relevant counterfoil attestation.\n\n";
$lettreBody .= "          Please accept the assurance of my highest consideration.\n\n";

$pdf->MultiCell(0, 7, $lettreBody, 0, 'J');

// --- BLOC SIGNATURE + QR CODE DE LA LETTRE ---
$pdf->SetY(250);
$currentY_P4 = $pdf->GetY();

$pdf->write2DBarcode($qrUrl, 'QRCODE,H', 20, $currentY_P4, 25, 25, $qrStyle, 'N');

$pdf->SetY($currentY_P4);
$pdf->SetFont('times', 'B', 11);
$pdf->Cell(0, 7, $final_name, 0, 1, 'R');




// ==========================================
// PAGE 5 : SCAN DE LA DEMANDE DE MARIAGE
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


// --- STOCKAGE PHYSIQUE & LOGIQUE DES PRODUCTIONS ---
$baseDir = realpath(__DIR__ . '/../../'); 
$uploadDir = $baseDir . '/archives/';
$fullPath = $uploadDir . $filename;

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
$pdf->Output($fullPath, 'F');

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

$pdf->Output($filename, 'I');
exit;