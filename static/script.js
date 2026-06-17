// ========================================
// SIDEBAR TOGGLE WITH SMOOTH ANIMATION
// ========================================
const menuBtn = document.getElementById('menuBtn');
const sidebar = document.getElementById('sidebar');

if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', () => {
        sidebar.classList.toggle('w-0');
        sidebar.classList.toggle('w-64');
        
        // Enhanced ripple effect on button
        addRippleEffect(menuBtn);
        
        // Add pulse animation to menu icon
        const icon = menuBtn.querySelector('svg');
        if (icon) {
            icon.style.animation = 'none';
            setTimeout(() => {
                icon.style.animation = 'rotate-slow 0.6s cubic-bezier(0.34, 1.56, 0.64, 1)';
            }, 10);
        }
    });
}

// ========================================
// ENHANCED RIPPLE EFFECT ON ALL BUTTONS
// ========================================
function addRippleEffect(element) {
    const ripple = document.createElement('span');
    ripple.classList.add('ripple');
    
    const rect = element.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = event.clientX - rect.left - size / 2;
    const y = event.clientY - rect.top - size / 2;
    
    ripple.style.width = ripple.style.height = size + 'px';
    ripple.style.left = x + 'px';
    ripple.style.top = y + 'px';
    
    element.appendChild(ripple);
    
    // Add click scale animation
    element.style.transform = 'scale(0.95)';
    setTimeout(() => {
        element.style.transform = 'scale(1)';
    }, 100);
    
    setTimeout(() => ripple.remove(), 600);
}

// Apply ripple to all clickable elements
document.querySelectorAll('button, a.button, input[type="submit"], a[href*="index.php"]').forEach(btn => {
    btn.addEventListener('click', function(e) {
        if (e.clientX && !btn.classList.contains('no-ripple')) {
            addRippleEffect(this);
        }
    });
});

// ========================================
// SMOOTH SCROLL ON ANCHOR LINKS
// ========================================
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// ========================================
// ENHANCED INPUT FIELD ANIMATIONS
// ========================================
document.querySelectorAll('input, textarea').forEach(field => {
    field.addEventListener('focus', function() {
        const parent = this.parentElement;
        parent.style.animation = 'none';
        setTimeout(() => {
            parent.style.animation = 'slideUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1)';
        }, 10);
        
        // Add glow effect
        this.style.boxShadow = '0 0 20px rgba(26, 166, 201, 0.3)';
    });
    
    field.addEventListener('blur', function() {
        this.style.boxShadow = 'none';
    });
});

// ========================================
// FORM SUBMISSION FEEDBACK
// ========================================
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('button[type="submit"], input[type="submit"]');
        if (submitBtn) {
            // Add submission animation
            submitBtn.style.animation = 'none';
            submitBtn.style.pointerEvents = 'none';
            submitBtn.style.opacity = '0.7';
            
            setTimeout(() => {
                submitBtn.style.animation = 'pulse-soft 0.6s ease-in-out';
            }, 10);
        }
    });
});

// ========================================
// RESPONSIVE SIDEBAR AUTO-CLOSE
// ========================================
window.addEventListener('resize', () => {
    if (window.innerWidth < 768 && sidebar && !sidebar.classList.contains('w-0')) {
        sidebar.classList.add('w-0');
        sidebar.classList.remove('w-64');
    }
});

// ========================================
// ENHANCED HOVER ANIMATIONS
// ========================================
document.querySelectorAll('a:not([href^="javascript"]), button').forEach(element => {
    element.addEventListener('mouseenter', function() {
        if (!this.classList.contains('no-hover-effect')) {
            this.style.transition = 'all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1)';
        }
    });
});

// ========================================
// CARD HOVER ANIMATIONS (for dashboard cards)
// ========================================
document.querySelectorAll('.group').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-8px)';
        this.style.transition = 'all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1)';
    });
    
    card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
    });
});

// ========================================
// PAGE LOAD ANIMATION
// ========================================
window.addEventListener('load', () => {
    document.querySelectorAll('header, footer, aside').forEach((element, index) => {
        element.style.animation = 'none';
        element.style.opacity = '0';
        setTimeout(() => {
            element.style.animation = `fadeIn 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) ${index * 0.15}s forwards`;
        }, 50);
    });
    
    // Animate main content items
    document.querySelectorAll('main > *').forEach((element, index) => {
        element.style.animation = 'none';
        element.style.opacity = '0';
        setTimeout(() => {
            element.style.animation = `slideUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) ${0.3 + index * 0.1}s forwards`;
        }, 50);
    });
});

// ========================================
// ADD RIPPLE CSS DYNAMICALLY
// ========================================
const rippleStyle = document.createElement('style');
rippleStyle.innerHTML = `
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.8) 0%, rgba(255, 255, 255, 0.4) 70%);
        transform: scale(0);
        animation: ripple-animation 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        pointer-events: none;
        box-shadow: 0 0 15px rgba(255, 255, 255, 0.3);
    }
    
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes rotate-slow {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes pulse-soft {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.8; }
    }
    
    button, a.button, input[type="submit"], a[href*="index.php"] {
        position: relative;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    button:active, input[type="submit"]:active {
        transform: scale(0.95);
    }
    
    a[href*="index.php"]:active {
        transform: scale(0.98);
    }
`;
document.head.appendChild(rippleStyle);

// ========================================
// ICON ROTATION ON HOVER (Settings Icon Example)
// ========================================
document.querySelectorAll('[class*="group-hover"]').forEach(element => {
    const parent = element.closest('.group');
    if (parent) {
        parent.addEventListener('mouseenter', () => {
            element.style.transition = 'transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
        });
    }
});

