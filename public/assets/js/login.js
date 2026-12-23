function validateLogin()
{
    let email = document.getElementById("userEmail").value.trim();
    let password = document.getElementById("userPassword").value;

    if (email === "") {
        alert("Error: Email cannot be empty.");
        return false;
    }
    if (!email.includes("@")) {
        alert("Error: Please enter a valid email address (must contain @).");
        return false;
    }
    if (password === "") {
        alert("Error: Password cannot be empty.");
        return false;
    }
    return true;
}
