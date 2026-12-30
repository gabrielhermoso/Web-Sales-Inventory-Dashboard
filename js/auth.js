const $ = (id) => document.getElementById(id);
let registering = false;

function showMessage(text, type = 'error') {
    $('message').textContent = text;
    $('message').className = text ? `alert ${type}` : '';
}

$('switch').addEventListener('click', (event) => {
    event.preventDefault();
    registering = !registering;
    document.querySelectorAll('.register-only').forEach((box) => {
        box.hidden = !registering;
        box.querySelector('input').required = registering;
    });
    $('title').textContent = registering ? 'Create account' : 'Login';
    $('submit').textContent = registering ? 'Create' : 'Login';
    $('switch').textContent = registering ? 'Already have an account?' : "Don't have an account?";
    showMessage('');
});

$('authForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const data = Object.fromEntries(new FormData(event.target));
    try {
        await api(`api/auth.php${registering ? '?action=register' : ''}`, 'POST', data);
        if (!registering) return location.replace('index.html');
        $('switch').click();
        showMessage('Account created. You can log in now.', 'success');
    } catch (error) {
        showMessage(error.message);
    }
});

startSession().then((loggedIn) => loggedIn && location.replace('index.html'))
    .catch((error) => showMessage(error.message));
