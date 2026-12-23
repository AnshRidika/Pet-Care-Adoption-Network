function validateOwner()
{
    let name = document.getElementById("ownerName").value.trim();
    let email = document.getElementById("ownerEmail").value.trim();
    let phone = document.getElementById("ownerPhone").value.trim();
    let password = document.getElementById("ownerPassword").value;

    if (name === "" || email === "" || phone === "" || password === "") {
        alert("Error: Please fill out all required fields.");
        return false;
    }
    if (!email.includes("@")) {
        alert("Error: Please enter a valid email address (must contain @).");
        return false;
    }
    if (!/^01[3-9]\d{8}$/.test(phone)) {
        alert("Error: Phone number must be a valid 11-digit BD number (01XXXXXXXXX).");
        return false;
    }
    if (password.length < 8) {
        alert("Error: Password must be at least 8 characters long.");
        return false;
    }
    if (!/[A-Z]/.test(password)) {
        alert("Error: Password must contain at least 1 capital letter.");
        return false;
    }
    if (!/[a-z]/.test(password)) {
        alert("Error: Password must contain at least 1 small letter.");
        return false;
    }
    if (!/[^A-Za-z0-9]/.test(password)) {
        alert("Error: Password must contain at least 1 special character.");
        return false;
    }
    return true;
}
