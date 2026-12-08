// function to show or hide mdp
window.addEventListener('load', function() {
    const pwdInput = document.getElementById("pwd-input");
    const pwdBtn = document.getElementById("pwd-btn");

    let hide = true;

    // function to update hide and show password
    function hideShowPwd() {
        hide = !hide;

        if (hide == true) {
            pwdBtn.innerText = "Afficher";
            pwdInput.setAttribute("type", "password");
        }

        else if (hide == false) {
            pwdBtn.innerText = "Cacher";
            pwdInput.setAttribute("type", "text");
        }
    }

    // add event listener on button
    pwdBtn.addEventListener('click', hideShowPwd);
});