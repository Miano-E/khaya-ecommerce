document.querySelectorAll('.password-input-container').forEach(container => {
    const input = container.querySelector('input');
    const toggleIcon = container.querySelector('.password-toggle');
    
    toggleIcon.addEventListener('click', () => {
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        
        // Find the inner paths of the SVG
        const eyeOnPaths = toggleIcon.querySelectorAll('.eye-on');
        const eyeOffPaths = toggleIcon.querySelectorAll('.eye-off');
        
        // Toggle visibility of the SVG shapes
        eyeOnPaths.forEach(path => path.style.display = isPassword ? 'inline' : 'none');
        eyeOffPaths.forEach(path => path.style.display = isPassword ? 'none' : 'inline');
    });
});