(function() {
    const scrollBtn = document.createElement('button');
    scrollBtn.innerHTML = '↑';
    scrollBtn.id = 'scrollToTopBtn';
    scrollBtn.setAttribute('aria-label', 'Volver arriba');
    
    scrollBtn.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background: #007bff;
        color: white;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: none;
        z-index: 9999;
        font-size: 24px;
        transition: all 0.3s ease;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    `;
    
    scrollBtn.addEventListener('mouseenter', () => {
        scrollBtn.style.background = '#0056b3';
        scrollBtn.style.transform = 'scale(1.1)';
    });
    
    scrollBtn.addEventListener('mouseleave', () => {
        scrollBtn.style.background = '#007bff';
        scrollBtn.style.transform = 'scale(1)';
    });
    
    scrollBtn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    document.body.appendChild(scrollBtn);
    
    let isVisible = false;
    window.addEventListener('scroll', () => {
        const shouldBeVisible = window.scrollY > 300;
        if (shouldBeVisible !== isVisible) {
            isVisible = shouldBeVisible;
            scrollBtn.style.display = isVisible ? 'flex' : 'none';
        }
    });
})();