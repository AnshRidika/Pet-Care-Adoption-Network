function validateLostPet()
{
    let name = document.getElementById("petName").value.trim();
    let breed = document.getElementById("petBreed").value.trim();
    let desc = document.getElementById("petDescription").value.trim();
    let loc = document.getElementById("lostLocation").value.trim();
    let phone = document.getElementById("contactNumber").value.trim();

    if (name === "" || breed === "" || desc === "" || loc === "" || phone === "") {
        alert("Error: Please fill out all required fields.");
        return false;
    }
    if (!/^01[3-9]\d{8}$/.test(phone)) {
        alert("Error: Phone number must be a valid 11-digit BD number.");
        return false;
    }
    return true;
}

function validateAdopt()
{
    let name = document.getElementById("petName").value.trim();
    let breed = document.getElementById("petBreed").value.trim();
    let reason = document.getElementById("rehomeReason").value.trim();

    if (name === "" || breed === "" || reason === "") {
        alert("Error: Please fill out all required fields.");
        return false;
    }
    if (reason.length < 20) {
        alert("Error: Rehome reason must be at least 20 characters.");
        return false;
    }
    return true;
}
