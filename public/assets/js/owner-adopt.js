function validateApplication()
{
    let name = document.getElementById("appName").value.trim();
    let phone = document.getElementById("appPhone").value.trim();
    let address = document.getElementById("appAddress").value.trim();
    let reason = document.getElementById("appReason").value.trim();

    if (name === "" || phone === "" || address === "" || reason === "") {
        alert("Error: Please fill out all required fields.");
        return false;
    }
    if (!/^01[3-9]\d{8}$/.test(phone)) {
        alert("Error: Phone number must be a valid 11-digit BD number.");
        return false;
    }
    if (reason.length < 15) {
        alert("Error: Please write at least 15 characters explaining why you want to adopt.");
        return false;
    }
    return true;
}
