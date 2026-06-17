<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BUNEC - Connexion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Inter:wght@300;400;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
        
        body, html { 
            height: 100%; 
            margin: 0; 
            overflow: hidden;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        }
        
        .login-split {
            display: flex;
            height: 100vh;
            gap: 0;
        }
        
        .left-panel {
            flex: 1;
            background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .left-panel::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(26, 166, 201, 0.15) 0%, transparent 70%);
            animation: pulse-float 8s ease-in-out infinite;
            z-index: 1;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            bottom: -30%;
            right: -30%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.1) 0%, transparent 70%);
            animation: pulse-float-reverse 10s ease-in-out infinite;
            z-index: 2;
        }

        @keyframes pulse-float {
            0%, 100% { transform: scale(1) translateY(0); }
            50% { transform: scale(1.1) translateY(30px); }
        }

        @keyframes pulse-float-reverse {
            0%, 100% { transform: scale(1) translateY(0); }
            50% { transform: scale(0.95) translateY(-25px); }
        }

        .left-panel .text-center {
            position: relative;
            z-index: 10;
        }

        .left-panel img {
            position: relative;
            z-index: 10;
            animation: slideInLeft 1s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
            max-width: 90%;
            height: auto;
            filter: drop-shadow(0 20px 40px rgba(26, 166, 201, 0.25));
            transition: all 0.4s ease;
        }

        .left-panel img:hover {
            transform: scale(1.08) rotateY(5deg);
            filter: drop-shadow(0 25px 50px rgba(26, 166, 201, 0.35));
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-80px) scale(0.8);
            }
            to {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }
        
        .right-panel {
            width: 45%;
            background: linear-gradient(135deg, #1aa6c9 0%, #1589a5 50%, #0d7a94 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: -30px 0 80px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .right-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.08'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            animation: slide 25s linear infinite;
        }

        .right-panel::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 20% 30%, rgba(255,255,255,0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 70%, rgba(255,215,0,0.08) 0%, transparent 50%);
            animation: glow-pulse 4s ease-in-out infinite;
        }

        @keyframes glow-pulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        @keyframes slide {
            0% { transform: translate(0, 0); }
            100% { transform: translate(60px, 60px); }
        }

        .right-panel > * {
            position: relative;
            z-index: 10;
        }

        .form-container {
            animation: slideInRight 1s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(80px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }

        .input-field {
            background-color: rgba(255, 255, 255, 0.98) !important;
            color: #333;
            border: 2px solid rgba(255, 255, 255, 0.4);
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            font-weight: 500;
        }

        .input-field::placeholder {
            color: rgba(51, 51, 51, 0.6);
            font-weight: 400;
        }

        .input-field:hover {
            transform: translateY(-2px);
            border-color: rgba(255, 255, 255, 0.6);
            box-shadow: 0 8px 20px rgba(26, 166, 201, 0.15);
        }

        .input-field:focus {
            border-color: #ffd700 !important;
            background-color: white !important;
            box-shadow: 0 0 30px rgba(255, 215, 0, 0.5), inset 0 0 15px rgba(26, 166, 201, 0.1), 0 10px 25px rgba(0, 0, 0, 0.1);
            transform: translateY(-4px);
        }

        .input-field:focus + .icon {
            color: #ffd700;
            transform: scale(1.15) rotate(10deg);
        }

        .input-wrapper {
            position: relative;
            animation: slideUp 0.7s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
        }

        .input-wrapper:nth-child(2) { animation-delay: 0.15s; }
        .input-wrapper:nth-child(3) { animation-delay: 0.3s; }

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

        .icon {
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            color: rgba(255, 255, 255, 0.8);
        }

        .submit-btn {
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            animation: slideUp 0.7s cubic-bezier(0.34, 1.56, 0.64, 1) backwards 0.45s forwards;
            border: none;
            cursor: pointer;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35), inset 0 0 20px rgba(255, 255, 255, 0.1);
            background: linear-gradient(135deg, #ffffff 0%, #fffacd 100%);
        }

        .submit-btn:active {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        }

        .error-message {
            animation: shakeError 0.5s cubic-bezier(0.36, 0, 0.66, -0.56);
        }

        @keyframes shakeError {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-8px); }
            75% { transform: translateX(8px); }
        }

        .title {
            animation: slideUp 0.7s cubic-bezier(0.34, 1.56, 0.64, 1) backwards 0.1s forwards;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }

        .underline {
            animation: expandWidth 0.9s cubic-bezier(0.34, 1.56, 0.64, 1) backwards 0.25s forwards;
            transform-origin: left;
            background: linear-gradient(90deg, white 0%, #ffd700 50%, white 100%);
        }

        @keyframes expandWidth {
            from {
                width: 0;
                opacity: 0;
            }
            to {
                width: 100px;
                opacity: 1;
            }
        }

        .footer-text {
            animation: fadeInSlow 1.2s ease-out 1.2s forwards;
            opacity: 0;
        }

        @keyframes fadeInSlow {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-split {
                flex-direction: column;
            }

            .left-panel {
                flex: 0.7;
                padding: 1.5rem;
            }

            .left-panel img {
                max-width: 65%;
            }

            .right-panel {
                width: 100%;
                flex: 1.3;
                padding: 2rem 1.5rem;
            }

            .right-panel .form-container {
                width: 100%;
                max-width: 90%;
            }

            .submit-btn {
                width: 100%;
            }

            .title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body class="flex flex-col">

    <div class="login-split">
        <div class="left-panel">
            <div class="text-center">
                <img src="static/logo.jfif" alt="BUNEC Logo" class="w-96 h-auto">
                <p class="mt-6 text-gray-400 text-sm uppercase tracking-widest font-semibold opacity-80">République du Cameroun</p>
            </div>
        </div>

        <div class="right-panel px-16 relative overflow-hidden">

        <div class="absolute top-0 left-0 w-full h-full opacity-10">
    <div class="absolute w-72 h-72 bg-white rounded-full blur-3xl top-10 left-10"></div>
    <div class="absolute w-72 h-72 bg-yellow-300 rounded-full blur-3xl bottom-10 right-10"></div>
</div>
            <div class="w-full max-w-md form-container">
                <h1 class="text-4xl md:text-5xl font-serif mb-4 text-left italic title">🔐 Authentification</h1>
                <div class="h-1.5 bg-white mb-10 rounded-full underline"></div>
                
                <form action="index.php?page=g_do_login" method="POST" class="space-y-5">

                    <div class="space-y-2 input-wrapper">
                        <label class="text-lg md:text-xl font-serif block italic text-white/90 ml-1 font-semibold">Login (Matricule)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60 icon">
                                <i class="fas fa-user-circle text-xl"></i>
                            </span>
                            <input type="text" 
                                   name="matricule" 
                                   placeholder="Votre matricule"
                                   required
                                   class="input-field w-full rounded-xl py-4 pl-12 pr-4 focus:outline-none text-base md:text-lg font-medium">
                        </div>
                        
                        <?php if (isset($_GET['error']) && $_GET['error'] == 'user'): ?>
                            <p class="text-red-200 text-sm italic font-medium flex items-center gap-2 mt-2 ml-1 animate-pulse error-message">
                                <i class="fas fa-circle-exclamation"></i> Identifiant inconnu ou erroné.
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="space-y-2 input-wrapper">
                        <label class="text-lg md:text-xl font-serif block italic text-white/90 ml-1 font-semibold">Mot de passe</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60 icon">
                                <i class="fas fa-lock text-xl"></i>
                            </span>
                            <input type="password" 
                                   name="password" 
                                   placeholder="••••••••"
                                   required
                                   class="input-field w-full rounded-xl py-4 pl-12 pr-4 focus:outline-none text-base md:text-lg font-medium tracking-widest">
                        </div>

                        <?php if (isset($_GET['error']) && $_GET['error'] == 'pwd'): ?>
                            <p class="text-red-200 text-sm italic font-medium flex items-center gap-2 mt-2 ml-1 animate-pulse error-message">
                                <i class="fas fa-key"></i> Mot de passe incorrect. Réessayez.
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="pt-8">
                        <button type="submit" 
                                class="submit-btn w-full md:w-auto bg-white text-[#1aa6c9] font-bold py-4 px-14 rounded-xl shadow-xl uppercase tracking-wider flex items-center justify-center gap-3 group text-lg">
                            <span>Se connecter</span>
                            <i class="fas fa-arrow-right group-hover:translate-x-1 transition-all duration-300"></i>
                        </button>
                    </div>
                </form>
                
                <p class="footer-text mt-12 text-white/60 text-xs text-left italic">
                    &copy; 2026 BUNEC - Bureau National de l'État Civil. Tous droits réservés.
                </p>
            </div>
        </div>
    </div>

    <script>
        // Enhanced login form interactions
        document.querySelectorAll('.input-field').forEach((field, idx) => {
            field.addEventListener('focus', function() {
                this.parentElement.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.parentElement.style.transition = 'transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1)';
            });

            field.addEventListener('blur', function() {
                this.parentElement.parentElement.style.transform = 'scale(1)';
            });

            field.addEventListener('input', function() {
                if (this.value.length > 0) {
                    this.style.boxShadow = '0 8px 20px rgba(26, 166, 201, 0.2)';
                }
            });
        });

        // Button ripple effect with enhanced animation
        const submitBtn = document.querySelector('button');
        submitBtn.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            ripple.style.position = 'absolute';
            ripple.style.borderRadius = '50%';
            ripple.style.background = 'rgba(255, 255, 255, 0.5)';
            ripple.style.width = ripple.style.height = '0px';
            ripple.style.top = e.clientY - this.getBoundingClientRect().top + 'px';
            ripple.style.left = e.clientX - this.getBoundingClientRect().left + 'px';
            ripple.style.animation = 'rippleExpand 0.8s ease-out';
            ripple.style.pointerEvents = 'none';
            this.appendChild(ripple);

            setTimeout(() => ripple.remove(), 800);
        });

        // Loading animation
        document.querySelector('form').addEventListener('submit', function() {
            const btn = submitBtn.querySelector('span');
            const icon = submitBtn.querySelector('i');
            btn.textContent = 'Connexion...';
            icon.className = 'fas fa-spinner fa-spin';
        });

        // Add ripple animation
        const style = document.createElement('style');
        style.innerHTML = `
            @keyframes rippleExpand {
                to {
                    width: 350px;
                    height: 350px;
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>

</body>
</html>