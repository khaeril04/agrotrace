// Global Loading Screen
(function() {
    'use strict';
    
    const loadingScreen = document.getElementById('global-loading-screen');
    
    if (!loadingScreen) return;
    
    // Hide loading screen when page is fully loaded
    window.addEventListener('load', function() {
        setTimeout(function() {
            loadingScreen.classList.add('hidden');
            
            // Remove from DOM after animation
            setTimeout(function() {
                loadingScreen.style.display = 'none';
            }, 1000);
        }, 800);
    });
    
    // Fallback timeout
    setTimeout(function() {
        if (!loadingScreen.classList.contains('hidden')) {
            loadingScreen.classList.add('hidden');
            setTimeout(function() {
                loadingScreen.style.display = 'none';
            }, 1000);
        }
    }, 15000);
})();