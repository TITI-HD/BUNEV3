<!-- Ajoutez ce lien dans votre <head> pour les icônes et le script Tailwind si nécessaire -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdn.tailwindcss.com"></script>

<style>
    /* Card Enhancement */
    .card-item {
        position: relative;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .card-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transition: left 0.5s ease;
    }

    .card-item:hover::before {
        left: 100%;
    }

    .card-item:hover {
        transform: translateY(-12px) scale(1.02);
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
    }

    .card-icon-box {
        position: relative;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .card-icon-box::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, transparent, rgba(255, 255, 255, 0.2));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .card-item:hover .card-icon-box {
        transform: scale(1.15) rotate(5deg);
    }

    .card-item:hover .card-icon-box::after {
        opacity: 1;
    }

    .card-text {
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .card-item:hover .card-text {
        transform: translateY(-2px);
    }

    /* Animation on load */
    .card-item {
        animation: slideUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .card-item:nth-child(1) { animation-delay: 0.1s; }
    .card-item:nth-child(2) { animation-delay: 0.2s; }
    .card-item:nth-child(3) { animation-delay: 0.3s; }
    .card-item:nth-child(4) { animation-delay: 0.4s; }
    .card-item:nth-child(5) { animation-delay: 0.5s; }
    .card-item:nth-child(6) { animation-delay: 0.6s; }

    /* Welcome section animation */
    .welcome-section {
        animation: slideUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
    }

    .welcome-logo {
        animation: zoomIn 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) backwards 0.1s forwards;
    }

    @keyframes zoomIn {
        from {
            opacity: 0;
            transform: scale(0.8);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    .welcome-text {
        animation: slideUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) backwards 0.2s forwards;
    }

    /* Color accent animations */
    .accent-blue {
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        color: #0c4a6e;
    }

    .accent-orange {
        background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
        color: #7c2d12;
    }

    .accent-green {
        background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
        color: #14532d;
    }

    .accent-purple {
        background: linear-gradient(135deg, #e9d5ff 0%, #d8b4fe 100%);
        color: #581c87;
    }

    .accent-amber {
        background: linear-gradient(135deg, #fef3c7 0%, #fcd34d 100%);
        color: #78350f;
    }

    .accent-cyan {
        background: linear-gradient(135deg, #cffafe 0%, #a5f3fc 100%);
        color: #164e63;
    }

    /* Icon pulse animation */
    .icon-pulse {
        animation: iconPulse 3s ease-in-out infinite;
    }

    @keyframes iconPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }

    /* Responsive adjustments */
    @media (max-width: 640px) {
        .card-item:hover {
            transform: translateY(-8px) scale(1.01);
        }
        
        .card-item:hover .card-icon-box {
            transform: scale(1.1) rotate(3deg);
        }
    }
</style>

<main class="flex-1 p-4 md:p-8 overflow-y-auto bg-gradient-to-b from-gray-50 to-gray-100 min-h-screen">
    <!-- max-w-5xl au lieu de 7xl pour resserrer le contenu au centre -->
    <div class="max-w-5xl mx-auto space-y-6 md:space-y-10">
        
        <!-- Section Logo et Texte de bienvenue - Plus compacte -->
        <div class="flex flex-col md:flex-row items-center gap-6 md:gap-8 welcome-section">
            <!-- Logo réduit : w-32/h-32 sur mobile, w-56/h-56 sur PC -->
            <div class="w-32 h-32 md:w-56 md:h-56 flex items-center justify-center shrink-0 welcome-logo">
                <img src="static/logo.jfif" alt="BUNEC Large" class="w-full h-full object-contain transition-transform duration-300 hover:scale-110">
            </div>
            
            <!-- Message de bienvenue : Hauteur réduite (md:h-56) -->
            <div class="w-full flex-1 bg-white min-h-[120px] md:h-56 rounded-2xl flex items-center justify-center text-center p-6 shadow-lg border border-gray-200 welcome-text hover:shadow-2xl transition-all duration-300">
                <p class="text-base md:text-lg font-medium text-gray-600">
                    <i class="fa-solid fa-circle-info mb-3 md:mb-4 block text-2xl md:text-3xl text-blue-500 icon-pulse"></i>
                    <span class="block font-semibold text-gray-800">Espace de gestion</span>
                    des dossiers de l'état civil
                </p>
            </div>
        </div>

        <!-- Grille d'actions : Cartes filtrées par rôle -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6 pb-10">
            
            <?php if (isset($_SESSION['type']) && $_SESSION['type'] === 'agent'): ?>
                <!-- [AGENT] Enregistrer -->
                <a href="index.php?page=1_g_enregistrer_dossier" class="group card-item">
                    <div class="bg-white rounded-2xl p-4 md:p-5 flex flex-col items-center shadow-md border border-gray-100 hover:border-blue-300 h-full">
                        <div class="w-full card-icon-box accent-blue h-24 md:h-36 rounded-xl mb-4 flex items-center justify-center transition-transform group-hover:shadow-lg">
                            <i class="fa-solid fa-file-circle-plus text-3xl md:text-5xl"></i>
                        </div>
                        <p class="card-text text-gray-700 font-bold text-sm md:text-base text-center">Enregistrer un dossier</p>
                    </div>
                </a>

                <!-- [AGENT] Traitement -->
                <a href="index.php?page=1_g_list_dossier" class="group card-item">
                    <div class="bg-white rounded-2xl p-4 md:p-5 flex flex-col items-center shadow-md border border-gray-100 hover:border-orange-300 h-full">
                        <div class="w-full card-icon-box accent-orange h-24 md:h-36 rounded-xl mb-4 flex items-center justify-center transition-transform group-hover:shadow-lg">
                            <i class="fa-solid fa-list-check text-3xl md:text-5xl"></i>
                        </div>
                        <p class="card-text text-gray-700 font-bold text-sm md:text-base text-center">Traitement</p>
                    </div>
                </a>
            <?php endif; ?>

            
                <!-- [SUPER ADMIN] Statistiques -->
                <a href="index.php?page=1_g_stat" class="group card-item">
                    <div class="bg-white rounded-2xl p-4 md:p-5 flex flex-col items-center shadow-md border border-gray-100 hover:border-green-300 h-full">
                        <div class="w-full card-icon-box accent-green h-24 md:h-36 rounded-xl mb-4 flex items-center justify-center transition-transform group-hover:shadow-lg">
                            <i class="fa-solid fa-chart-line text-3xl md:text-5xl"></i>
                        </div>
                        <p class="card-text text-gray-700 font-bold text-sm md:text-base text-center">Statistiques</p>
                    </div>
                </a>
            <?php if (isset($_SESSION['type']) && $_SESSION['type'] === 'super_agent'): ?>
                <!-- [SUPER ADMIN] Historiques -->
                <a href="index.php?page=1_g_history" class="group card-item">
                    <div class="bg-white rounded-2xl p-4 md:p-5 flex flex-col items-center shadow-md border border-gray-100 hover:border-purple-300 h-full">
                        <div class="w-full card-icon-box accent-purple h-24 md:h-36 rounded-xl mb-4 flex items-center justify-center transition-transform group-hover:shadow-lg">
                            <i class="fa-solid fa-clock-rotate-left text-3xl md:text-5xl"></i>
                        </div>
                        <p class="card-text text-gray-700 font-bold text-sm md:text-base text-center">Historiques</p>
                    </div>
                </a>
            <?php endif; ?>

            <!-- [PARTAGÉ] Archives -->
            <a href="index.php?page=1_g_archives" class="group card-item">
                <div class="bg-white rounded-2xl p-4 md:p-5 flex flex-col items-center shadow-md border border-gray-100 hover:border-amber-300 h-full">
                    <div class="w-full card-icon-box accent-amber h-24 md:h-36 rounded-xl mb-4 flex items-center justify-center transition-transform group-hover:shadow-lg">
                        <i class="fa-solid fa-box-archive text-3xl md:text-5xl"></i>
                    </div>
                    <p class="card-text text-gray-700 font-bold text-sm md:text-base text-center">Archives</p>
                </div>
            </a>

            <?php if (isset($_SESSION['type']) && $_SESSION['type'] === 'super_agent'): ?>
                <!-- [SUPER ADMIN] Gestion Utilisateurs -->
                <a href="index.php?page=1_g_users" class="group card-item">
                    <div class="bg-white rounded-2xl p-4 md:p-5 flex flex-col items-center shadow-md border border-gray-100 hover:border-cyan-300 h-full">
                        <div class="w-full card-icon-box accent-cyan h-24 md:h-36 rounded-xl mb-4 flex items-center justify-center transition-transform group-hover:shadow-lg">
                            <i class="fa-solid fa-users text-3xl md:text-5xl"></i>
                        </div>
                        <p class="card-text text-gray-700 font-bold text-sm md:text-base text-center">Gestion Utilisateurs</p>
                    </div>
                </a>
            <?php endif; ?>

        </div>
    </div>

</main>