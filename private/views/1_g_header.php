<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BUNEC - Etat civil</title>
    <link rel="icon" type="image/jfif" href="static/logo.jfif">
    <link rel="stylesheet" href="static/css/all.min.css">
    <link rel="stylesheet" href="static/css/style.css">

    <script src="static/tailwind.js"></script>
    <script src="static/chart.js"></script>
    
    <style>
        /* Enhanced Header Styles */
        header {
            background: linear-gradient(90deg, #ffffff 0%, #f8fafb 50%, #ffffff 100%);
            animation: slideDownHeader 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes slideDownHeader {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .sidebar-nav-item {
            position: relative;
            overflow: hidden;
        }

        .sidebar-nav-item::after {
            content: '';
            position: absolute;
            left: -100%;
            top: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .sidebar-nav-item:hover::after {
            left: 100%;
        }
    </style>
</head>
<body class="bg-white font-sans flex flex-col h-screen overflow-hidden">
    <script>
        // Ce code s'exécute AVANT que le reste de la page ne s'affiche
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }
    </script>
    <img src="static/logo.jfif" alt="BUNEC Watermark" class="bg-watermark">

    <header class="px-4 md:px-8 py-2 md:py-3 flex items-center justify-between z-30 bg-white border-b border-gray-100 shadow-sm hover:shadow-md transition-shadow duration-300">
    <!-- Partie Gauche : Menu et Retour -->
    <div class="flex items-center gap-2 md:gap-6">
        <button id="menuBtn" class="text-gray-700 hover:text-blue-600 focus:outline-none transition-all duration-300 active:scale-90 p-2 rounded-lg hover:bg-gradient-to-br hover:from-blue-50 hover:to-blue-100 group" title="Menu">
            <svg class="w-7 h-7 md:w-8 md:h-8 transition-transform duration-300 group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <a href="javascript:history.back()" class="group flex items-center gap-2 text-gray-500 hover:text-blue-600 transition-all duration-300 px-2 py-1.5 rounded-lg hover:bg-blue-50">
            <div class="bg-gray-50 p-1.5 rounded-full group-hover:bg-blue-100 transition-all duration-300 group-hover:shadow-md">
                <i class="fa-solid fa-arrow-left-long text-xs group-hover:-translate-x-1 transition-transform duration-300"></i>
            </div>
            <!-- Masqué sur petit mobile pour gagner de la place -->
            <span class="hidden sm:inline font-black uppercase text-[9px] tracking-widest text-gray-600 group-hover:text-blue-600 transition-colors">Retour</span>
        </a>
    </div>
    
    <!-- Partie Droite : Paramètres, Logout et Logo -->
    <div class="flex items-center gap-2 md:gap-4">
        <!-- Lien Paramètres (Texte masqué sur mobile, icône gardée) -->
        <a href="index.php?page=1_g_settings" class="flex items-center gap-2 font-bold text-gray-600 hover:text-blue-600 transition-all duration-300 p-2 rounded-lg hover:bg-blue-50 group" title="Paramètres">
            <i class="fa-solid fa-gear text-base md:text-lg group-hover:rotate-90 transition-transform duration-500"></i>
            <span class="hidden md:inline text-sm font-medium">Paramètres</span>
        </a>
        
        <!-- Bouton Déconnexion plus compact -->
        <a href="index.php?page=1_g_logout" class="bg-gradient-to-r from-gray-900 to-gray-800 text-white px-3 md:px-5 py-1.5 md:py-2 rounded-lg text-xs md:text-sm font-bold hover:from-blue-600 hover:to-blue-700 transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm flex items-center gap-2 group">
            <span class="hidden sm:inline">Deconnexion</span>
            <span class="sm:hidden text-xs">Déco</span>
            <i class="fa-solid fa-sign-out-alt group-hover:translate-x-1 transition-transform duration-300"></i>
        </a>
        
        <!-- Logo réduit -->
        <div class="flex items-center border-l pl-2 md:pl-4 border-gray-300 hover:opacity-80 transition-opacity duration-300">
            <img src="static/logo.jfif" alt="BUNEC Logo" class="h-8 md:h-10 w-auto object-contain hover:scale-110 transition-transform duration-300 filter drop-shadow-sm">
        </div>
    </div>
</header>

    <div class="flex flex-1 overflow-hidden">
    <?php
require_once __DIR__ . '/../src/Helpers.php'; 
$currentPage = $_GET['page'] ?? 'home';
?>
   <aside id="sidebar" class="w-0 bg-gradient-to-b from-gray-100 to-gray-200 flex flex-col border-r border-gray-300 overflow-hidden shadow-lg transition-all duration-300">
    <nav class="mt-6 px-4 flex-1 min-w-[16rem] space-y-1">
        
        <!-- [TOUS LES RÔLES] Accueil -->
        <a href="index.php?page=1_g_home" class="<?= getSidebarClass(($currentPage === '1_g_home'), true) ?> group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 mb-2 hover:bg-white hover:shadow-md sidebar-nav-item">
            <i class="fa-solid fa-house text-lg <?= ($currentPage === '1_g_home') ? 'text-blue-600' : 'text-gray-400 group-hover:text-blue-500' ?> transition-colors duration-300"></i>
            <span class="font-semibold text-sm <?= ($currentPage === '1_g_home') ? 'text-gray-900' : 'text-gray-600 group-hover:text-gray-900' ?> transition-colors duration-300">Accueil</span>
        </a>

        <?php if (isset($_SESSION['type']) && $_SESSION['type'] === 'agent'): ?>
            <!-- [AGENT UNIQUEMENT] Enregistrement -->
            <a href="index.php?page=1_g_enregistrer_dossier" class="<?= getSidebarClass(($currentPage === '1_g_enregistrer_dossier' || $currentPage === 'n_enregistrer_demand'), true) ?> group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 mb-2 hover:bg-white hover:shadow-md sidebar-nav-item">
                <i class="fa-solid fa-file-pen text-lg <?= ($currentPage === '1_g_enregistrer_dossier') ? 'text-blue-600' : 'text-gray-400 group-hover:text-blue-500' ?> transition-colors duration-300"></i>
                <span class="font-semibold text-sm text-gray-600 group-hover:text-gray-900 transition-colors duration-300">Enregistrement</span>
            </a>

            <!-- [AGENT UNIQUEMENT] Traitement -->
            <a href="index.php?page=1_g_list_dossier" class="<?= getSidebarClass(($currentPage === '1_g_list_dossier'), true) ?> group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 mb-2 hover:bg-white hover:shadow-md sidebar-nav-item">
                <i class="fa-solid fa-spinner text-lg <?= ($currentPage === '1_g_list_dossier') ? 'text-blue-600' : 'text-gray-400 group-hover:text-blue-500' ?> transition-colors duration-300"></i>
                <span class="font-semibold text-sm text-gray-600 group-hover:text-gray-900 transition-colors duration-300">Traitement</span>
            </a>
        <?php endif; ?>

        <?php if (isset($_SESSION['type']) && $_SESSION['type'] === 'super_agent'): ?>
            <!-- [SUPER ADMIN UNIQUEMENT] Historique -->
            <a href="index.php?page=1_g_history" class="<?= getSidebarClass(($currentPage === '1_g_historique'), true) ?> group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 mb-2 hover:bg-white hover:shadow-md sidebar-nav-item">
                <i class="fa-solid fa-clock-rotate-left text-lg <?= ($currentPage === '1_g_historique') ? 'text-blue-600' : 'text-gray-400 group-hover:text-blue-500' ?> transition-colors duration-300"></i>
                <span class="font-semibold text-sm text-gray-600 group-hover:text-gray-900 transition-colors duration-300">Historique</span>
            </a>
        <?php endif; ?>
            <!-- [SUPER ADMIN UNIQUEMENT] Statistiques -->
            <a href="index.php?page=1_g_stat" class="<?= getSidebarClass(($currentPage === '1_g_stat'), true) ?> group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 mb-2 hover:bg-white hover:shadow-md sidebar-nav-item">
                <i class="fa-solid fa-chart-line text-lg <?= ($currentPage === '1_g_stat') ? 'text-blue-600' : 'text-gray-400 group-hover:text-blue-500' ?> transition-colors duration-300"></i>
                <span class="font-semibold text-sm text-gray-600 group-hover:text-gray-900 transition-colors duration-300">Statistiques</span>
            </a>
       

        <!-- [PARTAGÉ : AGENT & SUPER ADMIN] Archives -->
        <a href="index.php?page=1_g_archives" class="<?= getSidebarClass(($currentPage === '1_g_archives'), true) ?> group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 mb-2 hover:bg-white hover:shadow-md sidebar-nav-item">
            <i class="fa-solid fa-box-archive text-lg <?= ($currentPage === '1_g_archives') ? 'text-blue-600' : 'text-gray-400 group-hover:text-blue-500' ?> transition-colors duration-300"></i>
            <span class="font-semibold text-sm text-gray-600 group-hover:text-gray-900 transition-colors duration-300">Archives</span>
        </a>

        <?php if (isset($_SESSION['type']) && $_SESSION['type'] === 'super_agent'): ?>
            <!-- [SUPER ADMIN UNIQUEMENT] Gestion Utilisateurs -->
            <a href="index.php?page=1_g_users" class="<?= getSidebarClass( ($currentPage === '1_g_users' || $currentPage === '1_g_ajouter_agent'), true ) ?> group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 mb-2 hover:bg-white hover:shadow-md sidebar-nav-item">
                <i class="fas fa-users text-lg <?= ($currentPage === '1_g_users') ? 'text-blue-600' : 'text-gray-400 group-hover:text-blue-500' ?> transition-colors duration-300"></i>
                <span class="font-semibold text-sm text-gray-600 group-hover:text-gray-900 transition-colors duration-300">Gestion Utilisateurs</span>
            </a>
        <?php endif; ?>
                
    </nav>
</aside>


<script>

// Exemple de script pour le bouton menu
const menuBtn = document.getElementById('menuBtn');
const sidebar = document.getElementById('sidebar');

menuBtn.addEventListener('click', () => {
    sidebar.classList.toggle('w-0');
    sidebar.classList.toggle('w-64'); // Largeur de la sidebar ouverte
    sidebar.classList.toggle('px-2'); 
});
</script>

                
