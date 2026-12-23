function validateShelter()
{
    let orgName = document.getElementById("shelterName").value.trim();
    let email = document.getElementById("shelterEmail").value.trim();
    let phone = document.getElementById("shelterPhone").value.trim();
    let password = document.getElementById("shelterPassword").value;
    let reg = document.getElementById("shelterReg").value.trim();

    if (orgName === "" || email === "" || phone === "" || password === "" || reg === "") {
        alert("Error: Please fill out all required fields.");
        return false;
    }
    if (!email.includes("@")) {
        alert("Error: Please enter a valid email address.");
        return false;
    }
    if (!/^01[3-9]\d{8}$/.test(phone)) {
        alert("Error: Phone number must be a valid 11-digit BD number.");
        return false;
    }
    if (password.length < 8) {
        alert("Error: Password must be at least 8 characters long.");
        return false;
    }
    if (!/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[^A-Za-z0-9]/.test(password)) {
        alert("Error: Password must contain at least 1 uppercase, 1 lowercase, and 1 special character.");
        return false;
    }
    return true;
}
