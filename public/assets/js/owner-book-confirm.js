function validateBooking()
{
    let pet = document.getElementById("selectPet").value;
    let service = document.getElementById("selectService").value;
    let reason = document.getElementById("reason").value.trim();

    if (pet === "") {
        alert("Error: Please select a pet.");
        return false;
    }
    if (service === "") {
        alert("Error: Please select a service.");
        return false;
    }
    if (reason.length < 5) {
        alert("Error: Please briefly describe the reason (at least 5 characters).");
        return false;
    }
    return true;
}
