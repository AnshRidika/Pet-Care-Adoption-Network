function validateFoster()
{
    let animal = document.getElementById("selectAnimal").value;
    let name = document.getElementById("fosterName").value.trim();
    let loc = document.getElementById("fosterLocation").value.trim();

    if (animal === "" || name.length < 3 || loc === "") {
        alert("Error: Select an animal, enter foster name (3+ chars), and location.");
        return false;
    }
    return true;
}
