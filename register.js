const register = document.querySelector(".registration-form")
const login = document.querySelector(".login-form")


function openRegister(){
    register.style.display = "flex"
    login.style.display = "none"
}
function openLogin(){
    register.style.display = "none"
    login.style.display = "flex"
}