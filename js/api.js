// One helper for every request to the backend
let csrf = '';

async function api(url, method = 'GET', body) {
    const response = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: body ? JSON.stringify(body) : undefined
    });
    const data = await response.json().catch(() => ({ error: 'Server error. Check the PHP log.' }));
    if (!response.ok) throw new Error(data.error);
    return data;
}

async function startSession() {
    const session = await api('api/auth.php');
    csrf = session.csrf;
    return session.loggedIn;
}
