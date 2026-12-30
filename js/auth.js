// The login page. The same form is used for login and register.

let isRegistering = false;

const form = document.getElementById('authForm');
const switchLink = document.getElementById('switch');

function showMessage(text, type) {
    const message = document.getElementById('message');
    message.textContent = text;
    message.className = text ? 'alert ' + type : '';
}

// Show or hide the extra register fields
function setMode(registering) {
    isRegistering = registering;

    for (const box of document.querySelectorAll('.register-only')) {
        box.hidden = !registering;
        box.querySelector('input').required = registering;
    }

    document.getElementById('title').textContent = registering ? 'Create account' : 'Login';
    document.getElementById('submit').textContent = registering ? 'Create' : 'Login';
    switchLink.textContent = registering ? 'Already have an account?' : "Don't have an account?";
    showMessage('');
}

async function login(data) {
    await api('api/auth.php', 'POST', data);
    location.replace('dashboard.html');
}

async function register(data) {
    await api('api/auth.php?action=register', 'POST', data);
    setMode(false);
    showMessage('Account created. You can log in now.', 'success');
}

async function submitForm(event) {
    event.preventDefault();
    const data = Object.fromEntries(new FormData(form));

    try {
        if (isRegistering) {
            await register(data);
        } else {
            await login(data);
        }
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

switchLink.addEventListener('click', (event) => {
    event.preventDefault();
    setMode(!isRegistering);
});
form.addEventListener('submit', submitForm);

startSession().then((loggedIn) => {
    if (loggedIn) {
        location.replace('dashboard.html');
    }
});
