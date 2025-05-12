function openAuthPopup(form) {
    document.getElementById('authPopup').style.display = 'block';
    showAuthForm(form);
}

function closeAuthPopup() {
    document.getElementById('authPopup').style.display = 'none';
}

function showAuthForm(form) {
    document.getElementById('loginForm').classList.remove('active');
    document.getElementById('registerForm').classList.remove('active');
    document.getElementById(form + 'Form').classList.add('active');
}

window.showAuthForm = showAuthForm;

document.addEventListener('DOMContentLoaded', () => {
    const popup = document.getElementById('authPopup');
    if (popup) {
        popup.addEventListener('click', e => {
            if (e.target.id === 'authPopup') closeAuthPopup();
        });
    }
});
